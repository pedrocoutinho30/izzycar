{{-- Cartão de artigo (lista /noticias e "Artigos recentes"). Recebe $article (NewsArticle) e, opcionalmente,
     $heading (h2 por omissão; h3 quando a secção já tem um h2). --}}
@php
    $heading = in_array($heading ?? 'h2', ['h2', 'h3'], true) ? ($heading ?? 'h2') : 'h2';
    $cardDate = $article->published_at;
    $excerpt = trim(html_entity_decode(strip_tags((string) ($article->subtitle ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
@endphp
<article class="iz-news-card">
    <a class="iz-news-card__link" href="{{ route('frontend.news-details', $article->slug) }}">
        <div class="iz-news-card__media">
            @if(!empty($article->cover_image))
            <img src="{{ asset('storage/'.$article->cover_image) }}" alt="{{ $article->title }}" width="640" height="360" loading="lazy" decoding="async">
            @else
            <span class="iz-news-card__placeholder"><x-iz.icon name="file-check" size="40" /></span>
            @endif
        </div>
        <p class="iz-news-card__meta">
            @if($cardDate)<time datetime="{{ $cardDate->toDateString() }}">{{ iz_date($cardDate) }}</time> · @endif{{ trans_choice('news.card.read_time', $article->read_time, ['count' => $article->read_time]) }}
        </p>
        <{{ $heading }} class="iz-news-card__title iz-clamp-2">{{ $article->title }}</{{ $heading }}>
        @if($excerpt !== '')
        <p class="iz-news-card__excerpt">{{ Illuminate\Support\Str::limit($excerpt, 160) }}</p>
        @endif
        <span class="iz-news-card__more">{{ __('news.card.read') }}<x-iz.icon name="arrow-right" size="18" /></span>
    </a>
</article>
