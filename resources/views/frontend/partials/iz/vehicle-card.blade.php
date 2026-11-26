{{-- Cartão de viatura partilhado (listagem /viaturas e homepage). Recebe $vehicle (V3Vehicle; a relação photos
     pode trazer só a capa ou vir vazia). O public/js/izzy-vehicles.js gera o mesmo markup a partir do JSON de
     /viaturas-filtradas: alterar os dois em conjunto. Preço só sem estado reservado/vendido, como antes. --}}
@php
    $cover = $vehicle->coverPhoto;
    $status = in_array($vehicle->status, ['reservado', 'vendido'], true) ? $vehicle->status : null;
    $title = trim(implode(' ', array_filter([$vehicle->brand, $vehicle->model, $vehicle->sub_model, $vehicle->version], fn ($p) => trim((string) $p) !== '')));
    $alt = trim(($vehicle->brand ?? '').' '.($vehicle->model ?? ''));
    $specs = array_filter([
        $vehicle->year ?: null,
        $vehicle->kilometers ? __('vehicles.card.km', ['km' => iz_number((float) $vehicle->kilometers)]) : null,
        $vehicle->fuel ?: null,
    ]);
@endphp
<article class="iz-veh-card">
    <a class="iz-veh-card__link" href="{{ route('vehicles.details', [
        'brand' => Illuminate\Support\Str::slug($vehicle->brand ?? ''),
        'model' => Illuminate\Support\Str::slug($vehicle->model ?? ''),
        'id' => $vehicle->reference,
    ]) }}">
        <div class="iz-veh-card__media">
            @if($cover?->path)
            <img src="{{ asset('storage/'.$cover->path) }}" alt="{{ $alt }}" width="640" height="480" loading="lazy" decoding="async"
                 style="object-position: {{ (int) ($cover->focal_x ?? 50) }}% {{ (int) ($cover->focal_y ?? 50) }}%">
            @else
            <span class="iz-veh-card__placeholder"><x-iz.icon name="car" size="40" /><span class="iz-visually-hidden">{{ __('vehicles.card.no_photo') }}</span></span>
            @endif
            @if($status)
            <span class="iz-veh-card__status iz-veh-card__status--{{ $status }}">{{ __('vehicles.status.'.$status) }}</span>
            @endif
        </div>
        <h3 class="iz-veh-card__title iz-clamp-2">{{ $title }}</h3>
        @if($specs)
        <p class="iz-veh-card__specs">{{ implode(' · ', $specs) }}</p>
        @endif
        @if(! $status && $vehicle->currentPrice() > 0)
        @if($vehicle->hasDiscount())
        <p class="iz-veh-card__price iz-veh-card__price--discount"><span class="iz-veh-card__now">{{ iz_money($vehicle->currentPrice()) }}</span> <span class="iz-veh-card__was"><span class="iz-visually-hidden">{{ __('vehicles.card.price_was') }}: </span><del>{{ iz_money((float) $vehicle->asking_price) }}</del></span></p>
        @else
        <p class="iz-veh-card__price">{{ iz_money((float) $vehicle->asking_price) }}</p>
        @endif
        @endif
    </a>
</article>
