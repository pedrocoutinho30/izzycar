{{-- Cartão compacto de viatura da homepage (provisório: a Task 9 cria o vehicle-card partilhado). Recebe $vehicle (V3Vehicle). --}}
@php
    $cover = $vehicle->coverPhoto;
    $status = in_array($vehicle->status, ['reservado', 'vendido'], true) ? $vehicle->status : null;
    $name = trim($vehicle->brand.' '.$vehicle->model);
    $specs = array_filter([
        $vehicle->year ? $vehicle->year_label : null,
        $vehicle->kilometers ? __('home.vehicles.km', ['km' => iz_number((float) $vehicle->kilometers)]) : null,
        $vehicle->fuel,
    ]);
@endphp
<article class="iz-home-vehicle">
    <a class="iz-home-vehicle__link" href="{{ route('vehicles.details', [
        'brand' => Str::slug($vehicle->brand ?? ''),
        'model' => Str::slug($vehicle->model ?? ''),
        'id' => $vehicle->reference,
    ]) }}">
        <div class="iz-home-vehicle__media">
            @if($cover?->path)
            <img src="{{ asset('storage/'.$cover->path) }}" alt="{{ $name }}" width="640" height="480" loading="lazy" decoding="async"
                 style="object-position: {{ (int) ($cover->focal_x ?? 50) }}% {{ (int) ($cover->focal_y ?? 50) }}%">
            @else
            <x-iz.icon name="car" size="40" />
            @endif
            @if($status)
            <span class="iz-home-vehicle__status">{{ __('home.vehicles.status.'.$status) }}</span>
            @endif
        </div>
        <h3 class="iz-home-vehicle__title">{{ $name }}</h3>
        @if($specs)
        <p class="iz-home-vehicle__specs">{{ implode(' · ', $specs) }}</p>
        @endif
        @if(! $status && $vehicle->asking_price)
        <p class="iz-home-vehicle__price">{{ iz_money((float) $vehicle->asking_price) }}</p>
        @endif
    </a>
</article>
