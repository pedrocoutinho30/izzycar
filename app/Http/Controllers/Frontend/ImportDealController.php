<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ImportDeal;
use App\Services\ImportDealPricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Páginas públicas das Oportunidades de Importação. Funcionalidade desligada nas definições = 404 (dados preservados). */
class ImportDealController extends Controller
{
    private const SORTS = ['recent', 'price_asc', 'price_desc', 'savings'];

    public function index(Request $request)
    {
        abort_unless(ImportDealPricing::enabled(), 404);

        $base = ImportDeal::live();
        $brands = (clone $base)->distinct()->orderBy('brand')->pluck('brand');
        $fuels = (clone $base)->whereNotNull('fuel')->distinct()->orderBy('fuel')->pluck('fuel');

        $q = ImportDeal::live()->with('photos');
        $brand = trim((string) $request->query('marca'));
        $fuel = trim((string) $request->query('combustivel'));
        $min = $request->query('preco_min');
        $max = $request->query('preco_max');
        if ($brand !== '') {
            $q->where('brand', $brand);
        }
        if ($fuel !== '') {
            $q->where('fuel', $fuel);
        }
        if (is_numeric($min)) {
            $q->where('turnkey_price', '>=', (float) $min);
        }
        if (is_numeric($max)) {
            $q->where('turnkey_price', '<=', (float) $max);
        }

        $sort = in_array($request->query('ordem'), self::SORTS, true) ? $request->query('ordem') : 'recent';
        match ($sort) {
            'price_asc' => $q->orderByRaw('turnkey_price is null')->orderBy('turnkey_price'),
            'price_desc' => $q->orderByDesc('turnkey_price'),
            'savings' => $q->orderByRaw('savings_amount is null')->orderByDesc('savings_amount'),
            default => $q->orderByDesc('featured')->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id'),
        };

        $filtered = $brand !== '' || $fuel !== '' || is_numeric($min) || is_numeric($max);

        return view('frontend.import-deals.index', [
            'deals' => $q->get(),
            'brands' => $brands,
            'fuels' => $fuels,
            'current' => ['marca' => $brand, 'combustivel' => $fuel, 'preco_min' => is_numeric($min) ? $min : '', 'preco_max' => is_numeric($max) ? $max : '', 'ordem' => $sort],
            'filtered' => $filtered,
        ]);
    }

    public function show(Request $request, string $slug)
    {
        abort_unless(ImportDealPricing::enabled(), 404);

        $deal = ImportDeal::pageVisible()->with('photos')->where('slug', $slug)->firstOrFail();
        $channel = ImportDealPricing::channel($request->query('utm_source'), $request->headers->get('referer'), $request->cookie('angariador_ref'));

        if (! $this->isBot($request)) {
            $this->track($deal, 'view', $channel);
        }

        $related = ImportDeal::live()->with('photos')->where('id', '!=', $deal->id)->orderByDesc('featured')->orderByDesc('published_at')->limit(3)->get();

        return view('frontend.import-deals.show', ['deal' => $deal, 'channel' => $channel, 'related' => $related, 'preview' => false]);
    }

    /** Clique no CTA: conta e segue para o formulário de importação existente, já associado à oportunidade. */
    public function cta(Request $request, string $slug)
    {
        abort_unless(ImportDealPricing::enabled(), 404);
        $deal = ImportDeal::pageVisible()->where('slug', $slug)->firstOrFail();
        $canal = in_array($request->query('canal'), ImportDealPricing::CHANNELS, true) ? $request->query('canal') : 'direto';
        if (! $this->isBot($request)) {
            $this->track($deal, 'cta', $canal);
        }

        return redirect()->route('frontend.form-import', ['oportunidade' => $deal->slug, 'canal' => $canal]);
    }

    /** Partilha iniciada (clique no botão): não significa que a partilha tenha sido concluída. */
    public function share(Request $request, string $slug)
    {
        abort_unless(ImportDealPricing::enabled(), 404);
        $deal = ImportDeal::pageVisible()->where('slug', $slug)->firstOrFail();
        $canal = in_array($request->input('canal'), ImportDealPricing::CHANNELS, true) ? $request->input('canal') : 'direto';
        if (! $this->isBot($request)) {
            $this->track($deal, 'share', $canal);
        }

        return response()->noContent();
    }

    private function track(ImportDeal $deal, string $type, string $channel): void
    {
        $deal->events()->create(['type' => $type, 'channel' => $channel]);
        DB::table('import_deals')->where('id', $deal->id)->increment(['view' => 'views_count', 'cta' => 'cta_clicks', 'share' => 'share_clicks'][$type]);
    }

    private function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|headless/i', (string) $request->userAgent());
    }
}
