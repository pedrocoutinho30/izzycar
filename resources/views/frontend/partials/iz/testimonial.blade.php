{{-- Cartão de testemunho da home: texto original (só encurtado no fim de uma palavra), autor real, fonte e data quando existem. --}}
@php
    $stars = max(0, min(5, (int) round($review->rating ?? 0)));
    $name = trim((string) $review->name);
    $initials = App\Support\ReviewText::initials($name);
    // "Outro" não diz nada a quem lê: só as fontes concretas viram rótulo.
    $source = $review->origin !== 'outro' ? (App\Models\Testimonial::ORIGINS[$review->origin] ?? null) : null;
    $date = iz_date($review->review_date, "MMMM 'de' y");
    $full = trim((string) $review->comment);
    $excerpt = App\Support\ReviewText::excerpt($full);
    // Texto encurtado: com JS, "Ver mais" abre o comentário completo numa janela (public/js/izzy-reviews.js).
    $truncated = $excerpt !== $full;
@endphp
@if($truncated)
@once
@push('scripts')
<script src="{{ asset('js/izzy-reviews.js') }}?v={{ @filemtime(public_path('js/izzy-reviews.js')) }}" defer></script>
@endpush
@endonce
@endif
<li class="iz-quote">
    <figure class="iz-quote__figure">
        <div class="iz-quote__top">
            <span class="iz-quote__mark" aria-hidden="true">&ldquo;</span>
            @if($stars > 0)
            <div class="iz-quote__rating" data-review-rating>
                <div class="iz-stars" role="img" aria-label="{{ __('home.testimonials.rating', ['rating' => $stars]) }}">
                    @for($i = 1; $i <= 5; $i++)<x-iz.icon name="star" size="18" @class(['iz-stars__star', 'is-on' => $i <= $stars]) />@endfor
                </div>
                <span class="iz-quote__score" aria-hidden="true">{{ App\Support\ReviewText::score($review->rating) }}/5</span>
            </div>
            @endif
        </div>
        <blockquote class="iz-quote__text">
            <p>{{ $excerpt }}</p>
            @if($truncated)
            <button type="button" class="iz-quote__more" data-review-more data-close-label="{{ __('home.testimonials.close') }}" aria-haspopup="dialog">{{ __('home.testimonials.read_more') }}<span class="iz-visually-hidden"> — {{ $name !== '' ? $name : __('home.testimonials.anonymous') }}</span></button>
            <div hidden data-review-full>{{ $full }}</div>
            @endif
        </blockquote>
        <figcaption class="iz-quote__by">
            @if($initials !== '')<span class="iz-quote__avatar" aria-hidden="true">{{ $initials }}</span>@endif
            <span class="iz-quote__who">
                <span class="iz-quote__name">{{ $name !== '' ? $name : __('home.testimonials.anonymous') }}</span>
                @if($source || $date !== '')
                <span class="iz-quote__meta">@if($source)<span class="iz-quote__source">{{ $source }}</span>@endif @if($date !== '')<time datetime="{{ $review->review_date->format('Y-m') }}">{{ $date }}</time>@endif</span>
                @endif
            </span>
        </figcaption>
    </figure>
</li>
