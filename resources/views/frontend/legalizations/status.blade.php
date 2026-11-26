@extends('layouts.iz')

{{-- Página pública (por token) de acompanhamento da legalização. Dados do LegalizationStatusController
     (inalterado): $legalization, $passos, $documentos. O idioma é o do cliente (App::setLocale no controller),
     por isso o texto continua em lang/*/legalization.php. Mantém noindex. --}}
@section('title', App\Support\SeoTitle::compose(__('legalization.page_title') . ' — ' . $legalization->marca . ' ' . $legalization->modelo))
@section('robots', 'noindex, nofollow')

@php
    $progress   = (int) $legalization->progressPercent();
    $stepsTotal = count($passos);
    $stepsDone  = count($legalization->steps_completed ?? []);
    $docsTotal    = count($documentos);
    $docsUploaded = collect($documentos)->keys()->filter(fn ($slug) => $legalization->hasDocument($slug))->count();
@endphp

@section('content')
<div class="iz-status">
    <x-iz.section tone="soft" class="iz-status__hero">
        <header class="iz-status__head">
            <p class="iz-eyebrow">{{ __('legalization.badge') }}</p>
            <h1 class="iz-h1 iz-status__title">{{ $legalization->marca }} {{ $legalization->modelo }}</h1>
            <p class="iz-lead iz-status__sub">
                @if($legalization->matricula){{ __('legalization.matricula_label') }} <strong>{{ $legalization->matricula }}</strong> · @endif{{ $legalization->combustivel }}
            </p>
            <div class="iz-status__progress">
                <p class="iz-status__progress-label" id="iz-status-progress-label">{{ __('legalization.progress_done', ['done' => $stepsDone, 'total' => $stepsTotal]) }}</p>
                <div class="iz-progress" role="progressbar" aria-labelledby="iz-status-progress-label" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                    <span class="iz-progress__fill" style="width: {{ $progress }}%"></span>
                </div>
                <p class="iz-status__pct">{{ $progress }}%</p>
            </div>
        </header>
    </x-iz.section>

    <x-iz.section width="narrow">
        <section class="iz-status__block iz-reveal" aria-labelledby="iz-status-steps">
            <h2 class="iz-h3" id="iz-status-steps">{{ __('legalization.steps_title') }}</h2>
            <p class="iz-status__note">{{ __('legalization.steps_sub') }}</p>
            <ol class="iz-status__steps">
                @foreach($passos as $num => $passo)
                @php
                    $done = $legalization->isStepCompleted($num);
                    $isCurrent = ! $done && ($num === 1 || $legalization->isStepCompleted($num - 1));
                @endphp
                <li class="iz-status__step @if($done) is-done @endif @if($isCurrent) is-current @endif" @if($isCurrent) aria-current="step" @endif>
                    <span class="iz-status__marker" aria-hidden="true">@if($done)<x-iz.icon name="check" size="16" />@else{{ $num }}@endif</span>
                    <span class="iz-status__step-title">{{ $passo['titulo'] }}</span>
                    @if($isCurrent)<span class="iz-status__badge">{{ __('legalization.current_badge') }}</span>@endif
                </li>
                @endforeach
            </ol>
        </section>

        <section class="iz-status__block iz-reveal" aria-labelledby="iz-status-docs">
            <h2 class="iz-h3" id="iz-status-docs">{{ __('legalization.docs_title') }}</h2>
            <p class="iz-status__note">{{ __('legalization.docs_sub', ['uploaded' => $docsUploaded, 'total' => $docsTotal]) }}</p>
            <ul class="iz-status__docs">
                @foreach($documentos as $slug => $label)
                @php $received = $legalization->hasDocument($slug); @endphp
                <li class="iz-status__doc @if($received) is-ok @endif">
                    <span class="iz-status__doc-mark" aria-hidden="true">@if($received)<x-iz.icon name="check" size="16" />@endif</span>
                    <span>{{ $label }}</span>
                </li>
                @endforeach
            </ul>
        </section>

        @if($legalization->invoice_path)
        <section class="iz-status__block iz-status__invoice iz-reveal" aria-labelledby="iz-status-invoice">
            <div>
                <h2 class="iz-h3" id="iz-status-invoice">{{ __('legalization.invoice_title') }}</h2>
                <p class="iz-status__note">{{ __('legalization.invoice_sub') }}</p>
            </div>
            <x-iz.button :href="route('frontend.legalization.status.invoice', $legalization->token)" icon="arrow-right">{{ __('legalization.invoice_download') }}</x-iz.button>
        </section>
        @endif

        <p class="iz-status__footer">{{ __('legalization.footer_question') }} <a class="iz-link" href="{{ route('frontend.form-import') }}">{{ __('legalization.footer_contact') }}</a>.</p>
    </x-iz.section>
</div>
@endsection
