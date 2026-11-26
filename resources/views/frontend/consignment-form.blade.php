@extends('layouts.iz')

{{-- Formulário de avaliação para consignação em 4 etapas (spec §7), sobre <x-iz.form-steps>.
     ConsignmentController@evaluationForm / submitEvaluation (inalterados). Nomes dos campos, honeypot e fotos
     (photos[]) iguais ao formulário anterior. Sem JS: POST normal com todos os passos visíveis (os erros voltam
     por sessão e o izzy.js abre o passo com data-has-error). Com JS: envio AJAX como antes (o controller
     responde em JSON), ver public/js/izzy-import-form.js. --}}
@php
    use Illuminate\Support\Str;

    $f = 'consignment.form.fields.';
    $o = 'consignment.form.options.';
    $years = range((int) date('Y'), 1990);

    // Campos de cada passo, para marcar com data-has-error o passo que tem erros do servidor.
    $stepFields = [
        1 => ['brand', 'model', 'version', 'year', 'kilometers', 'plate', 'fuel', 'gearbox', 'power', 'displacement', 'color'],
        2 => ['condition', 'description', 'has_service_book', 'has_2nd_key', 'has_iuc', 'has_inspection'],
        3 => ['photos'],
        4 => ['name', 'phone', 'email', 'location', 'price_expectation', 'privacy_consent', 'newsletter_consent'],
    ];
    $errorFields = collect($errors->keys())->map(fn ($k) => Str::before($k, '.'));
    $stepError = fn (int $n) => $errorFields->intersect($stepFields[$n])->isNotEmpty();

    $conditionError = $errors->first('condition');
    $oldCondition = (string) old('condition');
    $photosError = $errors->first('photos') ?: $errors->first('photos.*');

    $i18n = [
        'sending' => __('forms.status.sending'),
        'error' => __('forms.status.error'),
        'too_many' => __('forms.status.too_many'),
        'check' => __('forms.status.check_fields'),
        'photos_one' => __('import.form.fields.retoma_photos_count_one'),
        'photos_many' => __('import.form.fields.retoma_photos_count_many'),
        'photos_remove' => __('import.form.fields.retoma_photos_remove'),
        'photos_big' => __('import.form.fields.retoma_photos_too_big'),
        'photos_max' => __('import.form.fields.retoma_photos_too_many'),
    ];

    // Trilho visível e o mesmo trilho em JSON-LD (BreadcrumbList).
    $crumbs = [
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('consignment.page.breadcrumb'), 'url' => route('frontend.consignment')],
        ['label' => __('consignment.form.breadcrumb')],
    ];
@endphp

@section('seo')
<x-iz.seo :title="__('consignment.form.seo_title')" :canonical="route('consignment.evaluation')" />
@endsection

@push('head')
<x-iz.jsonld :data="App\Support\StructuredData::breadcrumb($crumbs, route('consignment.evaluation'))" />
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-service__hero iz-import-form__hero">
    <x-iz.breadcrumb :items="$crumbs" class="iz-service__crumbs" />
    <x-iz.heading as="h1" :eyebrow="__('consignment.form.eyebrow')" :title="__('consignment.form.title')" :subtitle="__('consignment.form.subtitle')" class="iz-service__head" />
</x-iz.section>

<x-iz.section width="narrow" class="iz-import-form">
    <div id="consignment-success" class="iz-import-form__success" role="status" tabindex="-1" hidden>
        <x-iz.icon name="check" size="28" class="iz-import-form__success-icon" />
        <div>
            <h2 class="iz-h3">{{ __('consignment.form.success_title') }}</h2>
            <p>{{ __('consignment.form.success_text') }}</p>
        </div>
    </div>
    @error('limite')
    <p class="iz-import-form__alert" role="alert" tabindex="-1" autofocus>{{ $message }}</p>
    @enderror
    <p class="iz-import-form__alert" role="alert" data-form-alert hidden></p>

    <form action="{{ route('consignment.evaluation.submit') }}" method="post" enctype="multipart/form-data" id="efForm"
          aria-label="{{ __('consignment.form.label') }}" data-iz-form data-success="consignment-success" data-alert="[data-form-alert]"
          data-i18n="{{ json_encode($i18n, JSON_UNESCAPED_UNICODE) }}">
        @csrf
        @include('frontend.partials._honeypot')

        <p class="iz-import-form__note">{{ __('forms.required_note') }}</p>

        <x-iz.form-steps :steps="__('consignment.form.steps')" :label="__('consignment.form.label')">
            {{-- 1. Veículo --}}
            <fieldset class="iz-steps__panel" data-step="1" @if($stepError(1)) data-has-error @endif>
                <legend>{{ __('consignment.form.steps.1') }}</legend>
                <div class="iz-import-form__grid">
                    <x-iz.field name="brand" :label="__($f.'brand')" :placeholder="__($f.'brand_placeholder')" required maxlength="100" />
                    <x-iz.field name="model" :label="__($f.'model')" :placeholder="__($f.'model_placeholder')" required maxlength="100" />
                    <x-iz.field name="version" :label="__($f.'version')" :placeholder="__($f.'version_placeholder')" optional maxlength="200" />
                    <x-iz.field name="year" :label="__($f.'year')">
                        <x-iz.select :placeholder="__($f.'year_placeholder')" :options="array_combine($years, $years)" required />
                    </x-iz.field>
                    <x-iz.field name="kilometers" type="number" :label="__($f.'kilometers')" :placeholder="__($f.'kilometers_placeholder')" required min="0" inputmode="numeric" />
                    <x-iz.field name="plate" :label="__($f.'plate')" :placeholder="__($f.'plate_placeholder')" required maxlength="20" autocapitalize="characters" class="iz-sell-form__plate" data-uppercase />
                    <x-iz.field name="fuel" :label="__($f.'fuel')">
                        <x-iz.select :placeholder="__('forms.select')" :options="__($o.'fuel')" required />
                    </x-iz.field>
                    <x-iz.field name="gearbox" :label="__($f.'gearbox')">
                        <x-iz.select :placeholder="__('forms.select')" :options="__($o.'gearbox')" required />
                    </x-iz.field>
                    <x-iz.field name="power" type="number" :label="__($f.'power')" :placeholder="__($f.'power_placeholder')" optional min="0" inputmode="numeric" />
                    <x-iz.field name="displacement" type="number" :label="__($f.'displacement')" :placeholder="__($f.'displacement_placeholder')" optional min="0" inputmode="numeric" />
                    <x-iz.field name="color" :label="__($f.'color')" :placeholder="__($f.'color_placeholder')" optional maxlength="60" />
                </div>
            </fieldset>

            {{-- 2. Estado --}}
            <fieldset class="iz-steps__panel" data-step="2" @if($stepError(2)) data-has-error @endif>
                <legend>{{ __('consignment.form.steps.2') }}</legend>
                <fieldset @class(['iz-field', 'iz-import-form__radios', 'is-invalid' => $conditionError])>
                    <legend class="iz-field__label">{{ __($f.'condition') }}</legend>
                    <div class="iz-sell-form__choices">
                        @foreach(__($o.'condition') as $value => $opt)
                        <label class="iz-check" for="condition-{{ $loop->iteration }}">
                            <input type="radio" name="condition" id="condition-{{ $loop->iteration }}" value="{{ $value }}" @checked($oldCondition === $value) required
                                   @if($conditionError) aria-invalid="true" aria-describedby="condition-error" @endif>
                            <span class="iz-check__label">{{ $opt['label'] }} <span class="iz-sell-form__hint">{{ $opt['hint'] }}</span></span>
                        </label>
                        @endforeach
                    </div>
                    @if($conditionError)<p class="iz-field__error" id="condition-error">{{ $conditionError }}</p>@endif
                </fieldset>

                <x-iz.field name="description" :label="__($f.'description')" :hint="__($f.'description_hint')" optional>
                    <x-iz.input type="textarea" rows="5" :placeholder="__($f.'description_placeholder')" maxlength="2000" />
                </x-iz.field>

                <fieldset class="iz-import-form__group">
                    <legend class="iz-import-form__legend">{{ __($f.'extras_legend') }}</legend>
                    @foreach(['has_service_book', 'has_2nd_key', 'has_iuc', 'has_inspection'] as $flag)
                    <x-iz.checkbox :name="$flag">{{ __($f.$flag) }}</x-iz.checkbox>
                    @endforeach
                </fieldset>
            </fieldset>

            {{-- 3. Fotografias --}}
            <fieldset class="iz-steps__panel" data-step="3" @if($stepError(3)) data-has-error @endif>
                <legend>{{ __('consignment.form.steps.3') }}</legend>
                <p class="iz-import-form__note">{{ __($f.'photos_intro') }}</p>
                <x-iz.field name="photos[]" type="file" :label="__($f.'photos')" :hint="__($f.'photos_hint')" :error="$photosError" optional accept="image/*" multiple class="iz-import-photos" data-photos />
                <p class="iz-field__hint iz-import-photos__count" data-photo-count aria-live="polite"></p>
                <p class="iz-field__error" data-photo-error hidden></p>
                <ul class="iz-import-photos__list" data-photo-list hidden></ul>
            </fieldset>

            {{-- 4. Contacto --}}
            <fieldset class="iz-steps__panel" data-step="4" @if($stepError(4)) data-has-error @endif>
                <legend>{{ __('consignment.form.steps.4') }}</legend>
                <div class="iz-import-form__grid">
                    <x-iz.field name="name" :label="__($f.'name')" :placeholder="__($f.'name_placeholder')" required autocomplete="name" maxlength="255" />
                    <x-iz.field name="phone" type="tel" :label="__($f.'phone')" :placeholder="__($f.'phone_placeholder')" required autocomplete="tel" inputmode="tel" maxlength="20" />
                    <x-iz.field name="email" type="email" :label="__($f.'email')" :placeholder="__($f.'email_placeholder')" required autocomplete="email" maxlength="255" />
                    <x-iz.field name="location" :label="__($f.'location')" :placeholder="__($f.'location_placeholder')" optional maxlength="100" autocomplete="address-level2" />
                </div>
                <x-iz.field name="price_expectation" type="number" :label="__($f.'price_expectation')" :placeholder="__($f.'price_expectation_placeholder')" optional min="0" inputmode="numeric" />
                <div class="iz-import-form__consents">
                    <x-iz.checkbox name="privacy_consent" required>{{ __($f.'privacy_consent') }}</x-iz.checkbox>
                    <x-iz.checkbox name="newsletter_consent">{{ __($f.'newsletter_consent') }}</x-iz.checkbox>
                </div>
                <p class="iz-import-form__privacy"><x-iz.icon name="shield" size="20" />{{ __('forms.privacy') }}</p>
            </fieldset>

            <x-slot:submit>
                <x-iz.button type="submit" icon="arrow-right" data-iz-submit><span data-label>{{ __('consignment.form.submit') }}</span></x-iz.button>
            </x-slot:submit>
        </x-iz.form-steps>
    </form>
</x-iz.section>
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-import-form.js') }}?v={{ @filemtime(public_path('js/izzy-import-form.js')) }}" defer></script>
@endpush
