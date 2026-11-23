@extends('layouts.iz')

{{-- Simulador de custos de importação (spec §7), em layouts.iz. CostSimulatorController@index / @calculate
     (inalterados): mesmos nomes de campos, action, honeypot e CSRF; o POST redireciona para esta página com
     'pending_email' e o resultado vai por email (ligação /simulador-custos/resultado/{token}).
     Sem JS: todos os campos visíveis, validação nativa do browser e erros do servidor por campo. Com JS
     (public/js/izzy-simulator.js): modelos por marca, campos conforme o combustível e o tipo de veículo,
     formatação do valor do carro. --}}
@php
    $f = 'simulator.form.fields.';
    $o = 'simulator.form.options.';
    $ph = 'simulator.form.placeholders.';
    $h = 'simulator.form.hints.';
    $pageUrl = route('frontend.cost-simulator');

    // Mesmo intervalo que o controller aceita (500 € a 999 999 €), só para a dica do campo.
    $valorHint = __($h.'valor_carro', ['min' => iz_number(500), 'max' => iz_number(999999)]);

    $formErrors = $errors->hasAny(['name', 'email', 'phone', 'data_processing_consent', 'valor_carro']);
    $oldBrand = (string) old('brand');
    $oldModel = (string) old('model');
    // O envio vem de uma tentativa falhada: respeita o que a pessoa deixou por assinalar.
    $freshForm = ! request()->hasSession() || ! session()->hasOldInput();

    $jsonLd = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => __('simulator.seo.title'),
            'description' => __('simulator.seo.app_description'),
            'url' => $pageUrl,
            'applicationCategory' => 'FinanceApplication',
            'operatingSystem' => 'Web',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR', 'description' => __('simulator.seo.offer_description')],
            'provider' => [
                '@type' => 'AutoDealer',
                'name' => 'Izzycar',
                'url' => route('frontend.home'),
                'sameAs' => ['https://www.facebook.com/profile.php?id=61572831810539', 'https://www.instagram.com/izzycarpt/'],
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('site.breadcrumb_home'), 'item' => route('frontend.home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => __('simulator.breadcrumb'), 'item' => $pageUrl],
            ],
        ],
    ];

    $i18n = [
        'invalid' => __('simulator.form.js.invalid'),
        'min' => __('simulator.form.js.min', ['value' => ':value']),
        'max' => __('simulator.form.js.max', ['value' => ':value']),
        'ok' => __('simulator.form.js.ok', ['value' => ':value']),
        'calculating' => __('simulator.form.calculating'),
    ];
@endphp

@section('seo')
<x-iz.seo :title="__('simulator.seo.title')" :description="__('simulator.seo.description')" :canonical="$pageUrl"
          image="https://izzycar.pt/storage/settings/logo_redondo.png"
          :seo="(object) ['og_title' => __('simulator.seo.og_title'), 'og_description' => __('simulator.seo.og_description')]" />
@endsection

@push('head')
@foreach($jsonLd as $block)
<script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-service__hero iz-import-form__hero">
    <x-iz.breadcrumb :items="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('simulator.breadcrumb')]]" class="iz-service__crumbs" />
    <x-iz.heading as="h1" :eyebrow="__('simulator.form.eyebrow')" :title="__('simulator.form.title')" :subtitle="__('simulator.form.subtitle')" class="iz-service__head" />
    <ul class="iz-sim__pills" aria-label="{{ __('simulator.form.pills_label') }}">
        @foreach(__('simulator.form.pills') as $pill)
        <li><x-iz.icon name="check" size="18" />{{ $pill }}</li>
        @endforeach
    </ul>
</x-iz.section>

<x-iz.section width="narrow" class="iz-import-form iz-sim">
    @if(session('pending_email'))
    <div class="iz-import-form__success" role="status" tabindex="-1" autofocus>
        <x-iz.icon name="mail" size="28" class="iz-import-form__success-icon" />
        <div>
            <h2 class="iz-h3">{{ __('simulator.form.sent_title') }}</h2>
            <p>{!! __('simulator.form.sent_text', ['email' => '<strong>'.e(session('pending_email')).'</strong>']) !!}</p>
        </div>
    </div>
    @endif
    @error('limite')
    <p class="iz-import-form__alert" role="alert" tabindex="-1" autofocus>{{ $message }}</p>
    @enderror
    @if($formErrors)
    <p class="iz-import-form__alert" role="alert" tabindex="-1" @unless($errors->has('limite')) autofocus @endunless>{{ __('forms.status.check_fields') }}</p>
    @endif

    <form action="{{ route('frontend.cost-simulator.calculate') }}" method="post" id="scForm"
          aria-label="{{ __('simulator.form.label') }}" data-sim-form data-i18n="{{ json_encode($i18n, JSON_UNESCAPED_UNICODE) }}">
        @csrf
        @include('frontend.partials._honeypot')

        <p class="iz-import-form__note">{{ __('forms.required_note') }}</p>

        {{-- 1. Veículo --}}
        <fieldset class="iz-sim__group">
            <legend class="iz-h3">{{ __('simulator.form.vehicle.title') }}</legend>
            <p class="iz-sim__group-text">{{ __('simulator.form.vehicle.text') }}</p>
            <div class="iz-import-form__grid">
                <x-iz.field name="pais_matricula" :label="__($f.'pais_matricula')">
                    <x-iz.select :options="__($o.'pais_matricula')" value="uniao-europeia" required />
                </x-iz.field>
                <x-iz.field name="estado_viatura" :label="__($f.'estado_viatura')">
                    <x-iz.select :options="__($o.'estado_viatura')" value="usado" required />
                </x-iz.field>
                <x-iz.field name="brand" :label="__($f.'brand')">
                    <x-iz.select :placeholder="__($ph.'brand')" :options="$brands->pluck('name', 'name')->all()" required />
                </x-iz.field>
                <x-iz.field name="model" :label="__($f.'model')">
                    <x-iz.select :placeholder="__($ph.'model')" required>
                        @foreach($brands as $b)
                        @if($b->models->isNotEmpty())
                        <optgroup label="{{ $b->name }}">
                            @foreach($b->models as $m)
                            <option value="{{ $m->name }}" @selected($oldModel !== '' && $oldModel === $m->name && $oldBrand === $b->name)>{{ $m->name }}</option>
                            @endforeach
                        </optgroup>
                        @endif
                        @endforeach
                    </x-iz.select>
                </x-iz.field>
                <x-iz.field name="data_matricula" type="date" :label="__($f.'data_matricula')" required />
                <x-iz.field name="combustivel" :label="__($f.'combustivel')">
                    <x-iz.select :options="__($o.'combustivel')" value="gasolina" required />
                </x-iz.field>
                <div class="iz-sim__cond" data-sim-field="cilindrada">
                    <x-iz.field name="cilindrada" type="number" :label="__($f.'cilindrada')" :hint="__($h.'cilindrada')" :placeholder="__($ph.'cilindrada')" inputmode="numeric" min="0" />
                </div>
                <div class="iz-sim__cond" data-sim-field="tipo_medicao">
                    <x-iz.field name="tipo_medicao" :label="__($f.'tipo_medicao')" :hint="__($h.'tipo_medicao')">
                        <x-iz.select :options="__($o.'tipo_medicao')" value="WLTP" />
                    </x-iz.field>
                </div>
                <div class="iz-sim__cond" data-sim-field="co2">
                    <x-iz.field name="co2" type="number" :label="__($f.'co2')" :hint="__($h.'co2')" :placeholder="__($ph.'co2')" inputmode="numeric" min="0" />
                </div>
                <div class="iz-sim__cond" data-sim-field="emissao_particulas">
                    <x-iz.field name="emissao_particulas" :label="__($f.'emissao_particulas')" :hint="__($h.'emissao_particulas')">
                        <x-iz.select :options="__($o.'emissao_particulas')" value="+0.0001" />
                    </x-iz.field>
                </div>
                <div class="iz-sim__cond" data-sim-field="tipo_veiculo">
                    <x-iz.field name="tipo_veiculo" :label="__($f.'tipo_veiculo')">
                        <x-iz.select :options="__($o.'tipo_veiculo')" value="passageiros" />
                    </x-iz.field>
                </div>
                <div class="iz-sim__cond" data-sim-field="autonomia">
                    <x-iz.field name="autonomia" :label="__($f.'autonomia')" :hint="__($h.'autonomia')">
                        <x-iz.select :options="__($o.'autonomia')" value="igual_superior" />
                    </x-iz.field>
                </div>
                <x-iz.field name="valor_carro" :label="__($f.'valor_carro')" :hint="$valorHint" class="iz-sim__value">
                    <x-iz.input type="text" inputmode="decimal" autocomplete="off" :placeholder="__($ph.'valor_carro')" required />
                    <p class="iz-sim__live" data-sim-live aria-live="polite"></p>
                </x-iz.field>
            </div>
        </fieldset>

        {{-- 2. Dados pessoais --}}
        <fieldset class="iz-sim__group">
            <legend class="iz-h3">{{ __('simulator.form.personal.title') }}</legend>
            <p class="iz-sim__group-text">{{ __('simulator.form.personal.text') }}</p>
            <div class="iz-import-form__grid">
                <x-iz.field name="name" :label="__($f.'name')" :placeholder="__($ph.'name')" required autocomplete="name" maxlength="255" />
                <x-iz.field name="email" type="email" :label="__($f.'email')" :placeholder="__($ph.'email')" required autocomplete="email" maxlength="255" />
                <x-iz.field name="phone" type="tel" :label="__($f.'phone')" :placeholder="__($ph.'phone')" required autocomplete="tel" inputmode="tel" />
            </div>
        </fieldset>

        <div class="iz-import-form__consents">
            <x-iz.checkbox name="data_processing_consent" required>
                {{ __('simulator.form.consent_privacy') }}
                <a href="{{ route('frontend.privacy') }}" target="_blank" rel="noopener">{{ __('simulator.form.privacy_link') }}<span class="iz-visually-hidden"> {{ __('simulator.form.new_tab') }}</span></a>
            </x-iz.checkbox>
            <x-iz.checkbox name="newsletter_consent" :checked="$freshForm">{{ __('simulator.form.consent_newsletter') }}</x-iz.checkbox>
        </div>

        <p class="iz-import-form__privacy">{{ __('forms.privacy') }}</p>

        <div class="iz-sim__submit">
            <x-iz.button type="submit" icon="arrow-right" data-sim-submit><span data-sim-label>{{ __('simulator.form.submit') }}</span></x-iz.button>
        </div>
    </form>
</x-iz.section>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-simulator.js') }}?v={{ @filemtime(public_path('js/izzy-simulator.js')) }}" defer></script>
@endpush
