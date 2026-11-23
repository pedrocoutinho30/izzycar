@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'breadcrumb' => [],
    'forWhomTitle' => null,
    'includesTitle' => null,
    'stepsEyebrow' => null,
    'stepsTitle' => null,
    'stepsCarousel' => false,
    'faqEyebrow' => null,
    'faqTitle' => null,
    'ctaTitle' => null,
    'ctaText' => null,
])
{{-- Estrutura comum das páginas de serviço (spec §7): cabeçalho → para quem é / o que inclui → passos
     → [conteúdo extra do slot por omissão] → FAQ → CTA. Cada bloco só aparece se o slot vier preenchido.
     Slots: actions (botões do cabeçalho), intro (texto do CMS, já sanitizado pelo chamador), for_whom,
     includes (p. ex. <x-iz.check-list>), steps (<x-iz.step>…; a <ol> é daqui), faq (<x-iz.faq>), cta (botões).
     Os textos vêm sempre do chamador (lang/pt/* ou PageContent); os títulos por omissão de site.service. --}}
@php
    $filled = fn ($s) => isset($s) && trim((string) $s) !== '';
    $hasForWhom = $filled($for_whom ?? null);
    $hasIncludes = $filled($includes ?? null);
    // O único <h1> da página é o título do cabeçalho: um <h1> vindo do texto do CMS passa a <h2>.
    $demote = fn ($s) => new Illuminate\Support\HtmlString(preg_replace(['#<h1(?=[\s>/])#i', '#</h1\s*>#i'], ['<h2', '</h2>'], (string) $s));
@endphp
<div {{ $attributes->class('iz-service') }}>
    <x-iz.section tone="soft" class="iz-service__hero">
        @if($breadcrumb)<x-iz.breadcrumb :items="$breadcrumb" class="iz-service__crumbs" />@endif
        <header class="iz-service__head">
            @if($eyebrow)<p class="iz-eyebrow">{{ $eyebrow }}</p>@endif
            <h1 class="iz-h1 iz-service__title">{{ $title }}</h1>
            @if($subtitle)<p class="iz-lead iz-service__lead">{{ $subtitle }}</p>@endif
            @if($filled($actions ?? null))<div class="iz-actions iz-service__actions">{{ $actions }}</div>@endif
        </header>
    </x-iz.section>

    @if($filled($intro ?? null))
    <x-iz.section class="iz-service__intro">
        <div class="iz-prose iz-reveal">{{ $demote($intro) }}</div>
    </x-iz.section>
    @endif

    @if($hasForWhom || $hasIncludes)
    <x-iz.section id="para-quem" :class="$filled($intro ?? null) ? 'iz-service__fit iz-service__fit--flush' : 'iz-service__fit'">
        <div class="iz-service__fit-grid">
            @if($hasForWhom)
            <div class="iz-reveal">
                <h2 class="iz-h3 iz-service__fit-title">{{ $forWhomTitle ?? __('site.service.for_whom') }}</h2>
                {{ $demote($for_whom) }}
            </div>
            @endif
            @if($hasIncludes)
            <div class="iz-reveal">
                <h2 class="iz-h3 iz-service__fit-title">{{ $includesTitle ?? __('site.service.includes') }}</h2>
                {{ $demote($includes) }}
            </div>
            @endif
        </div>
    </x-iz.section>
    @endif

    @if($filled($steps ?? null))
    <x-iz.section tone="soft" id="passos">
        <x-iz.heading :eyebrow="$stepsEyebrow" :title="$stepsTitle ?? __('site.service.steps')" class="iz-reveal" />
        @if($stepsCarousel)
        <x-iz.carousel :label="$stepsTitle ?? __('site.service.steps')" class="iz-carousel--steps">
            <ol class="iz-step-list iz-service__steps iz-carousel__track" data-carousel-track>{{ $demote($steps) }}</ol>
        </x-iz.carousel>
        @else
        <ol class="iz-step-list iz-service__steps">{{ $demote($steps) }}</ol>
        @endif
    </x-iz.section>
    @endif

    {{ $demote($slot) }}

    @if($filled($faq ?? null))
    <x-iz.section id="faq" class="iz-service__faq">
        <x-iz.heading :eyebrow="$faqEyebrow" :title="$faqTitle ?? __('site.service.faq')" class="iz-reveal" />
        {{ $demote($faq) }}
    </x-iz.section>
    @endif

    @if($filled($cta ?? null))
    <x-iz.cta-band :title="$ctaTitle ?? __('site.service.cta')" :text="$ctaText" class="iz-service__cta">{{ $cta }}</x-iz.cta-band>
    @endif
</div>
