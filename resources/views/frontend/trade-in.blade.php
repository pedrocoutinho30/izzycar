@extends('layouts.iz')

{{-- Retomas ("Vendemos o seu carro", spec §7): página de serviço com o formulário de retoma em 4 etapas.
     Dados do TradeInController@getTradeInPage (inalterado): $data (contents com title, subtitle e content do CMS,
     página "vendemos-o-seu-carro", ou o texto de reserva do controller; seo) e $brands (com models).
     Esta view tinha sido apagada (commit 7584e0b); os campos, as opções e o envio AJAX para
     frontend.trade-in-submit seguem a última versão dela. O honeypot passa a ser incluído: a rota tem o
     middleware antispam, que sem _form_started descarta o pedido como robô. --}}
@php
    use App\Support\RichText;
    use Illuminate\Support\Str;

    $seo = $data->seo;
    $seoKeywords = trim(($seo->meta_keywords ?? '').', '.($seo->meta_secundary_keywords ?? ''), ', ');
    $cms = collect($data->contents);
    $pageTitle = $cms->get('title') ?: __('trade_in.breadcrumb');
    $pageSubtitle = $cms->get('subtitle');
    $pageDescription = $cms->get('content');
    $pageUrl = route('frontend.trade-in');

    $f = 'trade_in.form.fields.';
    $o = 'trade_in.form.options.';

    // Campos de cada passo, para marcar com data-has-error o passo que tem erros do servidor.
    $stepFields = [
        1 => ['brand', 'model', 'submodel', 'year', 'fuel', 'km', 'body_type'],
        2 => ['extras'],
        3 => ['sale_type'],
        4 => ['name', 'phone', 'email', 'message'],
    ];
    $errorFields = collect($errors->keys())->map(fn ($k) => Str::before($k, '.'));
    $stepError = fn (int $n) => $errorFields->intersect($stepFields[$n])->isNotEmpty();

    // Só marcas com modelos: o select de modelo é obrigatório e fica desativado quando a marca não tem nenhum.
    $brands = $brands->filter(fn ($b) => $b->models->isNotEmpty());

    $oldModel = (string) old('model');
    $oldExtras = (array) old('extras', []);
    $oldSaleType = (string) old('sale_type');
    $extrasError = $errors->first('extras') ?: $errors->first('extras.*');
    $saleTypeError = $errors->first('sale_type');

    $i18n = [
        'sending' => __('forms.status.sending'),
        'error' => __('forms.status.error'),
        'too_many' => __('forms.status.too_many'),
        'check' => __('forms.status.check_fields'),
    ];

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('site.breadcrumb_home'), 'item' => route('frontend.home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('trade_in.breadcrumb'), 'item' => $pageUrl],
        ],
    ];
@endphp

@section('seo')
<x-iz.seo :seo="$seo" :title="($seo->title ?? null) ?: $pageTitle" :description="($seo->meta_description ?? null) ?: $pageSubtitle" :canonical="($seo->canonical_url ?? null) ?: $pageUrl" />
@if($seoKeywords)
<meta name="keywords" content="{{ $seoKeywords }}">
@endif
@endsection

@push('head')
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
<x-iz.service-page
    class="iz-trade-in"
    :eyebrow="__('trade_in.eyebrow')"
    :title="$pageTitle"
    :subtitle="$pageSubtitle"
    :breadcrumb="[['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')], ['label' => __('trade_in.breadcrumb')]]"
    :for-whom-title="__('trade_in.for_whom.title')"
    :steps-eyebrow="__('trade_in.steps.eyebrow')"
    :steps-title="__('trade_in.steps.title')">

    <x-slot:actions>
        <x-iz.button href="#formulario" icon="arrow-right">{{ __('trade_in.cta_form') }}</x-iz.button>
    </x-slot:actions>

    @if(filled($pageDescription))
    <x-slot:intro>{!! RichText::display($pageDescription) !!}</x-slot:intro>
    @endif

    <x-slot:for_whom><x-iz.check-list :items="__('trade_in.for_whom.items')" /></x-slot:for_whom>

    <x-slot:steps>
        @foreach(__('trade_in.steps.items') as $step)
        <x-iz.step :n="$loop->iteration" :title="$step['title']" :text="$step['text']" class="iz-reveal" />
        @endforeach
    </x-slot:steps>

    {{-- Formulário de retoma --}}
    <x-iz.section width="narrow" id="formulario" class="iz-import-form">
        <x-iz.heading :eyebrow="__('trade_in.form.eyebrow')" :title="__('trade_in.form.title')" />

        <div id="trade-in-success" class="iz-import-form__success" role="status" tabindex="-1" hidden>
            <x-iz.icon name="check" size="28" class="iz-import-form__success-icon" />
            <div>
                <h3 class="iz-h3">{{ __('trade_in.form.success_title') }}</h3>
                <p>{{ __('trade_in.form.success_text') }}</p>
            </div>
        </div>
        @error('limite')
        <p class="iz-import-form__alert" role="alert" tabindex="-1" autofocus>{{ $message }}</p>
        @enderror
        <p class="iz-import-form__alert" role="alert" data-form-alert hidden></p>

        <form action="{{ route('frontend.trade-in-submit') }}" method="post" id="tradeInForm"
              aria-label="{{ __('trade_in.form.label') }}" data-iz-form data-success="trade-in-success" data-alert="[data-form-alert]"
              data-i18n="{{ json_encode($i18n, JSON_UNESCAPED_UNICODE) }}">
            @csrf
            @include('frontend.partials._honeypot')

            <p class="iz-import-form__note">{{ __('forms.required_note') }}</p>

            <x-iz.form-steps :steps="__('trade_in.form.steps')" :label="__('trade_in.form.label')">
                {{-- 1. Veículo --}}
                <fieldset class="iz-steps__panel" data-step="1" @if($stepError(1)) data-has-error @endif>
                    <legend>{{ __('trade_in.form.steps.1') }}</legend>
                    <div class="iz-import-form__grid">
                        <x-iz.field name="brand" :label="__($f.'brand')">
                            <x-iz.select :placeholder="__($f.'brand_placeholder')" :options="$brands->pluck('name', 'name')->all()" required />
                        </x-iz.field>
                        <x-iz.field name="model" :label="__($f.'model')">
                            <x-iz.select :placeholder="__($f.'model_placeholder')" required>
                                @foreach($brands as $b)
                                @if($b->models->isNotEmpty())
                                <optgroup label="{{ $b->name }}">
                                    @foreach($b->models as $m)
                                    <option value="{{ $m->name }}" @selected($oldModel !== '' && $oldModel === $m->name && old('brand') === $b->name)>{{ $m->name }}</option>
                                    @endforeach
                                </optgroup>
                                @endif
                                @endforeach
                            </x-iz.select>
                        </x-iz.field>
                    </div>
                    <x-iz.field name="submodel" :label="__($f.'submodel')" :placeholder="__($f.'submodel_placeholder')" optional maxlength="255" />
                    <div class="iz-import-form__grid iz-sell-form__spaced">
                        <x-iz.field name="year" type="number" :label="__($f.'year')" required min="1900" :max="date('Y') + 1" inputmode="numeric" />
                        <x-iz.field name="fuel" :label="__($f.'fuel')">
                            <x-iz.select :placeholder="__('forms.select')" :options="__($o.'fuel')" required />
                        </x-iz.field>
                        <x-iz.field name="km" type="number" :label="__($f.'km')" required min="0" inputmode="numeric" />
                        <x-iz.field name="body_type" :label="__($f.'body_type')">
                            <x-iz.select :placeholder="__('forms.select')" :options="__($o.'body_type')" required />
                        </x-iz.field>
                    </div>
                </fieldset>

                {{-- 2. Extras --}}
                <fieldset class="iz-steps__panel" data-step="2" @if($stepError(2)) data-has-error @endif>
                    <legend>{{ __('trade_in.form.steps.2') }}</legend>
                    <fieldset @class(['iz-field', 'iz-import-form__radios', 'is-invalid' => $extrasError])>
                        <legend class="iz-field__label">{{ __($f.'extras') }} <span class="iz-field__optional">({{ __('site.form.optional') }})</span></legend>
                        <p class="iz-field__hint" id="extras-hint">{{ __($f.'extras_hint') }}</p>
                        <div class="iz-sell-form__choices iz-sell-form__choices--2">
                            @foreach(__($o.'extras') as $extra)
                            <label class="iz-check" for="extra-{{ $loop->iteration }}">
                                <input type="checkbox" name="extras[]" id="extra-{{ $loop->iteration }}" value="{{ $extra }}" @checked(in_array($extra, $oldExtras, true))
                                       aria-describedby="extras-hint{{ $extrasError ? ' extras-error' : '' }}" @if($extrasError) aria-invalid="true" @endif>
                                <span class="iz-check__label">{{ $extra }}</span>
                            </label>
                            @endforeach
                        </div>
                        @if($extrasError)<p class="iz-field__error" id="extras-error">{{ $extrasError }}</p>@endif
                    </fieldset>
                </fieldset>

                {{-- 3. Tipo de venda --}}
                <fieldset class="iz-steps__panel" data-step="3" @if($stepError(3)) data-has-error @endif>
                    <legend>{{ __('trade_in.form.steps.3') }}</legend>
                    <fieldset @class(['iz-field', 'iz-import-form__radios', 'is-invalid' => $saleTypeError])>
                        <legend class="iz-field__label">{{ __($f.'sale_type') }}</legend>
                        <div class="iz-sell-form__choices">
                            @foreach(__($o.'sale_type') as $value => $opt)
                            <label class="iz-check" for="sale_type-{{ $value }}">
                                <input type="radio" name="sale_type" id="sale_type-{{ $value }}" value="{{ $value }}" @checked($oldSaleType === $value) required
                                       @if($saleTypeError) aria-invalid="true" aria-describedby="sale_type-error" @endif>
                                <span class="iz-check__label">{{ $opt['label'] }} <span class="iz-sell-form__hint">{{ $opt['hint'] }}</span></span>
                            </label>
                            @endforeach
                        </div>
                        @if($saleTypeError)<p class="iz-field__error" id="sale_type-error">{{ $saleTypeError }}</p>@endif
                    </fieldset>
                </fieldset>

                {{-- 4. Contacto --}}
                <fieldset class="iz-steps__panel" data-step="4" @if($stepError(4)) data-has-error @endif>
                    <legend>{{ __('trade_in.form.steps.4') }}</legend>
                    <div class="iz-import-form__grid">
                        <x-iz.field name="name" :label="__($f.'name')" :placeholder="__('consignment.form.fields.name_placeholder')" required autocomplete="name" maxlength="255" />
                        <x-iz.field name="phone" type="tel" :label="__($f.'phone')" :placeholder="__('consignment.form.fields.phone_placeholder')" required autocomplete="tel" inputmode="tel" maxlength="50" />
                    </div>
                    <x-iz.field name="email" type="email" :label="__($f.'email')" :placeholder="__('consignment.form.fields.email_placeholder')" required autocomplete="email" maxlength="255" />
                    <x-iz.field name="message" :label="__($f.'message')" optional>
                        <x-iz.input type="textarea" rows="3" :placeholder="__($f.'message_placeholder')" />
                    </x-iz.field>
                    <p class="iz-import-form__privacy"><x-iz.icon name="shield" size="20" />{{ __('forms.privacy') }}</p>
                </fieldset>

                <x-slot:submit>
                    <x-iz.button type="submit" icon="arrow-right" data-iz-submit><span data-label>{{ __('trade_in.form.submit') }}</span></x-iz.button>
                </x-slot:submit>
            </x-iz.form-steps>
        </form>
    </x-iz.section>
</x-iz.service-page>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-import-form.js') }}?v={{ @filemtime(public_path('js/izzy-import-form.js')) }}" defer></script>
@endpush
