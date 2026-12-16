<section class="mk-slide mk-reco mk-opp" style="width:{{ $w }}px;height:{{ $h }}px">
    @include('admin.marketing.templates._photo', ['p' => $content['photos'][0] ?? null, 'class' => 'mk-reco__photo'])
    <div class="mk-ribbon"><img src="{{ $content['logo'] }}" alt="Izzycar"><span>{{ $content['badge'] ?: 'Oportunidade de importação' }}</span></div>
    <div class="mk-reco__body">
        <h1 class="mk-title t-{{ $content['title_size'] }}">{{ $content['title'] }}</h1>
        @if($content['subtitle'])<p class="mk-sub">{{ $content['subtitle'] }}</p>@endif
        @if($content['specs_line'])<p class="mk-sub">{{ $content['specs_line'] }}</p>@endif
        @if($content['price'])
        <div class="mk-reco__prices">
            <div>
                <small class="mk-opp__label">Estimativa chave na mão</small>
                <div class="mk-reco__price">{{ $content['price'] }}</div>
                @if($content['reference'])<small class="mk-opp__ref">Referência em Portugal: {{ $content['reference'] }}</small>@endif
            </div>
            @if($content['savings'])<div class="mk-reco__save"><small>Poupança potencial</small><b>{{ $content['savings'] }}</b></div>@endif
        </div>
        @endif
        <div class="mk-reco__foot"><span>{{ $content['cta'] }}</span><span style="color:var(--gold)">{{ $content['site'] }}</span></div>
        <div class="mk-opp__legal">Valores estimados, sujeitos a confirmação de disponibilidade.</div>
    </div>
</section>
