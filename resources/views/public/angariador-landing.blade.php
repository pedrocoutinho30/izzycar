@extends('layouts.iz')

{{-- Programa de angariadores (AngariadorManualController@landing, inalterado). Texto igual ao da página antiga
     (em lang/pt/pages.php, angariador.*). Indexável como antes; SEO via x-iz.seo (acrescenta canonical e OG). --}}
@section('seo')
<x-iz.seo :title="__('pages.angariador.seo_title')"
          :description="__('pages.angariador.seo_description')"
          :canonical="route('public.angariador.landing')" />
@endsection

@section('content')
<x-iz.section tone="soft" class="iz-service__hero">
    <header class="iz-service__head">
        <p class="iz-eyebrow">{{ __('pages.angariador.program') }}</p>
        <h1 class="iz-h1 iz-service__title">{{ __('pages.angariador.title') }}</h1>
        <p class="iz-lead iz-service__lead">{{ __('pages.angariador.lead') }}</p>
        <div class="iz-actions iz-service__actions">
            <x-iz.button :href="route('public.angariador.register')" icon="arrow-right">{{ __('pages.angariador.apply') }}</x-iz.button>
            <x-iz.button href="#como-funciona" variant="secondary">{{ __('pages.angariador.see_how') }}</x-iz.button>
        </div>
    </header>
</x-iz.section>

<x-iz.section>
    <x-iz.heading :eyebrow="__('pages.angariador.why.eyebrow')" :title="__('pages.angariador.why.title')" :subtitle="__('pages.angariador.why.subtitle')" />
    <div class="iz-grid iz-grid--4">
        @foreach(__('pages.angariador.why.items') as $item)
        <x-iz.feature :title="$item['title']" :text="$item['text']" />
        @endforeach
    </div>
</x-iz.section>

<x-iz.section tone="soft" id="como-funciona">
    <x-iz.heading :eyebrow="__('pages.angariador.how.eyebrow')" :title="__('pages.angariador.how.title')" :subtitle="__('pages.angariador.how.subtitle')" />
    <ol class="iz-step-list">
        @foreach(__('pages.angariador.how.steps') as $i => $step)
        <x-iz.step :n="$i + 1" :title="$step['title']" :text="$step['text']" />
        @endforeach
    </ol>
</x-iz.section>

<x-iz.section width="narrow">
    <div class="iz-page-commission">
        <p class="iz-page-commission__value">{{ __('pages.angariador.commission.value') }}</p>
        <p class="iz-page-commission__label">{{ __('pages.angariador.commission.label') }}</p>
        <p class="iz-page-commission__note">{{ __('pages.angariador.commission.note') }}</p>
    </div>
</x-iz.section>

<x-iz.section tone="soft" width="narrow">
    <x-iz.heading :eyebrow="__('pages.angariador.panel.eyebrow')" :title="__('pages.angariador.panel.title')" :subtitle="__('pages.angariador.panel.subtitle')" />
    <x-iz.check-list :items="__('pages.angariador.panel.items')" />
</x-iz.section>

<x-iz.cta-band :title="__('pages.angariador.cta.title')" :text="__('pages.angariador.cta.text')">
    <x-iz.button :href="route('public.angariador.register')" icon="arrow-right">{{ __('pages.angariador.apply') }}</x-iz.button>
    <x-iz.button :href="route('public.manual.angariador')" variant="secondary">{{ __('pages.angariador.cta.manual') }}</x-iz.button>
    <p class="iz-page-login">{{ __('pages.angariador.cta.has_account') }} <a href="{{ route('login') }}">{{ __('pages.angariador.cta.login') }}</a></p>
</x-iz.cta-band>
@endsection
