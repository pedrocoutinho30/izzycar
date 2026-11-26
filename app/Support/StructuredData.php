<?php

namespace App\Support;

use App\Models\NewsArticle;
use App\Models\Setting;
use App\Models\V3Vehicle;

/**
 * Dados estruturados (schema.org, JSON-LD) do site público, num só sítio.
 *
 * Construtores puros que devolvem arrays; o componente <x-iz.jsonld :data="…"/> imprime-os com json().
 * Regras: só factos verdadeiros e visíveis na página (diretrizes do Google), sem aggregateRating/Review
 * auto-atribuídos, sem preços inventados; URLs absolutos; valores nulos/vazios são retirados (clean()).
 * Os blocos mantêm as chaves e os valores que as vistas montavam à mão (StructuredDataCharacterizationTest).
 */
final class StructuredData
{
    public const CONTEXT = 'https://schema.org';

    /** Identificador da empresa (o mesmo do bloco AutoDealer do layout), para referências por @id. */
    public const ORGANIZATION_ID = 'https://izzycar.pt/#autodealer';

    public const WEBSITE_ID = 'https://izzycar.pt/#website';

    public const SITE_URL = 'https://izzycar.pt';

    public const LOGO_URL = 'https://izzycar.pt/storage/settings/logo_redondo.png';

    /** Redes sociais usadas quando as definições não existem (as mesmas do layout). */
    private const DEFAULT_FACEBOOK = 'https://www.facebook.com/profile.php?id=61572831810539';

    private const DEFAULT_INSTAGRAM = 'https://www.instagram.com/izzycarpt/';

    private const HEADLINE_MAX = 110;

    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    // ── Saída ───────────────────────────────────────────────────────────────

    /**
     * JSON seguro para dentro de <script type="application/ld+json">: "<", ">" e "&" saem como <, > e
     * &, por isso nenhum valor consegue fechar o <script>. Recebe um bloco ou uma lista de blocos.
     */
    public static function json(array $data, bool $pretty = false): string
    {
        return json_encode(self::clean($data), self::JSON_FLAGS | ($pretty ? JSON_PRETTY_PRINT : 0)) ?: '{}';
    }

    /**
     * Blocos a imprimir: aceita null, um bloco ou uma lista de blocos (nulls ignorados).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function blocks(?array $data): array
    {
        if (! $data) {
            return [];
        }

        return array_values(array_filter(array_is_list($data) ? $data : [$data], fn ($b) => is_array($b) && $b !== []));
    }

    /** Retira, recursivamente, valores null, strings vazias e listas/objetos vazios; as listas são renumeradas. */
    public static function clean(array $data): array
    {
        $isList = array_is_list($data);
        $out = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = self::clean($value);
            } elseif (is_string($value)) {
                $value = trim($value) === '' ? null : $value;
            }
            if ($value === null || $value === []) {
                continue;
            }
            $out[$key] = $value;
        }

        return $isList ? array_values($out) : $out;
    }

    /** URL absoluto: deixa como está o que já começa por http(s)://, o resto passa por url(). */
    public static function absoluteUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : url($url);
    }

    /** Texto simples: sem etiquetas HTML nem entidades, sem espaços nas pontas. */
    public static function text(?string $html): string
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** Código de língua da página (pt-PT), como o atributo lang do layout. */
    public static function language(): string
    {
        $locale = app()->getLocale();

        return str_replace('_', '-', config("locales.available.$locale.regional") ?: $locale);
    }

    /** Nó com @context e @type, já limpo. */
    public static function node(string $type, array $fields): array
    {
        return self::clean(['@context' => self::CONTEXT, '@type' => $type] + $fields);
    }

    // ── Empresa e site ──────────────────────────────────────────────────────

    /** Redes sociais das definições (as mesmas do rodapé), só URLs http(s). */
    public static function sameAs(): array
    {
        $links = [
            Setting::cachedValue('facebook') ?? self::DEFAULT_FACEBOOK,
            Setting::cachedValue('insta') ?? self::DEFAULT_INSTAGRAM,
        ];

        return array_values(array_filter($links, fn ($url) => SafeUrl::isHttp($url)));
    }

    /**
     * A empresa (AutoDealer, que já é um Organization/LocalBusiness), com o @id usado pelas outras referências.
     * Contactos e redes vêm das definições (os mesmos do rodapé). Não há horário nas definições nem no site:
     * por isso não há openingHours. Sem aggregateRating/review.
     */
    public static function organization(): array
    {
        $o = 'seo.schema.organization.';
        $phone = (string) Setting::cachedValue('phone', '');
        $email = (string) Setting::cachedValue('email', '');
        $address = (string) Setting::cachedValue('address', '');

        $services = collect(__($o.'services'))->map(fn ($s) => [
            '@type' => 'Offer',
            'itemOffered' => ['@type' => 'Service', 'name' => $s['name'], 'description' => $s['description'], 'url' => self::SITE_URL.$s['path']],
        ])->values()->all();

        $contact = trim($phone) !== '' || trim($email) !== '' ? [[
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'telephone' => $phone,
            'email' => $email,
            'areaServed' => 'PT',
            'availableLanguage' => self::language(),
        ]] : null;

        return self::node('AutoDealer', [
            '@id' => self::ORGANIZATION_ID,
            'name' => __('seo.site_name'),
            'url' => self::SITE_URL,
            'logo' => ['@type' => 'ImageObject', 'url' => self::LOGO_URL, 'width' => 192, 'height' => 192],
            'image' => self::LOGO_URL,
            'description' => __($o.'description'),
            'telephone' => $phone,
            'email' => $email,
            'priceRange' => __($o.'price_range'),
            'currenciesAccepted' => 'EUR',
            'paymentAccepted' => __($o.'payment_accepted'),
            'areaServed' => ['@type' => 'Country', 'name' => __($o.'country')],
            'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'PT', 'streetAddress' => $address],
            'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => __($o.'catalog_name'), 'itemListElement' => $services],
            'sameAs' => self::sameAs(),
            'contactPoint' => $contact,
        ]);
    }

    /** O site (sem SearchAction: o site não tem pesquisa geral). */
    public static function webSite(): array
    {
        return self::node('WebSite', [
            '@id' => self::WEBSITE_ID,
            'name' => __('seo.site_name'),
            'url' => self::SITE_URL,
            'inLanguage' => self::language(),
            'publisher' => ['@id' => self::ORGANIZATION_ID],
        ]);
    }

    /** Referência à empresa como fornecedor de um serviço/página (com @id para a ligar ao bloco do layout). */
    public static function provider(bool $withSameAs = false): array
    {
        return self::clean([
            '@type' => 'AutoDealer',
            '@id' => self::ORGANIZATION_ID,
            'name' => __('seo.site_name'),
            'url' => route('frontend.home'),
            'sameAs' => $withSameAs ? self::sameAs() : null,
        ]);
    }

    // ── Navegação, FAQ e listas ─────────────────────────────────────────────

    /**
     * Trilho de navegação. Cada item: name (ou label, como no <x-iz.breadcrumb>) e url (ou item).
     * Um item sem URL (o último, a página atual) leva $currentUrl, se dado. $nested: sem @context (dentro de outro nó).
     */
    public static function breadcrumb(array $items, ?string $currentUrl = null, bool $nested = false): array
    {
        $list = [];
        foreach (array_values($items) as $i => $item) {
            $url = $item['url'] ?? $item['item'] ?? null;
            $list[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => (string) ($item['name'] ?? $item['label'] ?? ''),
                'item' => self::absoluteUrl($url ?: ($i === count($items) - 1 ? $currentUrl : null)),
            ];
        }
        $node = ['@type' => 'BreadcrumbList', 'itemListElement' => $list];

        return $nested ? self::clean($node) : self::node('BreadcrumbList', $node);
    }

    /**
     * FAQPage da FAQ visível na página. Cada item: q (pergunta) e text ou a (resposta); HTML retirado.
     * Sem perguntas devolve null (não há FAQ sem perguntas e respostas visíveis).
     */
    public static function faq(iterable $qa): ?array
    {
        $questions = [];
        foreach ($qa as $item) {
            $q = self::text($item['q'] ?? '');
            $a = self::text((string) ($item['text'] ?? $item['a'] ?? ''));
            if ($q !== '' && $a !== '') {
                $questions[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
            }
        }

        return $questions ? self::node('FAQPage', ['mainEntity' => $questions]) : null;
    }

    /**
     * ItemList: cada item é um array de campos do ListItem (p. ex. url + name, ou name + description), na ordem dada.
     * $fields vão antes da lista (name, url…). Sem itens devolve null.
     */
    public static function itemList(iterable $items, array $fields = []): ?array
    {
        $list = [];
        foreach ($items as $item) {
            $list[] = ['@type' => 'ListItem', 'position' => count($list) + 1] + $item;
        }

        return $list ? self::node('ItemList', $fields + ['itemListElement' => $list]) : null;
    }

    // ── Serviços ───────────────────────────────────────────────────────────

    /** Service (páginas de importação, legalização, consignação): os campos na ordem dada. */
    public static function service(array $fields): array
    {
        return self::node('Service', $fields);
    }

    /** HowTo com os passos do CMS (título + texto sem HTML). Sem passos devolve null. */
    public static function howTo(array $fields, iterable $steps): ?array
    {
        $list = [];
        foreach ($steps as $s) {
            $list[] = ['@type' => 'HowToStep', 'position' => count($list) + 1, 'name' => $s['title'] ?? '', 'text' => trim(strip_tags($s['content'] ?? ''))];
        }

        return $list ? self::node('HowTo', $fields + ['step' => $list]) : null;
    }

    // ── Viaturas ───────────────────────────────────────────────────────────

    /** Preço público da viatura (o que a ficha mostra como preço atual, com desconto), ou null se não houver oferta. */
    public static function publicPrice(V3Vehicle $vehicle): ?string
    {
        return $vehicle->status === 'em_stock' && $vehicle->currentPrice() > 0
            ? (string) round($vehicle->currentPrice())
            : null;
    }

    /**
     * Car + Offer da ficha da viatura. Só há bloco quando o preço é público (em stock e preço > 0); vendida, reservada
     * ou sem preço não tem Car/Offer. O preço é o preço atual mostrado na ficha (o promocional quando há desconto).
     * $transmission: a caixa que a ficha mostra (vem dos atributos), se houver.
     */
    public static function vehicle(V3Vehicle $vehicle, string $url, ?string $transmission = null): ?array
    {
        $price = self::publicPrice($vehicle);
        if ($price === null) {
            return null;
        }

        $cover = $vehicle->photos->where('is_cover', true)->first() ?? $vehicle->photos->first();
        $image = $cover ? asset('storage/'.$cover->path) : asset('img/logo-transparente.jpeg');
        $condition = 'https://schema.org/UsedCondition';

        $car = [
            'name' => trim(($vehicle->brand ?? '').' '.($vehicle->model ?? '').($vehicle->version ? ' '.$vehicle->version : '')),
            'brand' => ['@type' => 'Brand', 'name' => $vehicle->brand ?? ''],
            'model' => $vehicle->model ?? '',
            'image' => self::absoluteUrl($image),
            'url' => $url,
            'itemCondition' => $condition,
            'vehicleConfiguration' => $vehicle->version ?: null,
            'vehicleModelDate' => $vehicle->year ? (string) $vehicle->year : null,
            'mileageFromOdometer' => $vehicle->kilometers ? ['@type' => 'QuantitativeValue', 'value' => $vehicle->kilometers, 'unitCode' => 'KMT'] : null,
            'fuelType' => $vehicle->fuel ? ucfirst($vehicle->fuel) : null,
            'vehicleTransmission' => $transmission,
            'color' => $vehicle->color ?: null,
            'productID' => $vehicle->reference ?: null,
            'engineDisplacement' => $vehicle->cylinder_capacity ? ['@type' => 'QuantitativeValue', 'value' => $vehicle->cylinder_capacity, 'unitCode' => 'CMQ'] : null,
            'vehicleEngine' => $vehicle->power ? ['@type' => 'EngineSpecification', 'enginePower' => ['@type' => 'QuantitativeValue', 'value' => $vehicle->power, 'unitCode' => 'BHP']] : null,
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'price' => $price,
                'priceCurrency' => 'EUR',
                'itemCondition' => $condition,
                'availability' => 'https://schema.org/InStock',
                'seller' => ['@type' => 'AutoDealer', '@id' => self::ORGANIZATION_ID, 'name' => __('seo.site_name')],
            ],
        ];

        return self::node('Car', $car);
    }

    // ── Notícias ───────────────────────────────────────────────────────────

    /** Autor/editor dos artigos: a empresa (o editor com o logótipo). */
    private static function newsOrganization(bool $withLogo, bool $logoSize = true): array
    {
        return array_filter([
            '@type' => 'Organization', 'name' => __('seo.site_name'), 'url' => self::SITE_URL,
            'logo' => $withLogo ? ['@type' => 'ImageObject', 'url' => self::LOGO_URL] + ($logoSize ? ['width' => 192, 'height' => 192] : []) : null,
        ]);
    }

    /**
     * Article de uma notícia (as mesmas chaves da página anterior). Imagem: a capa (mostrada a 1200x630 no artigo)
     * ou, sem capa, o logótipo. Datas reais: publicação (ou, sem ela, a criação do registo) e última alteração.
     */
    public static function article(NewsArticle $news, string $url): array
    {
        $cover = ! empty($news->cover_image) ? asset('storage/'.$news->cover_image) : null;
        $image = $cover
            ? ['@type' => 'ImageObject', 'url' => self::absoluteUrl($cover), 'width' => 1200, 'height' => 630]
            : ['@type' => 'ImageObject', 'url' => self::absoluteUrl(asset('img/logo-simples.png'))];

        $published = $news->published_at ?? $news->created_at;
        $modified = $news->updated_at ?? $published;
        $headline = (string) $news->title;
        if (mb_strlen($headline) > self::HEADLINE_MAX) {
            $headline = rtrim(mb_substr($headline, 0, self::HEADLINE_MAX - 1)).'…';
        }

        return self::node('Article', [
            'headline' => $headline,
            'description' => self::text($news->seo_description ?: ($news->subtitle ?? '')),
            'image' => $image,
            'datePublished' => $published?->toIso8601String(),
            'dateModified' => $modified?->toIso8601String(),
            'author' => self::newsOrganization(false),
            'publisher' => self::newsOrganization(true),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        ]);
    }

    /** Blog (lista de notícias), como na página anterior. */
    public static function blog(string $name, string $description): array
    {
        return self::node('Blog', [
            'name' => $name,
            'description' => $description,
            'url' => self::SITE_URL.'/noticias',
            'publisher' => self::newsOrganization(true, false),
        ]);
    }
}
