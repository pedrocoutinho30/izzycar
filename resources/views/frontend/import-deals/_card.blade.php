{{-- Cartão de oportunidade (listagem e homepage). Recebe $deal (ImportDeal com photos). O preço chave na mão é o destaque;
     a poupança é discreta e só aparece quando positiva e com referência. Não usa o estilo de desconto das viaturas. --}}
@php
    $cover = $deal->coverPhoto();
    $specs = array_filter([
        $deal->year ?: null,
        $deal->mileage ? __('import_deals.card.km', ['km' => iz_number((float) $deal->mileage)]) : null,
        $deal->fuel ?: null,
    ]);
    $showPct = App\Services\ImportDealPricing::setting('show_percent', true) && $deal->savings_percent !== null;
    $name = trim(implode(' ', array_filter([$deal->brand, $deal->model, $deal->version])));
@endphp
<article class="iz-veh-card iz-deal-card">
    <a class="iz-veh-card__link" href="{{ route('frontend.import-deals.show', $deal->slug) }}">
        <div class="iz-veh-card__media">
            @if($cover)
            <img src="{{ $cover->url() }}" alt="{{ $name }}" width="640" height="480" loading="lazy" decoding="async">
            @else
            <span class="iz-veh-card__placeholder"><x-iz.icon name="car" size="40" /><span class="iz-visually-hidden">{{ __('import_deals.card.no_photo') }}</span></span>
            @endif
            @if($deal->featured)<span class="iz-deal-card__tag">{{ __('import_deals.card.featured') }}</span>@endif
            @if($deal->turnkey_price && $deal->showSavings())
            <span class="iz-deal-card__badge">−{{ $showPct ? iz_number((float) $deal->savings_percent, 0).'%' : iz_money((float) $deal->savings_amount) }}</span>
            @endif
        </div>
        <div class="iz-deal-card__body">
            <h3 class="iz-veh-card__title iz-clamp-2">{{ $name }}</h3>
            @if($specs)
            <ul class="iz-deal-card__chips">@foreach($specs as $spec)<li>{{ $spec }}</li>@endforeach</ul>
            @endif
        </div>
        <div class="iz-deal-card__foot">
            @if($deal->turnkey_price)
            <p class="iz-deal-card__turnkey"><span>{{ __('import_deals.card.turnkey') }}</span><strong>{{ iz_money((float) $deal->turnkey_price) }}</strong></p>
            @if($deal->showSavings())<p class="iz-deal-card__ref"><span>{{ __('import_deals.card.savings') }}</span><b>{{ iz_money((float) $deal->savings_amount) }}</b></p>@endif
            @endif
            <span class="iz-deal-card__more">{{ __('import_deals.card.view') }} <x-iz.icon name="arrow-right" size="18" /></span>
        </div>
    </a>
</article>
