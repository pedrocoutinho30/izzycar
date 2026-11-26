@extends('layouts.iz')

{{-- Linha do tempo pública da cotação convertida (ConvertedProposalController@detailTimeline, por tracking_code;
     inalterado). Mesmos dados e textos da página antiga (em lang/pt/pages.php, timeline.*); noindex, nofollow mantido. Contactos do estado
     "cancelado" vêm das definições (a página antiga tinha um telefone e um email de exemplo). --}}
@section('title', __('pages.timeline.title'))
@section('robots', 'noindex, nofollow')

@php
    $s = App\Models\Setting::cached();
    $tlPhone = $s->where('label', 'phone')->first()?->value ?? '';
    $tlEmail = $s->where('label', 'email')->first()?->value ?? '';
    $tlTel = preg_replace('/[^\d+]/', '', (string) $tlPhone);

    // Extrair apenas os status já concluídos
    $completedStatuses = collect($status_history)->pluck('new_status')->toArray();

    $lastCompletedIndex = null;
    foreach ($allStatus as $i => $status) {
        if (in_array($status['status'], $completedStatuses)) {
            $lastCompletedIndex = $i;
        }
    }
    $totalSteps = count($allStatus);
    $progressPercent = $lastCompletedIndex !== null
        ? (($lastCompletedIndex + 1) / $totalSteps) * 100
        : 0;

    // Garantir que o progresso não ultrapassa 100%
    $progressPercent = min($progressPercent, 100);

    $isCancelled = $convertedProposal->isCancelled() || array_intersect(\App\Models\ConvertedProposal::CANCELLED_STATUSES, $completedStatuses);
@endphp

@section('content')
<div class="iz-page-timeline">
    {{-- Mesmo cabeçalho, cartões e espaçamentos da cotação pública (classes iz-quote- em izzy.css). --}}
    <x-iz.section tone="soft" class="iz-quote-hero">
        <x-iz.heading as="h1" class="iz-quote-hero__head" :eyebrow="__('pages.timeline.eyebrow')" :title="__('pages.timeline.heading')" :subtitle="__('pages.timeline.subtitle')" />
    </x-iz.section>

    <x-iz.section>
        <div class="iz-page-timeline__grid">
            <section class="iz-page-timeline__vehicle" aria-labelledby="iz-tl-vehicle">
                <p class="iz-eyebrow">{{ __('pages.timeline.vehicle') }}</p>
                <h2 class="iz-h2" id="iz-tl-vehicle">{{ $convertedProposal->brand }} {{ $convertedProposal->modelCar }}</h2>
                @if($convertedProposal->version)<p class="iz-page-timeline__version">{{ $convertedProposal->version }}</p>@endif

                @if($convertedProposal->proposal?->images)
                <figure class="iz-quote-photo iz-page-timeline__media">
                    <img src="{{ asset('storage/' . $convertedProposal->proposal?->images) }}"
                        onerror="this.src='{{ asset('img/logo-simples.png') }}';"
                        alt="{{ $convertedProposal->brand }} {{ $convertedProposal->modelCar }}"
                        width="640" height="400" loading="lazy" decoding="async">
                </figure>
                <x-iz.link-arrow :href="route('proposals.detail', ['proposal_code' => $convertedProposal->proposal?->proposal_code ?? ''])" target="_blank" class="iz-quote-photo__link">{{ __('pages.timeline.view_quote') }}</x-iz.link-arrow>
                @endif

                <dl class="iz-page-timeline__facts">
                    <div>
                        <dt>{{ __('pages.timeline.year_km') }}</dt>
                        <dd>{{ $convertedProposal->year }} | {{ number_format($convertedProposal->km, 0, ',', '.') }} km</dd>
                    </div>
                    <div>
                        <dt>{{ __('pages.timeline.client') }}</dt>
                        <dd>{{ $convertedProposal->client?->name ?? $convertedProposal->proposal?->client?->name }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('pages.timeline.quote_date') }}</dt>
                        <dd>{{ \Carbon\Carbon::parse($convertedProposal->proposal?->created_at ?? $convertedProposal->created_at)->isoFormat('DD-MM-YYYY') }}</dd>
                    </div>
                </dl>
            </section>

            <div class="iz-page-timeline__process">
                @if($isCancelled)
                <section class="iz-quote-card iz-page-timeline__cancelled" role="status" aria-labelledby="iz-tl-cancelled">
                    <h2 class="iz-h3" id="iz-tl-cancelled">{{ __('pages.timeline.cancelled_title') }}</h2>
                    <p class="iz-quote-card__text">{{ __('pages.timeline.cancelled_text') }}</p>
                    @if($tlTel || $tlEmail)
                    <div class="iz-actions iz-quote-card__actions">
                        @if($tlTel)<x-iz.button :href="'tel:' . $tlTel" variant="secondary"><x-iz.icon name="phone" size="20" />{{ __('pages.timeline.call') }}</x-iz.button>@endif
                        @if($tlEmail)<x-iz.button :href="'mailto:' . $tlEmail" variant="secondary"><x-iz.icon name="mail" size="20" />{{ __('pages.timeline.email') }}</x-iz.button>@endif
                    </div>
                    @endif
                </section>
                @else
                <section aria-label="{{ __('pages.timeline.progress') }}">
                    <div class="iz-progress" role="progressbar" aria-label="{{ __('pages.timeline.progress') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($progressPercent) }}">
                        <span class="iz-progress__fill" style="width: {{ $progressPercent }}%"></span>
                    </div>
                    <ol class="iz-status__steps iz-page-timeline__steps">
                        @foreach ($allStatus as $i => $status)
                        @php
                            $isActive = in_array($status['status'], $completedStatuses);
                            $isLastActive = $isActive && $i === $lastCompletedIndex;
                            $statusEntry = collect($status_history)->firstWhere('new_status', $status['status']);
                        @endphp
                        <li class="iz-status__step iz-page-timeline__step {{ $isActive ? 'is-done' : 'is-future' }} {{ $isLastActive ? 'is-current' : '' }}"
                            @if($isLastActive) id="last-active-step" aria-current="step" @endif>
                            <span class="iz-status__marker" aria-hidden="true">@if($isActive)<x-iz.icon name="check" size="16" />@else{{ $i + 1 }}@endif</span>
                            <div class="iz-page-timeline__step-body">
                                <div class="iz-page-timeline__step-head">
                                    <span class="iz-status__step-title">{{ $status['status'] }}</span>
                                    @if($isActive)
                                    <span class="iz-status__badge">{{ __('pages.timeline.done') }}</span>
                                    @else
                                    <span class="iz-page-timeline__pending">{{ __('pages.timeline.pending') }}</span>
                                    @endif
                                </div>
                                @if ($statusEntry)
                                <p class="iz-page-timeline__date">{{ \Carbon\Carbon::parse($statusEntry->created_at)->locale('pt_PT')->isoFormat('DD-MM-YYYY HH:mm') }}</p>
                                @if($statusEntry->notes)
                                <p class="iz-page-timeline__notes">{{ $statusEntry->notes }}</p>
                                @endif
                                @else
                                <p class="iz-page-timeline__date">{{ __('pages.timeline.waiting') }}</p>
                                @endif
                            </div>
                        </li>
                        @endforeach
                    </ol>
                </section>

                @if($tlTel || $tlEmail)
                <section class="iz-quote-card iz-page-timeline__help" aria-labelledby="iz-tl-help">
                    <h2 class="iz-h3" id="iz-tl-help">{{ __('pages.timeline.help_title') }}</h2>
                    <p class="iz-quote-card__text">{{ __('pages.timeline.help_text') }}</p>
                    <div class="iz-actions iz-quote-card__actions">
                        @if($tlTel)<x-iz.button :href="'tel:' . $tlTel" variant="secondary"><x-iz.icon name="phone" size="20" />{{ __('pages.timeline.call') }}</x-iz.button>@endif
                        @if($tlEmail)<x-iz.button :href="'mailto:' . $tlEmail" variant="secondary"><x-iz.icon name="mail" size="20" />{{ __('pages.timeline.email') }}</x-iz.button>@endif
                    </div>
                </section>
                @endif
                @endif
            </div>
        </div>
    </x-iz.section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Smooth scroll to last active step
        const lastActive = document.getElementById("last-active-step");
        if (lastActive) {
            setTimeout(() => {
                lastActive.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }, 500);
        }
    });
</script>
@endpush
