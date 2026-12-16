<?php

namespace App\Services;

use App\Enums\MarketingFormat;
use App\Enums\MarketingPostStatus;
use App\Enums\MarketingPostType;
use App\Marketing\RecommendationPostData;
use App\Marketing\TemplateRegistry;
use App\Models\ImportDeal;
use App\Models\MarketingPost;
use Illuminate\Support\Facades\Storage;

/**
 * Liga uma Oportunidade de Importação ao Marketing Studio: cria (ou atualiza) um post do tipo Recomendação
 * com o template "Oportunidade de Importação". Não há motor próprio de imagens: o editor/exportação são os do Studio.
 */
class ImportDealMarketing
{
    public const TEMPLATE = 'oportunidade';

    /** Instantâneo para o Studio. Poupança só se positiva (nunca negativa); referência só se existir. */
    public function data(ImportDeal $deal, array $photoPaths): array
    {
        $data = RecommendationPostData::fromInput([
            'brand' => $deal->brand, 'model' => $deal->model, 'version' => $deal->version, 'fuel' => $deal->fuel,
            'year' => $deal->year, 'mileage' => $deal->mileage, 'power' => $deal->power,
            'price' => $deal->turnkey_price,
            'savings' => $deal->showSavings() ? $deal->savings_amount : null,
            'equipment' => array_slice($deal->lines($deal->highlights) ?: $deal->lines($deal->equipment), 0, RecommendationPostData::MAX_EQUIPMENT),
            'url' => $this->url($deal, 'instagram'),
        ], $photoPaths);

        if ($deal->reference_price && ImportDealPricing::setting('show_reference', true)) {
            $data['reference_price'] = (float) $deal->reference_price;
        }
        $data['source'] = 'import_deal';
        $data['cta'] = 'Pedir cotação de importação';

        return $data;
    }

    /** Cria um post novo (rascunho) com as fotos copiadas e a legenda sugerida. */
    public function create(ImportDeal $deal, int $userId, string $format = 'feed_vertical'): MarketingPost
    {
        $all = TemplateRegistry::all();
        $key = (string) ImportDealPricing::setting('default_template', self::TEMPLATE);
        $template = isset($all[$key]) && $all[$key]->supportsType(MarketingPostType::Recomendacao) ? $all[$key] : $all[self::TEMPLATE];
        $format = MarketingFormat::tryFrom($format) && $template->supports(MarketingFormat::from($format)) ? $format : MarketingFormat::FeedVertical->value;

        $post = MarketingPost::create([
            'type' => MarketingPostType::Recomendacao,
            'template' => $template->key,
            'format' => $format,
            'status' => MarketingPostStatus::Rascunho,
            'title' => mb_substr($deal->displayTitle(), 0, 255),
            'source_type' => ImportDeal::class,
            'source_id' => $deal->id,
            'data' => [],
            'config' => [],
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        try {
            $post->update(['data' => $this->data($deal, $this->copyPhotos($deal, $post))] + $this->caption($deal));
        } catch (\Throwable $e) {
            Storage::disk('public')->deleteDirectory("marketing-posts/{$post->id}");
            $post->delete();
            throw $e;
        }
        $deal->update(['marketing_post_id' => $post->id]);

        return $post;
    }

    /** Relê os dados da oportunidade para um post existente (mantém as edições visuais e o texto já editado). */
    public function refresh(ImportDeal $deal, MarketingPost $post): MarketingPost
    {
        Storage::disk('public')->deleteDirectory("marketing-posts/{$post->id}");
        $config = $post->config ?? [];
        unset($config['photo_order'], $config['focal']);
        $update = ['data' => $this->data($deal, $this->copyPhotos($deal, $post)), 'config' => $config, 'updated_by' => auth()->id()];
        if (blank($post->caption)) {
            $update += $this->caption($deal);
        }
        $post->update($update);

        return $post;
    }

    /** @return list<string> */
    private function copyPhotos(ImportDeal $deal, MarketingPost $post): array
    {
        $paths = [];
        foreach ($deal->photos()->limit(\App\Marketing\PostContent::MAX_PHOTOS)->get() as $i => $photo) {
            if (! Storage::disk('public')->exists($photo->path)) {
                continue;
            }
            $dest = "marketing-posts/{$post->id}/" . ($i + 1) . '-' . basename($photo->path);
            Storage::disk('public')->copy($photo->path, $dest);
            $paths[] = $dest;
        }

        return $paths;
    }

    public function url(ImportDeal $deal, string $source): string
    {
        return $deal->publicUrl(['utm_source' => $source, 'utm_medium' => 'social', 'utm_campaign' => 'oportunidade-' . $deal->slug]);
    }

    /** @return array{caption: string, hashtags: string} */
    public function caption(ImportDeal $deal): array
    {
        $L = [];
        $L[] = '🚘 OPORTUNIDADE DE IMPORTAÇÃO';
        $L[] = '';
        $L[] = trim(implode(' ', array_filter([$deal->brand, $deal->model, $deal->version])));
        $L[] = '';
        if ($deal->year) {
            $L[] = '📅 ' . $deal->year;
        }
        if ($deal->mileage) {
            $L[] = '📍 ' . number_format((int) $deal->mileage, 0, ',', '.') . ' km';
        }
        if ($deal->fuel) {
            $L[] = ($deal->fuel === 'Elétrico' ? '⚡ ' : '⛽ ') . $deal->fuel;
        }
        $money = fn ($v) => number_format((float) $v, 0, ',', '.') . ' €';
        $prices = [];
        if ($deal->reference_price && ImportDealPricing::setting('show_reference', true)) {
            $prices[] = '🇵🇹 Referência em Portugal: ' . $money($deal->reference_price);
        }
        if ($deal->turnkey_price) {
            $prices[] = '🇪🇺 Estimativa chave na mão: ' . $money($deal->turnkey_price);
        }
        if ($prices) {
            $L[] = '';
            array_push($L, ...$prices);
        }
        if ($deal->showSavings()) {
            $L[] = '';
            $L[] = '💰 Poupança potencial: ' . $money($deal->savings_amount);
        }
        $L[] = '';
        $L[] = 'Descubra esta oportunidade e saiba como podemos tratar de todo o processo de importação por si.';
        $L[] = '';
        $L[] = $this->url($deal, 'instagram');
        $L[] = '';
        $L[] = 'Importar nunca foi tão fácil.';
        $L[] = '';
        $L[] = 'Valores estimados e sujeitos a confirmação de disponibilidade.';

        $tags = ['#izzycar', '#importacaoautomovel'];
        foreach ([$deal->brand, $deal->model] as $t) {
            $slug = preg_replace('/[^a-z0-9]/', '', strtolower(\Illuminate\Support\Str::ascii((string) $t)));
            if ($slug !== '') {
                $tags[] = '#' . $slug;
            }
        }
        $tags[] = '#carrosimportados';

        return ['caption' => implode("\n", $L), 'hashtags' => implode(' ', array_slice(array_unique($tags), 0, 6))];
    }
}
