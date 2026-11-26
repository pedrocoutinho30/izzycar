@extends('layouts.iz')

{{-- Detalhe público de viatura (spec §7): uma só view responsiva, sem variantes desktop/mobile nem modais.
     Dados do VehiclesController@vehicleDetails (inalterado): $vehicle (com photos e attributeValues), $attributes
     (grupos ordenados), $potencia, $caixa, $cilindrada, $autonomia (dos atributos) e $last_vehicles.
     SEO e JSON-LD (Car + Offer só com preço público, BreadcrumbList) com o mesmo conteúdo da página anterior.
     Sem JS: galeria em faixa deslizante com links para cada fotografia, partilha por links, contacto por POST normal
     (o ContactController devolve back() com 'success' ou erros). Com JS: public/js/izzy-vehicle-detail.js. --}}
@php
    use Illuminate\Support\Str;

    $photos = $vehicle->photos->values();
    $coverPhoto = $vehicle->photos->where('is_cover', true)->first() ?? $vehicle->photos->first();
    $coverPhotoUrl = $coverPhoto ? asset('storage/'.$coverPhoto->path) : asset('img/logo-transparente.jpeg');

    /* ── Textos de SEO (iguais aos anteriores) ───────────────────────────── */
    $vehicleFullName = trim(($vehicle->brand ?? '').' '.($vehicle->model ?? '').($vehicle->version ? ' '.$vehicle->version : ''));
    $nameWithYear = $vehicleFullName.($vehicle->year ? ' '.$vehicle->year : '');
    $ogTitle = __('vehicles.detail.seo.og_title', ['name' => $nameWithYear]);

    $descParts = [__('vehicles.detail.seo.desc_intro', ['name' => $vehicleFullName])];
    if ($vehicle->year) $descParts[] = __('vehicles.detail.seo.desc_year', ['year' => $vehicle->year]);
    if ($vehicle->kilometers) $descParts[] = __('vehicles.detail.seo.desc_km', ['km' => number_format($vehicle->kilometers, 0, ',', '.')]);
    if ($vehicle->fuel) $descParts[] = ucfirst($vehicle->fuel).'.';
    if ($vehicle->currentPrice() > 0) $descParts[] = __('vehicles.detail.seo.desc_price', ['price' => number_format($vehicle->currentPrice(), 0, ',', '.')]);
    $descParts[] = __('vehicles.detail.seo.desc_outro');
    $ogDescription = implode(' ', $descParts);

    $currentUrl = url()->current();

    /* ── Schema.org: Car com oferta só quando o preço é público (em_stock + preço), como antes ── */
    $publicPrice = $vehicle->status === 'em_stock' && $vehicle->currentPrice() > 0
        ? (string) round($vehicle->currentPrice())
        : null;

    $schema = null;
    if ($publicPrice !== null) {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            'name' => $vehicleFullName,
            'brand' => ['@type' => 'Brand', 'name' => $vehicle->brand ?? ''],
            'model' => $vehicle->model ?? '',
            'image' => $coverPhotoUrl,
            'url' => $currentUrl,
            'itemCondition' => 'https://schema.org/UsedCondition',
        ];
        if ($vehicle->version) $schema['vehicleConfiguration'] = $vehicle->version;
        if ($vehicle->year) $schema['vehicleModelDate'] = (string) $vehicle->year;
        if ($vehicle->kilometers) $schema['mileageFromOdometer'] = ['@type' => 'QuantitativeValue', 'value' => $vehicle->kilometers, 'unitCode' => 'KMT'];
        if ($vehicle->fuel) $schema['fuelType'] = ucfirst($vehicle->fuel);
        if ($vehicle->color) $schema['color'] = $vehicle->color;
        if ($vehicle->reference) $schema['productID'] = $vehicle->reference;
        if ($vehicle->cylinder_capacity) $schema['engineDisplacement'] = ['@type' => 'QuantitativeValue', 'value' => $vehicle->cylinder_capacity, 'unitCode' => 'CMQ'];
        if ($vehicle->power) $schema['vehicleEngine'] = ['@type' => 'EngineSpecification', 'enginePower' => ['@type' => 'QuantitativeValue', 'value' => $vehicle->power, 'unitCode' => 'BHP']];
        $schema['offers'] = [
            '@type' => 'Offer',
            'url' => $currentUrl,
            'price' => $publicPrice,
            'priceCurrency' => 'EUR',
            'itemCondition' => 'https://schema.org/UsedCondition',
            'availability' => 'https://schema.org/InStock',
            'seller' => ['@type' => 'AutoDealer', '@id' => 'https://izzycar.pt/#autodealer', 'name' => 'Izzycar'],
        ];
    }

    $breadcrumbLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('vehicles.seo.breadcrumb_home'), 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('vehicles.seo.breadcrumb_list'), 'item' => url('/viaturas')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $nameWithYear, 'item' => $currentUrl],
        ],
    ];
    $ldFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

    /* ── Página ──────────────────────────────────────────────────────────── */
    // Título como no cartão: marca, modelo, sub_model e versão.
    $title = trim(implode(' ', array_filter([$vehicle->brand, $vehicle->model, $vehicle->sub_model, $vehicle->version], fn ($p) => trim((string) $p) !== '')));
    $altBase = trim(($vehicle->brand ?? '').' '.($vehicle->model ?? ''));
    $status = in_array($vehicle->status, ['reservado', 'vendido'], true) ? $vehicle->status : null;
    $showPrice = ! $status && (float) $vehicle->asking_price > 0;

    // Ficha resumida: o mesmo conjunto de antes (com "—" quando falta o dado). Potência e cilindrada vêm dos
    // atributos e, na falta deles, das colunas da viatura.
    $power = $potencia ?: $vehicle->power;
    $displacement = $cilindrada ?: $vehicle->cylinder_capacity;
    $facts = [
        'year' => $vehicle->year ?: null,
        'km' => $vehicle->kilometers ? __('vehicles.detail.facts.km_value', ['km' => iz_number((float) $vehicle->kilometers)]) : null,
        'fuel' => $vehicle->fuel ?: null,
    ];
    if ($vehicle->fuel !== 'Elétrico') {
        $facts['displacement'] = $displacement ? __('vehicles.detail.facts.displacement_value', ['value' => $displacement]) : null;
    }
    $facts['power'] = $power ? __('vehicles.detail.facts.power_value', ['value' => $power]) : null;
    $facts['gearbox'] = $caixa ?: null;
    if ($vehicle->fuel === 'Elétrico' || str_contains($vehicle->fuel ?? '', 'Híbrido')) {
        $facts['range'] = $autonomia ?: null;
    }

    // Equipamento: os mesmos grupos de antes, sem os dados que já estão na ficha.
    $equipment = collect($attributes)
        ->map(fn ($attrs) => collect($attrs)->reject(fn ($v, $k) => in_array($k, ['Potência', 'Cilindrada', 'Transmissão'], true))->all())
        ->filter(fn ($attrs) => count($attrs) > 0);

    // WhatsApp com o número das definições e a mesma mensagem de antes.
    $phoneDigits = preg_replace('/\D+/', '', (string) (App\Models\Setting::cached()->where('label', 'phone')->first()?->value ?? ''));
    $detailUrl = route('vehicles.details', ['brand' => Str::slug($vehicle->brand ?? ''), 'model' => Str::slug($vehicle->model ?? ''), 'id' => $vehicle->reference]);
    $waText = __('vehicles.detail.cta.whatsapp_message', ['vehicle' => $vehicleFullName, 'reference' => $vehicle->reference, 'url' => $detailUrl]);

    $related = $last_vehicles->where('id', '!=', $vehicle->id)->take(3)->values();

    // Erros do formulário de contacto (validação do controller e limite do anti-spam).
    $contactErrors = $errors->hasAny(['name', 'phone', 'email', 'message', 'url']);
@endphp

@section('title', __('vehicles.detail.seo.title', ['name' => $nameWithYear]))
@section('meta_description', $ogDescription)

@push('head')
<link rel="canonical" href="{{ $currentUrl }}">
<meta property="og:type" content="product">
<meta property="og:locale" content="pt_PT">
<meta property="og:site_name" content="{{ __('seo.site_name') }}">
<meta property="og:url" content="{{ $currentUrl }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:image" content="{{ $coverPhotoUrl }}">
<meta property="og:image:secure_url" content="{{ $coverPhotoUrl }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $vehicleFullName }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDescription }}">
<meta name="twitter:image" content="{{ $coverPhotoUrl }}">
@if($schema)
<script type="application/ld+json">{!! json_encode($schema, $ldFlags) !!}</script>
@endif
<script type="application/ld+json">{!! json_encode($breadcrumbLd, $ldFlags) !!}</script>
@endpush

@section('content')
<x-iz.section class="iz-vd" data-vd>
    <div class="iz-vd-top">
        <x-iz.breadcrumb class="iz-vd-crumbs" :items="[
            ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
            ['label' => __('vehicles.page.breadcrumb'), 'url' => route('vehicles.list')],
            ['label' => $title],
        ]" />
        <a href="{{ route('vehicles.list') }}" class="iz-link-arrow iz-vd-back"><x-iz.icon name="arrow-left" size="20" /><span>{{ __('vehicles.detail.cta.back') }}</span></a>
    </div>

    <div class="iz-vd-layout">
        {{-- Galeria --}}
        <div class="iz-vd-gallery" data-vd-gallery role="group" aria-label="{{ __('vehicles.detail.gallery.label') }}">
            @if($photos->isEmpty())
            <div class="iz-vd-gallery__empty">
                <x-iz.icon name="car" size="56" />
                <p>{{ __('vehicles.detail.gallery.no_photo') }}</p>
            </div>
            @else
            <div class="iz-vd-gallery__stage">
                <ul class="iz-vd-gallery__track" data-vd-track>
                    @foreach($photos as $i => $photo)
                    @php $alt = __('vehicles.detail.gallery.photo_alt', ['vehicle' => $altBase, 'n' => $i + 1]); @endphp
                    <li class="iz-vd-gallery__slide" id="iz-vd-foto-{{ $i + 1 }}">
                        <a href="{{ asset('storage/'.$photo->path) }}" class="iz-vd-gallery__open" data-vd-open="{{ $i }}">
                            <img src="{{ asset('storage/'.$photo->path) }}" alt="{{ $alt }}" width="1200" height="900"
                                 loading="{{ $i === 0 ? 'eager' : 'lazy' }}" decoding="async" @if($i === 0) fetchpriority="high" @endif data-vd-photo
                                 style="object-position: {{ (int) ($photo->focal_x ?? 50) }}% {{ (int) ($photo->focal_y ?? 50) }}%">
                        </a>
                    </li>
                    @endforeach
                </ul>
                @if($photos->count() > 1)
                <button type="button" class="iz-vd-gallery__nav iz-vd-gallery__nav--prev" data-vd-prev hidden>
                    <x-iz.icon name="arrow-left" size="22" /><span class="iz-visually-hidden">{{ __('vehicles.detail.gallery.prev') }}</span>
                </button>
                <button type="button" class="iz-vd-gallery__nav iz-vd-gallery__nav--next" data-vd-next hidden>
                    <x-iz.icon name="arrow-right" size="22" /><span class="iz-visually-hidden">{{ __('vehicles.detail.gallery.next') }}</span>
                </button>
                <p class="iz-vd-gallery__count" data-vd-count data-tpl="{{ __('vehicles.detail.gallery.counter') }}" aria-live="polite" hidden></p>
                @endif
            </div>
            @if($photos->count() > 1)
            <ul class="iz-vd-gallery__thumbs" aria-label="{{ __('vehicles.detail.gallery.thumbs') }}">
                @foreach($photos as $i => $photo)
                <li>
                    <a href="#iz-vd-foto-{{ $i + 1 }}" class="iz-vd-gallery__thumb" data-vd-thumb="{{ $i }}" @if($i === 0) aria-current="true" @endif>
                        <img src="{{ asset('storage/'.$photo->path) }}" alt="" width="160" height="120" loading="lazy" decoding="async"
                             style="object-position: {{ (int) ($photo->focal_x ?? 50) }}% {{ (int) ($photo->focal_y ?? 50) }}%">
                        <span class="iz-visually-hidden">{{ __('vehicles.detail.gallery.show', ['n' => $i + 1]) }}</span>
                    </a>
                </li>
                @endforeach
            </ul>
            @endif
            @endif
        </div>

        {{-- Resumo: título, estado/preço, ações e ficha --}}
        <div class="iz-vd-summary">
            <h1 class="iz-vd-title">{{ $title }}</h1>

            <div class="iz-vd-price-row">
                @if($status)
                <span class="iz-vd-status iz-vd-status--{{ $status }}">{{ __('vehicles.status.'.$status) }}</span>
                @elseif($showPrice)
                @if($vehicle->hasDiscount())
                <p class="iz-vd-price iz-vd-price--discount">
                    <span class="iz-vd-price__label">{{ __('vehicles.detail.price_now') }}</span>
                    <span class="iz-vd-price__row">
                        <span class="iz-vd-price__value">{{ iz_money($vehicle->currentPrice()) }}</span>
                        <span class="iz-vd-price__was"><span class="iz-visually-hidden">{{ __('vehicles.detail.price_was') }}: </span><del>{{ iz_money((float) $vehicle->asking_price) }}</del></span>
                    </span>
                </p>
                @else
                <p class="iz-vd-price"><span class="iz-vd-price__label">{{ __('vehicles.detail.price') }}</span> <span class="iz-vd-price__value">{{ iz_money((float) $vehicle->asking_price) }}</span></p>
                @endif
                @if($vehicle->purchase_type === 'Geral')
                <span class="iz-vd-vat">{{ __('vehicles.detail.vat') }}</span>
                @endif
                @endif
            </div>

            <div class="iz-vd-actions">
                <x-iz.button href="#contacto" icon="arrow-right">{{ __('vehicles.detail.cta.contact') }}</x-iz.button>
                @if($phoneDigits !== '')
                <a href="https://wa.me/{{ $phoneDigits }}?text={{ rawurlencode($waText) }}" class="iz-btn iz-btn--secondary" target="_blank" rel="noopener"
                   aria-label="{{ __('vehicles.detail.cta.whatsapp_label') }}"><x-iz.icon name="whatsapp" size="20" />{{ __('vehicles.detail.cta.whatsapp') }}</a>
                @endif
            </div>

            <div class="iz-vd-share" data-vd-share data-url="{{ $detailUrl }}" data-title="{{ $title }}">
                <p class="iz-vd-share__label">{{ __('vehicles.detail.share.title') }}</p>
                <ul class="iz-vd-share__list">
                    <li><button type="button" class="iz-btn iz-btn--secondary iz-vd-share__btn" data-vd-native hidden><x-iz.icon name="share" size="20" />{{ __('vehicles.detail.share.native') }}</button></li>
                    <li><a class="iz-btn iz-btn--secondary iz-vd-share__btn" href="https://wa.me/?text={{ rawurlencode($title.' - '.$detailUrl) }}" target="_blank" rel="noopener" aria-label="{{ __('vehicles.detail.share.whatsapp') }}"><x-iz.icon name="whatsapp" size="20" />{{ __('footer.whatsapp') }}</a></li>
                    <li><a class="iz-btn iz-btn--secondary iz-vd-share__btn" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($detailUrl) }}" target="_blank" rel="noopener" aria-label="{{ __('vehicles.detail.share.facebook') }}"><x-iz.icon name="facebook" size="20" />{{ __('footer.facebook') }}</a></li>
                    <li><button type="button" class="iz-btn iz-btn--secondary iz-vd-share__btn" data-vd-copy hidden><x-iz.icon name="link" size="20" />{{ __('vehicles.detail.share.copy') }}</button></li>
                </ul>
                <p class="iz-vd-share__status" role="status" data-vd-share-status data-copied="{{ __('vehicles.detail.share.copied') }}"></p>
            </div>

            <h2 class="iz-visually-hidden">{{ __('vehicles.detail.facts.title') }}</h2>
            <dl class="iz-vd-facts">
                @foreach($facts as $key => $value)
                <div class="iz-vd-facts__item">
                    <dt>{{ __('vehicles.detail.facts.'.$key) }}</dt>
                    <dd>@if($value !== null && $value !== ''){{ $value }}@else<span aria-hidden="true">—</span><span class="iz-visually-hidden">{{ __('vehicles.detail.facts.empty') }}</span>@endif</dd>
                </div>
                @endforeach
            </dl>
        </div>
    </div>

    @if($equipment->isNotEmpty())
    <div class="iz-vd-equipment">
        <h2 class="iz-vd-h2">{{ __('vehicles.detail.equipment.title') }}</h2>
        <div class="iz-vd-equipment__grid">
            @foreach($equipment as $group => $attrs)
            <div class="iz-vd-equipment__group">
                <h3 class="iz-vd-equipment__title">{{ $group }}</h3>
                <ul class="iz-vd-equipment__list">
                    @foreach($attrs as $attr => $value)
                    <li><x-iz.icon name="check" size="18" class="iz-vd-equipment__icon" /><span>{{ $attr == $value ? $attr : $attr.': '.$value }}</span></li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</x-iz.section>

{{-- Contacto (formulário do antigo modal; mesmos campos, POST normal) --}}
<x-iz.section tone="soft" id="contacto" width="narrow" class="iz-vd-contact iz-import-form">
    <x-iz.heading :title="__('vehicles.detail.contact.title')" :subtitle="__('vehicles.detail.contact.text')" />

    @if(session('success'))
    <div class="iz-import-form__success" role="status" tabindex="-1" autofocus data-vd-result>
        <x-iz.icon name="check" size="28" class="iz-import-form__success-icon" />
        <div>
            <h3 class="iz-h3">{{ __('vehicles.detail.contact.success_title') }}</h3>
            <p>{{ session('success') }}</p>
        </div>
    </div>
    @endif
    @error('limite')
    <p class="iz-import-form__alert" role="alert" tabindex="-1" autofocus data-vd-result>{{ $message }}</p>
    @enderror
    @if($contactErrors)
    <p class="iz-import-form__alert" role="alert" tabindex="-1" @unless($errors->has('limite')) autofocus @endunless data-vd-result>{{ __('forms.status.check_fields') }}</p>
    @endif

    <form action="{{ route('contact.vehicle') }}" method="post" aria-label="{{ __('vehicles.detail.contact.label') }}" data-vd-contact>
        @csrf
        @include('frontend.partials._honeypot')
        <input type="hidden" name="url" value="{{ request()->fullUrl() }}">

        <p class="iz-import-form__note">{{ __('forms.required_note') }}</p>
        <div class="iz-import-form__grid">
            <x-iz.field name="name" :label="__('vehicles.detail.contact.name')" :placeholder="__('vehicles.detail.contact.name_placeholder')" required autocomplete="name" maxlength="255" />
            <x-iz.field name="phone" type="tel" :label="__('vehicles.detail.contact.phone')" :placeholder="__('vehicles.detail.contact.phone_placeholder')" required autocomplete="tel" inputmode="tel" />
        </div>
        <x-iz.field name="email" type="email" :label="__('vehicles.detail.contact.email')" :placeholder="__('vehicles.detail.contact.email_placeholder')" optional autocomplete="email" maxlength="255" />
        <x-iz.field name="message" :label="__('vehicles.detail.contact.message')">
            <x-iz.input type="textarea" id="message" rows="4" :placeholder="__('vehicles.detail.contact.message_placeholder')" required maxlength="500" />
        </x-iz.field>
        <p class="iz-import-form__privacy"><x-iz.icon name="shield" size="20" />{{ __('forms.privacy') }}</p>
        <div class="iz-vd-contact__submit">
            <button type="submit" class="iz-btn iz-btn--primary" data-vd-submit data-sending="{{ __('forms.status.sending') }}">{{ __('vehicles.detail.contact.submit') }}</button>
        </div>
    </form>
</x-iz.section>

@if($related->count())
<x-iz.section class="iz-vd-related">
    <div class="iz-home-vehicles__head">
        <x-iz.heading :title="__('vehicles.detail.related.title')" :subtitle="__('vehicles.detail.related.text')" />
        <x-iz.link-arrow :href="route('vehicles.list')">{{ __('vehicles.detail.related.all') }}</x-iz.link-arrow>
    </div>
    <div class="iz-veh-grid">
        @foreach($related as $rv)
        @include('frontend.partials.iz.vehicle-card', ['vehicle' => $rv])
        @endforeach
    </div>
</x-iz.section>
@endif

{{-- Ampliação (só com JS; sem JS cada fotografia abre como ficheiro) --}}
@if($photos->isNotEmpty())
<dialog class="iz-vd-lightbox" data-vd-lightbox aria-label="{{ __('vehicles.detail.gallery.viewer') }}">
    <button type="button" class="iz-vd-lightbox__btn iz-vd-lightbox__close" data-vd-lb-close>
        <x-iz.icon name="close" size="24" /><span class="iz-visually-hidden">{{ __('vehicles.detail.gallery.close') }}</span>
    </button>
    <img class="iz-vd-lightbox__img" src="" alt="" data-vd-lb-img>
    @if($photos->count() > 1)
    <button type="button" class="iz-vd-lightbox__btn iz-vd-lightbox__prev" data-vd-lb-prev>
        <x-iz.icon name="arrow-left" size="24" /><span class="iz-visually-hidden">{{ __('vehicles.detail.gallery.prev') }}</span>
    </button>
    <button type="button" class="iz-vd-lightbox__btn iz-vd-lightbox__next" data-vd-lb-next>
        <x-iz.icon name="arrow-right" size="24" /><span class="iz-visually-hidden">{{ __('vehicles.detail.gallery.next') }}</span>
    </button>
    <p class="iz-vd-lightbox__count" data-vd-lb-count aria-live="polite"></p>
    @endif
</dialog>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-vehicle-detail.js') }}?v={{ @filemtime(public_path('js/izzy-vehicle-detail.js')) }}" defer></script>
@endpush
