@extends(($embed ?? null) ? 'layouts.embed' : 'layouts.iz')

{{-- Formulário de pedido de importação em 4 etapas (spec §7). Dados do ContactController@importForm: $brands (com models).
     Nomes dos campos, honeypot, angariador e envio para frontend.import-submit iguais ao formulário anterior.
     Sem JS: um POST normal com todos os passos e blocos condicionais visíveis (os erros voltam por sessão e o
     izzy.js abre o passo com data-has-error). Com JS: envio AJAX como antes (o controller responde em JSON),
     ver public/js/izzy-import-form.js. --}}
@php
    use Illuminate\Support\Str;

    $f = 'import.form.fields.';
    $o = 'import.form.options.';
    $fuels = __('forms.fuel');
    $years = range((int) date('Y'), 2000);
    $retomaYears = range((int) date('Y'), 1980);
    $yearOptions = fn ($list) => array_combine($list, $list);

    // Campos de cada passo, para marcar com data-has-error o passo que tem erros do servidor.
    $stepFields = [
        1 => ['name', 'phone', 'email', 'buyer_type'],
        2 => ['ad_option', 'ad_links', 'brand', 'model', 'submodel', 'fuel', 'year_min', 'km_max', 'color', 'budget', 'gearbox', 'extras',
              'retoma_option', 'retoma_brand', 'retoma_model', 'retoma_year', 'retoma_km', 'retoma_fuel', 'retoma_info', 'retoma_photos'],
        3 => ['payment_type', 'estimated_purchase_date'],
        4 => ['source', 'message', 'data_processing_consent', 'newsletter_consent', 'angariador'],
    ];
    $errorFields = collect($errors->keys())->map(fn ($k) => Str::before($k, '.'));
    $stepError = fn (int $n) => $errorFields->intersect($stepFields[$n])->isNotEmpty();

    // Consentimentos: marcados por omissão (como antes); depois de um envio falhado, o que foi submetido.
    $hasOld = request()->hasSession() && session()->hasOldInput();
    $consentDefault = $hasOld ? (bool) old('data_processing_consent') : true;
    $newsletterDefault = $hasOld ? (bool) old('newsletter_consent') : true;

    $oldModel = (string) old('model');
    $gearboxError = $errors->first('gearbox');
    $photosError = $errors->first('retoma_photos') ?: $errors->first('retoma_photos.*');

    $formUrl = route('frontend.form-import');
    // Trilho visível e o mesmo trilho em JSON-LD, para não divergirem.
    $crumbs = [
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('import.page.breadcrumb'), 'url' => route('frontend.import')],
        ['label' => __('import.form.title')],
    ];
    // Dados estruturados (App\Support\StructuredData): ContactPage com o trilho, como no formulário anterior.
    $jsonLd = App\Support\StructuredData::node('ContactPage', [
        'name' => __('import.schema.form.name'),
        'description' => __('import.schema.form.description'),
        'url' => $formUrl,
        'provider' => App\Support\StructuredData::provider(),
        'breadcrumb' => App\Support\StructuredData::breadcrumb($crumbs, $formUrl, nested: true),
    ]);
    $i18n = [
        'sending' => __('forms.status.sending'),
        'error' => __('forms.status.error'),
        'too_many' => __('forms.status.too_many'),
        'check' => __('forms.status.check_fields'),
        'photos_one' => __($f.'retoma_photos_count_one'),
        'photos_many' => __($f.'retoma_photos_count_many'),
        'photos_remove' => __($f.'retoma_photos_remove'),
        'photos_big' => __($f.'retoma_photos_too_big'),
        'photos_max' => __($f.'retoma_photos_too_many'),
    ];
@endphp

@if(! ($embed ?? null))
@section('seo')
<x-iz.seo :title="__('import.form.seo_title')" :description="__('import.form.seo_description')" :canonical="route('frontend.form-import')" />
@endsection

@push('head')
<x-iz.jsonld :data="$jsonLd" />
@endpush
@endif

@section('content')
@unless($embed ?? null)
<x-iz.section tone="soft" class="iz-service__hero iz-import-form__hero">
    <x-iz.breadcrumb :items="$crumbs" class="iz-service__crumbs" />
    <x-iz.heading as="h1" :eyebrow="__('import.form.eyebrow')" :title="__('import.form.title')" :subtitle="__('import.form.subtitle')" class="iz-service__head" />
</x-iz.section>
@endunless

<x-iz.section width="narrow" class="iz-import-form">
    <div id="import-success" class="iz-import-form__success" role="status" tabindex="-1" hidden>
        <x-iz.icon name="check" size="28" class="iz-import-form__success-icon" />
        <div>
            <h2 class="iz-h3">{{ __('import.form.success_title') }}</h2>
            <p>{{ __('import.form.success_text') }}</p>
        </div>
    </div>
    @error('limite')
    <p class="iz-import-form__alert" role="alert" tabindex="-1" autofocus>{{ $message }}</p>
    @enderror
    <p class="iz-import-form__alert" role="alert" data-import-alert hidden></p>

    <form action="{{ ($embed ?? null) ? route('frontend.embed.import-submit') : route('frontend.import-submit') }}" method="post" enctype="multipart/form-data" id="importForm"
          aria-label="{{ __('import.form.label') }}" data-import-form data-i18n="{{ json_encode($i18n, JSON_UNESCAPED_UNICODE) }}">
        @csrf
        @include('frontend.partials._honeypot')
        <input type="hidden" name="angariador" id="angariadorInput" value="{{ old('angariador', $embed['partner'] ?? '') }}">
        @if(! empty($deal) || old('import_deal'))
        <input type="hidden" name="import_deal" value="{{ $deal->slug ?? old('import_deal') }}">
        <input type="hidden" name="origin_channel" value="{{ $dealChannel ?? old('origin_channel') }}">
        @endif

        <p class="iz-import-form__note">{{ __('forms.required_note') }}</p>

        <x-iz.form-steps :steps="__('import.form.steps')" :label="__('import.form.label')">
            {{-- 1. Identificação --}}
            <fieldset class="iz-steps__panel" data-step="1" @if($stepError(1)) data-has-error @endif>
                <legend>{{ __('import.form.steps.1') }}</legend>
                <x-iz.field name="name" :label="__($f.'name')" :placeholder="__($f.'name_placeholder')" required autocomplete="name" maxlength="255" />
                <x-iz.field name="phone" type="tel" :label="__($f.'phone')" :placeholder="__($f.'phone_placeholder')" required autocomplete="tel" inputmode="tel" />
                <x-iz.field name="email" type="email" :label="__($f.'email')" :placeholder="__($f.'email_placeholder')" required autocomplete="email" />
                <x-iz.field name="buyer_type" :label="__($f.'buyer_type')">
                    <x-iz.select :placeholder="__('forms.select')" :options="__($o.'buyer_type')" required />
                </x-iz.field>
            </fieldset>

            {{-- 2. O que procura --}}
            <fieldset class="iz-steps__panel" data-step="2" @if($stepError(2)) data-has-error @endif>
                <legend>{{ __('import.form.steps.2') }}</legend>
                <x-iz.field name="ad_option" :label="__($f.'ad_option')" :hint="__($f.'ad_option_hint')">
                    <x-iz.select :placeholder="__('forms.select')" :options="__($o.'ad_option')" required />
                </x-iz.field>

                <div class="iz-import-form__cond" id="ad_links_box" data-show-when="ad_option:sim">
                    <x-iz.field name="ad_links" :label="__($f.'ad_links')">
                        <x-iz.input type="textarea" rows="3" :placeholder="__($f.'ad_links_placeholder')" data-cond-required />
                    </x-iz.field>
                </div>

                <fieldset class="iz-import-form__cond iz-import-form__group" id="preferences_box" data-show-when="ad_option:nao_sei">
                    <legend class="iz-import-form__legend">{{ __($f.'vehicle_legend') }}</legend>
                    <div class="iz-import-form__grid">
                        <x-iz.field name="brand" :label="__($f.'brand')">
                            <x-iz.select :placeholder="__($f.'brand_placeholder')" :options="$brands->pluck('name', 'name')->all()" data-cond-required />
                        </x-iz.field>
                        <x-iz.field name="model" :label="__($f.'model')">
                            <x-iz.select :placeholder="__($f.'model_placeholder')" data-cond-required>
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
                        <x-iz.field name="submodel" :label="__($f.'submodel')" :placeholder="__($f.'submodel_placeholder')" maxlength="100" data-cond-required />
                        <x-iz.field name="fuel" :label="__($f.'fuel')">
                            <x-iz.select :placeholder="__('forms.select')" :options="$fuels" data-cond-required />
                        </x-iz.field>
                        <x-iz.field name="year_min" :label="__($f.'year_min')">
                            <x-iz.select :placeholder="__($f.'year_placeholder')" :options="$yearOptions($years)" data-cond-required />
                        </x-iz.field>
                        <x-iz.field name="km_max" :label="__($f.'km_max')">
                            <x-iz.select :placeholder="__('forms.select')" :options="__($o.'km_max')" data-cond-required />
                        </x-iz.field>
                        <x-iz.field name="color" :label="__($f.'color')" :placeholder="__($f.'color_placeholder')" optional maxlength="100" />
                        <x-iz.field name="budget" type="number" :label="__($f.'budget')" :placeholder="__($f.'budget_placeholder')" min="1000" step="500" inputmode="numeric" data-cond-required />
                    </div>

                    <fieldset @class(['iz-field', 'iz-import-form__radios', 'is-invalid' => $gearboxError])>
                        <legend class="iz-field__label">{{ __($f.'gearbox') }}</legend>
                        <div class="iz-import-form__radio-row">
                            @foreach(__($o.'gearbox') as $value => $label)
                            <label class="iz-check" for="gearbox-{{ $value }}">
                                <input type="radio" name="gearbox" id="gearbox-{{ $value }}" value="{{ $value }}" @checked(old('gearbox') === $value) data-cond-required
                                       @if($gearboxError) aria-invalid="true" aria-describedby="gearbox-error" @endif>
                                <span class="iz-check__label">{{ $label }}</span>
                            </label>
                            @endforeach
                        </div>
                        @if($gearboxError)<p class="iz-field__error" id="gearbox-error">{{ $gearboxError }}</p>@endif
                    </fieldset>

                    <x-iz.field name="extras" :label="__($f.'extras')" optional>
                        <x-iz.input type="textarea" rows="2" :placeholder="__($f.'extras_placeholder')" maxlength="2000" />
                    </x-iz.field>
                </fieldset>

                <div class="iz-import-form__split">
                    <x-iz.field name="retoma_option" :label="__($f.'retoma_option')" optional>
                        <x-iz.select :placeholder="__('forms.select')" :options="__($o.'retoma_option')" />
                    </x-iz.field>
                </div>

                <fieldset class="iz-import-form__cond iz-import-form__group" id="retoma_box" data-show-when="retoma_option:sim">
                    <legend class="iz-import-form__legend">{{ __($f.'retoma_legend') }}</legend>
                    <p class="iz-import-form__notice">{{ __($f.'retoma_notice') }}</p>
                    <div class="iz-import-form__grid">
                        <x-iz.field name="retoma_brand" :label="__($f.'retoma_brand')" :placeholder="__($f.'retoma_brand_placeholder')" maxlength="100" data-cond-required />
                        <x-iz.field name="retoma_model" :label="__($f.'retoma_model')" :placeholder="__($f.'retoma_model_placeholder')" maxlength="100" data-cond-required />
                        <x-iz.field name="retoma_year" :label="__($f.'retoma_year')">
                            <x-iz.select :placeholder="__($f.'year_placeholder')" :options="$yearOptions($retomaYears)" data-cond-required />
                        </x-iz.field>
                        <x-iz.field name="retoma_km" type="number" :label="__($f.'retoma_km')" :placeholder="__($f.'retoma_km_placeholder')" min="0" inputmode="numeric" data-cond-required />
                        <x-iz.field name="retoma_fuel" :label="__($f.'retoma_fuel')">
                            <x-iz.select :placeholder="__('forms.select')" :options="$fuels" data-cond-required />
                        </x-iz.field>
                    </div>
                    <x-iz.field name="retoma_info" :label="__($f.'retoma_info')" optional>
                        <x-iz.input type="textarea" rows="3" :placeholder="__($f.'retoma_info_placeholder')" maxlength="2000" />
                    </x-iz.field>
                    <x-iz.field name="retoma_photos[]" type="file" :label="__($f.'retoma_photos')" :hint="__($f.'retoma_photos_hint')" :error="$photosError" optional accept="image/*" multiple class="iz-import-photos" />
                    <p class="iz-field__hint iz-import-photos__count" data-photo-count aria-live="polite"></p>
                    <p class="iz-field__error" data-photo-error hidden></p>
                    <ul class="iz-import-photos__list" data-photo-list hidden></ul>
                </fieldset>
            </fieldset>

            {{-- 3. Pagamento e prazo --}}
            <fieldset class="iz-steps__panel" data-step="3" @if($stepError(3)) data-has-error @endif>
                <legend>{{ __('import.form.steps.3') }}</legend>
                <x-iz.field name="payment_type" :label="__($f.'payment_type')">
                    <x-iz.select :placeholder="__('forms.select')" :options="__($o.'payment_type')" required />
                </x-iz.field>
                <x-iz.field name="estimated_purchase_date" :label="__($f.'estimated_purchase_date')">
                    <x-iz.select :placeholder="__('forms.select')" :options="__($o.'estimated_purchase_date')" required />
                </x-iz.field>
            </fieldset>

            {{-- 4. Confirmação --}}
            <fieldset class="iz-steps__panel" data-step="4" @if($stepError(4)) data-has-error @endif>
                <legend>{{ __('import.form.steps.4') }}</legend>
                <x-iz.field name="source" :label="__($f.'source')" optional>
                    <x-iz.select :placeholder="__('forms.select')" :options="__($o.'source')" />
                </x-iz.field>
                <x-iz.field name="message" :label="__($f.'message')" optional>
                    <x-iz.input type="textarea" rows="3" :placeholder="__($f.'message_placeholder')" maxlength="2000" />
                </x-iz.field>
                <div class="iz-import-form__consents">
                    <x-iz.checkbox name="data_processing_consent" :checked="$consentDefault" required>{{ __($f.'data_processing_consent') }}</x-iz.checkbox>
                    <x-iz.checkbox name="newsletter_consent" :checked="$newsletterDefault">{{ __($f.'newsletter_consent') }}</x-iz.checkbox>
                </div>
                <p class="iz-import-form__privacy"><x-iz.icon name="shield" size="20" />{{ __('forms.privacy') }}</p>
            </fieldset>

            <x-slot:submit>
                <x-iz.button type="submit" icon="arrow-right" data-import-submit><span data-label>{{ __('import.form.submit') }}</span></x-iz.button>
            </x-slot:submit>
        </x-iz.form-steps>
    </form>
</x-iz.section>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-import-form.js') }}?v={{ @filemtime(public_path('js/izzy-import-form.js')) }}" defer></script>
@endpush
