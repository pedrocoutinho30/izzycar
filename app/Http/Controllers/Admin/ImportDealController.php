<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ImportDealStatus;
use App\Enums\MarketingFormat;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportDealRequest;
use App\Models\ImportDeal;
use App\Models\ImportDealPhoto;
use App\Models\MarketingPost;
use App\Services\ImageOptimizerService;
use App\Services\ImportDealMarketing;
use App\Services\ImportDealPricing;
use App\Services\ImportDealStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Backoffice das Oportunidades de Importação (gestão manual; sem scraping nem publicação automática). */
class ImportDealController extends Controller
{
    public function index(Request $request, ImportDealStats $stats)
    {
        $status = $request->query('estado');
        $deals = ImportDeal::query()->with('photos')->withCount('formProposals')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('brand', 'like', '%' . $request->q . '%')->orWhere('model', 'like', '%' . $request->q . '%')->orWhere('title', 'like', '%' . $request->q . '%')))
            ->orderByDesc('id')->get();
        if ($status) {
            $deals = $deals->filter(fn (ImportDeal $d) => $d->effectiveStatus()->value === $status)->values();
        }

        return view('admin.import-deals.index', ['deals' => $deals, 'summary' => $stats->summary(), 'statuses' => ImportDealStatus::options(), 'currentStatus' => $status]);
    }

    /** Listas para os selects do formulário (marca/modelo vêm do catálogo das viaturas). */
    private function formOptions(): array
    {
        return [
            'brands' => \App\Models\Brand::with(['models' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'fuels' => ['Gasolina', 'Diesel', 'Elétrico', 'Híbrido', 'Híbrido Plug-in'],
            'gearboxes' => ['Automática', 'Manual'],
            'colors' => ['Preto', 'Branco', 'Cinzento', 'Prateado', 'Azul', 'Vermelho', 'Verde', 'Castanho', 'Bege', 'Laranja', 'Amarelo', 'Dourado', 'Roxo'],
            'countries' => ['Alemanha', 'Áustria', 'Bélgica', 'Dinamarca', 'Espanha', 'França', 'Itália', 'Luxemburgo', 'Países Baixos', 'Reino Unido', 'Suécia', 'Suíça'],
        ];
    }

    public function create()
    {
        $deal = new ImportDeal(['pricing_mode' => 'detailed', 'status' => 'rascunho'] + ImportDealPricing::costDefaults());

        return view('admin.import-deals.form', ['deal' => $deal, 'stats' => null, 'posts' => collect(), 'formats' => MarketingFormat::options(), 'validityDays' => (int) ImportDealPricing::setting('validity_days', 30)] + $this->formOptions());
    }

    public function store(ImportDealRequest $request)
    {
        $deal = new ImportDeal(['created_by' => auth()->id()]);
        $this->fill($deal, $request);
        $deal->save();
        $this->savePhotos($deal, $request);

        return redirect()->route('admin.import-deals.edit', $deal)->with('success', 'Oportunidade criada.');
    }

    public function edit(ImportDeal $import_deal, ImportDealStats $stats)
    {
        $import_deal->load('photos');

        return view('admin.import-deals.form', [
            'deal' => $import_deal,
            'stats' => $stats->forDeal($import_deal),
            'posts' => MarketingPost::where('source_type', ImportDeal::class)->where('source_id', $import_deal->id)->latest()->get(),
            'formats' => MarketingFormat::options(),
            'validityDays' => (int) ImportDealPricing::setting('validity_days', 30),
        ] + $this->formOptions());
    }

    public function update(ImportDealRequest $request, ImportDeal $import_deal)
    {
        $this->fill($import_deal, $request);
        $import_deal->save();
        $this->savePhotos($import_deal, $request);

        $msg = 'Oportunidade guardada.';
        if ($import_deal->savings_amount !== null && (float) $import_deal->savings_amount <= 0) {
            $msg .= ' Aviso: a poupança é nula ou negativa; não será mostrada ao público.';
        }

        return back()->with('success', $msg);
    }

    public function duplicate(ImportDeal $import_deal)
    {
        $copy = $import_deal->replicate(['slug', 'status', 'published_at', 'expires_at', 'featured', 'views_count', 'cta_clicks', 'share_clicks', 'marketing_post_id', 'turnkey_price', 'savings_amount', 'savings_percent']);
        $copy->status = ImportDealStatus::Rascunho;
        $copy->created_by = auth()->id();
        $copy->save();
        foreach ($import_deal->photos as $p) {
            $dest = "import-deals/{$copy->id}/" . basename($p->path);
            if (Storage::disk('public')->exists($p->path)) {
                Storage::disk('public')->copy($p->path, $dest);
                $copy->photos()->create(['path' => $dest, 'position' => $p->position, 'is_cover' => $p->is_cover]);
            }
        }

        return redirect()->route('admin.import-deals.edit', $copy)->with('success', 'Oportunidade duplicada como rascunho.');
    }

    /** Muda o estado: publicar, despublicar (rascunho), indisponível, arquivar. */
    public function status(Request $request, ImportDeal $import_deal)
    {
        $to = ImportDealStatus::from($request->validate(['to' => 'required|in:publicada,rascunho,indisponivel,arquivada'])['to']);
        if ($to === ImportDealStatus::Publicada) {
            if (! $import_deal->turnkey_price) {
                return back()->withErrors(['to' => 'Preencha a análise financeira (preço chave na mão) antes de publicar.']);
            }
            $import_deal->published_at ??= now();
            $import_deal->published_at = $import_deal->published_at->isFuture() ? now() : $import_deal->published_at;
            if (! $import_deal->expires_at || $import_deal->expires_at->isPast()) {
                $days = (int) ImportDealPricing::setting('validity_days', 30);
                $import_deal->expires_at = $days > 0 ? now()->addDays($days) : null;
            }
        }
        $import_deal->status = $to;
        $import_deal->save();

        return back()->with('success', 'Estado: ' . $to->label() . '.');
    }

    public function destroy(ImportDeal $import_deal)
    {
        // Os pedidos de cotação ficam (import_deal_id passa a null); eventos e fotos saem com a oportunidade.
        Storage::disk('public')->deleteDirectory("import-deals/{$import_deal->id}");
        $import_deal->delete();

        return redirect()->route('admin.import-deals.index')->with('success', 'Oportunidade eliminada.');
    }

    /** Pré-visualização com a página pública, noindex, sem contar visualizações. */
    public function preview(ImportDeal $import_deal)
    {
        $import_deal->load('photos');

        return view('frontend.import-deals.show', ['deal' => $import_deal, 'channel' => 'direto', 'related' => collect(), 'preview' => true]);
    }

    public function photoCover(ImportDeal $import_deal, ImportDealPhoto $photo)
    {
        abort_unless($photo->import_deal_id === $import_deal->id, 404);
        $import_deal->photos()->update(['is_cover' => false]);
        $photo->update(['is_cover' => true]);

        return back()->with('success', 'Fotografia principal atualizada.');
    }

    public function photoMove(Request $request, ImportDeal $import_deal, ImportDealPhoto $photo)
    {
        abort_unless($photo->import_deal_id === $import_deal->id, 404);
        $dir = $request->input('dir') === 'up' ? -1 : 1;
        $ids = $import_deal->photos()->pluck('id')->all();
        $i = array_search($photo->id, $ids, true);
        $j = $i + $dir;
        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $id) {
                ImportDealPhoto::whereKey($id)->update(['position' => $pos]);
            }
        }

        return back();
    }

    public function photoDestroy(ImportDeal $import_deal, ImportDealPhoto $photo)
    {
        abort_unless($photo->import_deal_id === $import_deal->id, 404);
        Storage::disk('public')->delete($photo->path);
        $wasCover = $photo->is_cover;
        $photo->delete();
        if ($wasCover) {
            $import_deal->photos()->first()?->update(['is_cover' => true]);
        }

        return back()->with('success', 'Fotografia removida.');
    }

    /** Gera (ou atualiza) a publicação no Marketing Studio e segue para o editor. */
    public function marketing(Request $request, ImportDeal $import_deal, ImportDealMarketing $marketing)
    {
        $v = $request->validate(['format' => 'nullable|in:' . implode(',', MarketingFormat::values()), 'post' => 'nullable|integer']);
        $post = ! empty($v['post']) ? MarketingPost::where('source_type', ImportDeal::class)->where('source_id', $import_deal->id)->find($v['post']) : null;
        $post = $post ? $marketing->refresh($import_deal, $post) : $marketing->create($import_deal, (int) auth()->id(), $v['format'] ?? 'feed_vertical');

        return redirect()->route('admin.marketing.editor', $post);
    }

    private function fill(ImportDeal $deal, ImportDealRequest $request): void
    {
        $data = $request->safe()->except(['photos', 'photo_rights_confirmed', 'og_image_file', 'featured']);
        $data['featured'] = $request->boolean('featured');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        // Texto vazio = null (o público usa os valores por omissão).
        foreach ($data as $k => $v) {
            if ($v === '') {
                $data[$k] = null;
            }
        }
        if ($request->boolean('photo_rights_confirmed')) {
            $data['photo_rights_confirmed'] = true;
        }
        $deal->fill($data);
        if ($deal->status === ImportDealStatus::Publicada && ! $deal->published_at) {
            $deal->published_at = now();
        }
        if ($deal->status === ImportDealStatus::Publicada && ! $deal->expires_at && ! $deal->exists) {
            $days = (int) ImportDealPricing::setting('validity_days', 30);
            $deal->expires_at = $days > 0 ? now()->addDays($days) : null;
        }
        if (blank($request->input('slug'))) {
            $deal->slug = $deal->exists ? $deal->slug : null;
        }
        if ($request->hasFile('og_image_file')) {
            $deal->og_image = app(ImageOptimizerService::class)->storeOptimized($request->file('og_image_file'), 'import-deals/og');
        }
    }

    private function savePhotos(ImportDeal $deal, ImportDealRequest $request): void
    {
        if (! $request->hasFile('photos')) {
            return;
        }
        $optimizer = app(ImageOptimizerService::class);
        $pos = (int) $deal->photos()->max('position');
        $hasCover = $deal->photos()->where('is_cover', true)->exists();
        foreach ($request->file('photos') as $file) {
            if (! $file->isValid()) {
                continue;
            }
            $path = $optimizer->storeOptimized($file, "import-deals/{$deal->id}");
            $deal->photos()->create(['path' => $path, 'position' => ++$pos, 'is_cover' => ! $hasCover]);
            $hasCover = true;
        }
    }
}
