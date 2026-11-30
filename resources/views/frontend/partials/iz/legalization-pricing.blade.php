{{-- Secção de preços da página de legalização: cartões Standard e Completa. Valores de App\Support\LegalizationPricing
     (definições do backoffice, partilhadas por todos os idiomas); texto em lang/pt/legalization_page.php (pricing.*).
     Com "Mostrar preços de legalizações" desligado não sai nada (nem a secção vazia). Os CTAs vão ao formulário
     existente com ?plano=, que pré-seleciona a modalidade. --}}
@php
    use App\Support\LegalizationPricing as Pricing;

    $plans = [
        'standard' => [
            // Preço final com IVA incluído, tal como configurado no backoffice.
            'price' => Pricing::money(Pricing::standard()),
            'suffix' => null,
            'detail' => __('legalization_page.pricing.plans.standard.vat_included'),
            'featured' => false,
        ],
        'completa' => [
            'price' => Pricing::money(Pricing::complete()),
            'suffix' => null,
            'detail' => __('legalization_page.pricing.plans.completa.vat_included'),
            'featured' => true,
        ],
    ];
@endphp
@if(Pricing::visible())
<x-iz.section id="precos" tone="soft" class="iz-pricing">
    <x-iz.heading :title="__('legalization_page.pricing.title')" :subtitle="__('legalization_page.pricing.subtitle')" class="iz-reveal" />

    <div class="iz-pricing__grid">
        @foreach($plans as $key => $plan)
        <article @class(['iz-pricing__card', 'iz-pricing__card--featured' => $plan['featured'], 'iz-reveal']) aria-labelledby="iz-plan-{{ $key }}">
            <header class="iz-pricing__head">
                <h3 class="iz-pricing__name" id="iz-plan-{{ $key }}">{{ __('legalization_page.pricing.plans.'.$key.'.name') }}</h3>
                @if($plan['featured'])<span class="iz-pricing__badge">{{ __('legalization_page.pricing.recommended') }}</span>@endif
            </header>
            <p class="iz-pricing__intro">{{ __('legalization_page.pricing.plans.'.$key.'.intro') }}</p>
            <p class="iz-pricing__price">
                <span class="iz-pricing__amount">{{ $plan['price'] }}</span>@if($plan['suffix']) <span class="iz-pricing__suffix">{{ $plan['suffix'] }}</span>@endif
                <span class="iz-pricing__detail">{{ $plan['detail'] }}</span>
            </p>

            <h4 class="iz-pricing__list-title">{{ __('legalization_page.pricing.includes_title') }}</h4>
            <ul class="iz-pricing__list">
                @foreach(__('legalization_page.pricing.plans.'.$key.'.includes') as $item)
                <li><x-iz.icon name="check" size="18" class="iz-pricing__icon" /><span>{{ $item }}</span></li>
                @endforeach
            </ul>

            <h4 class="iz-pricing__list-title">{{ __('legalization_page.pricing.excludes_title') }}</h4>
            <ul class="iz-pricing__list iz-pricing__list--excluded">
                @foreach(__('legalization_page.pricing.plans.'.$key.'.excludes') as $item)
                <li><x-iz.icon name="close" size="18" class="iz-pricing__icon" /><span>{{ $item }}</span></li>
                @endforeach
            </ul>

            <x-iz.button :href="route('frontend.legalization-form', ['plano' => $key])" :variant="$plan['featured'] ? 'primary' : 'secondary'" icon="arrow-right" class="iz-pricing__cta">{{ __('legalization_page.pricing.plans.'.$key.'.cta') }}</x-iz.button>
        </article>
        @endforeach
    </div>

    <p class="iz-pricing__note iz-reveal">{{ __('legalization_page.pricing.note') }}</p>
    @if(\Illuminate\Support\Facades\Route::has('frontend.cost-simulator'))
    <x-iz.link-arrow :href="route('frontend.cost-simulator')" class="iz-pricing__simulator">{{ __('legalization_page.pricing.simulator_link') }}</x-iz.link-arrow>
    @endif
</x-iz.section>
@endif
