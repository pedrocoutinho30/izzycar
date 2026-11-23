@php
  $settings      = App\Models\Setting::get();
  $phone         = $settings->where('label', 'phone')->first()?->value ?? '';
  $email         = $settings->where('label', 'email')->first()?->value ?? '';
  $initPay       = $settings->where('label', 'init_payment')->first()?->value ?? '50%';
  $finalPay      = $settings->where('label', 'final_payment')->first()?->value ?? '50%';

  $totalCost     = $proposal->commission_cost + $proposal->inspection_commission_cost
                 + $proposal->license_plate_cost + $proposal->isv_cost
                 + $proposal->registration_cost + $proposal->imt_cost + $proposal->ipo_cost
                 + $proposal->transport_cost + $proposal->proposed_car_value;

  $totalNoVat    = $proposal->commission_cost + $proposal->inspection_commission_cost
                 + $proposal->license_plate_cost + $proposal->isv_cost
                 + $proposal->registration_cost + $proposal->imt_cost + $proposal->ipo_cost
                 + $proposal->transport_cost + ($proposal->proposed_car_value / 1.19);

  $serviceCost   = $proposal->commission_cost + $proposal->inspection_commission_cost
                 + $proposal->license_plate_cost + $proposal->registration_cost
                 + $proposal->imt_cost + $proposal->ipo_cost + $proposal->transport_cost;

  $isElectric    = in_array($proposal->fuel, ['Elétrico', 'Híbrido Plug-in/Gasolina', 'Híbrido Plug-in/Diesel']);
  $isAccepted    = $proposal->isAccepted();
  // Reprovada: deixa de poder ser aceite pelo cliente (o servidor também o recusa).
  $canAccept     = !$isAccepted && !$proposal->isRejected();
  $modalId       = 'acceptModal';
@endphp

{{-- Cotação pública (ProposalController@detail, inalterado). Migração mínima para layouts.iz: o conteúdo,
     o formulário de aceitação, os scripts e os estilos próprios ficam como estavam. As classes e variáveis
     CSS locais usam o prefixo izp- (eram iz-, que colidia com o design system em izzy.css). Mantém noindex,
     o header do site e nenhum rodapé, como antes. --}}
@extends('layouts.iz')
<?php $no_footer = true; ?>
@section('header', 'overlay')
@section('robots', 'noindex, nofollow')
@section('title', $proposal->brand . ' ' . $proposal->model . ' — Cotação de Importação')
@section('meta_description', 'Cotação de importação personalizada — Izzycar')

{{-- Pré-visualização do link (WhatsApp, Facebook…): foto da cotação em JPEG, ou o logótipo se não tiver. --}}
@push('head')
@php
  $ogImagem = $proposal->images ? route('proposals.preview-image', $proposal->proposal_code) : asset('img/logo-simples.png');
  $ogTitulo = trim($proposal->brand . ' ' . $proposal->model) . ' — Cotação de Importação';
@endphp
{{-- OG globais que o layout antigo emitia em todas as páginas. --}}
<meta property="og:site_name" content="Izzycar">
<meta property="og:locale" content="pt_PT">
<meta property="og:type" content="website">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:title" content="{{ $ogTitulo }}">
<meta property="og:description" content="Cotação de importação personalizada — Izzycar">
<meta property="og:image" content="{{ $ogImagem }}">
<meta property="og:image:secure_url" content="{{ $ogImagem }}">
@if($proposal->images)
<meta property="og:image:type" content="image/jpeg">
@endif
<meta property="og:url" content="{{ url()->current() }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ $ogImagem }}">
@endpush

@section('content')

{{-- ══════════════════════════════════════════════
     STICKY BAR
══════════════════════════════════════════════ --}}
<div class="izp-bar" id="izBar">
  <div class="izp-bar__inner">
    <div class="izp-bar__logo">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="white"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.85 7h10.29l1.08 3.11H5.77L6.85 7zM19 17H5v-5h14v5z"/><circle cx="7.5" cy="14.5" r="1.5" fill="white"/><circle cx="16.5" cy="14.5" r="1.5" fill="white"/></svg>
      <span>{{$client->name}}</span>
    </div>
    <div class="izp-bar__vehicle">{{ $proposal->brand }} {{ $proposal->model }} · <strong>{{ number_format($totalCost, 0, ',', '.') }} €</strong></div>
    @if($canAccept)
      <button class="izp-bar__cta" onclick="openModal()">Aceitar Cotação</button>
    @else
      <span class="izp-bar__accepted"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>Aceite</span>
    @endif
  </div>
</div>

{{-- ══════════════════════════════════════════════
     HERO
══════════════════════════════════════════════ --}}
<section class="izp-hero">
  @if($proposal->images)
  <div class="izp-hero__bg" style="background-image:url('{{ asset('storage/' . $proposal->images) }}')"></div>
  @endif
  <div class="izp-hero__overlay"></div>
  <div class="izp-hero__content">
    <div class="izp-hero__badge">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
      Cotação Personalizada · {{ $proposal->proposal_code }} · {{ $client->name }}
    </div>
    <h1 class="izp-hero__brand">{{ $proposal->brand }} {{ $proposal->model }}</h1>
    <p class="izp-hero__version">{{ $proposal->version }}</p>
    <div class="izp-hero__price-wrap">
      <div class="izp-hero__price-label">Total Chave na Mão</div>
      <div class="izp-hero__price" data-count="{{ (int)$totalCost }}">{{ number_format($totalCost, 0, ',', '.') }} €</div>
    </div>
    @if($canAccept)
      <button class="izp-hero__cta" onclick="openModal()">
        Aceitar Esta Cotação
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
      </button>
    @else
      <div class="izp-hero__accepted-badge">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        Cotação Aceite — Em Processamento
      </div>
    @endif
  </div>
  <div class="izp-hero__scroll">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" opacity=".6"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
  </div>
</section>

{{-- ══════════════════════════════════════════════
     MAIN CONTENT
══════════════════════════════════════════════ --}}
<div class="izp-page">

  @if(session('success'))
    <div class="izp-alert izp-alert--success">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
      {{ session('success') }}
    </div>
  @endif
  @if(session('error'))
    <div class="izp-alert izp-alert--error">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      {{ session('error') }}
    </div>
  @endif

  {{-- ── VEHICLE + COSTS ── --}}
  <section class="izp-section izp-reveal">
    <div class="izp-vehicle-grid">

      {{-- Left: image + specs --}}
      <div class="izp-vehicle-left">
        @if($proposal->images)
        <div class="izp-img-wrap">
          <img src="{{ asset('storage/' . $proposal->images) }}"
               onerror="this.src='{{ asset('img/logo-simples.png') }}';"
               alt="{{ $proposal->brand }} {{ $proposal->model }}"
               class="izp-img">
          @if($proposal->url)
          <a href="{{ $proposal->url }}" target="_blank" class="izp-img-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            Ver Anúncio Original
          </a>
          @endif
        </div>
        @endif

        <div class="izp-specs">
          <div class="izp-spec">
            <div class="izp-spec__icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div class="izp-spec__body">
              <div class="izp-spec__label">Ano</div>
              <div class="izp-spec__value">{{ $proposal->proposed_car_year_month }}</div>
            </div>
          </div>
          <div class="izp-spec">
            <div class="izp-spec__icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 11-11.31 0z"/></svg>
            </div>
            <div class="izp-spec__body">
              <div class="izp-spec__label">Combustível</div>
              <div class="izp-spec__value">{{ $proposal->fuel }}</div>
            </div>
          </div>
          <div class="izp-spec">
            <div class="izp-spec__icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15a8 8 0 1116 0"/><line x1="12" y1="15" x2="15" y2="10"/><circle cx="12" cy="15" r="1"/></svg>
            </div>
            <div class="izp-spec__body">
              <div class="izp-spec__label">Quilómetros</div>
              <div class="izp-spec__value">{{ number_format($proposal->proposed_car_mileage, 0, ',', '.') }} km</div>
            </div>
          </div>
          @if($caixa)
          <div class="izp-spec">
            <div class="izp-spec__icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
            </div>
            <div class="izp-spec__body">
              <div class="izp-spec__label">Transmissão</div>
              <div class="izp-spec__value">{{ $caixa }}</div>
            </div>
          </div>
          @endif
          @if($potencia)
          <div class="izp-spec">
            <div class="izp-spec__icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            </div>
            <div class="izp-spec__body">
              <div class="izp-spec__label">Potência</div>
              <div class="izp-spec__value">{{ $potencia }}</div>
            </div>
          </div>
          @endif
          @if($proposal->fuel !== 'Elétrico' && $proposal->engine_capacity)
          <div class="izp-spec">
            <div class="izp-spec__icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="7" rx="1"/><line x1="12" y1="9" x2="12" y2="15"/><path d="M6 15h12a2 2 0 012 2v3a2 2 0 01-2 2H6a2 2 0 01-2-2v-3a2 2 0 012-2z"/></svg>
            </div>
            <div class="izp-spec__body">
              <div class="izp-spec__label">Cilindrada</div>
              <div class="izp-spec__value">{{ $proposal->engine_capacity }} cc</div>
            </div>
          </div>
          @endif
          @if($proposal->co2)
          <div class="izp-spec">
            <div class="izp-spec__icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 10h-1.26A8 8 0 109 20h9a5 5 0 000-10z"/></svg>
            </div>
            <div class="izp-spec__body">
              <div class="izp-spec__label">CO₂</div>
              <div class="izp-spec__value">{{ $proposal->co2 }} g/km</div>
            </div>
          </div>
          @endif
        </div>
      </div>

      {{-- Right: cost breakdown --}}
      <div class="izp-vehicle-right">
        <div class="izp-costs">
          <div class="izp-costs__header">
            <h2 class="izp-costs__title">Resumo de Custos</h2>
            <p class="izp-costs__sub">Transparência total — sem surpresas</p>
          </div>

          <div class="izp-costs__list">
            <div class="izp-cost-row">
              <div class="izp-cost-row__left">
                <div class="izp-cost-row__icon" style="background:#f0f4ff">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b5bdb" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                </div>
                <div>
                  <div class="izp-cost-row__name">Preço do Veículo</div>
                  <div class="izp-cost-row__hint">Valor no país de origem</div>
                </div>
              </div>
              <div class="izp-cost-row__value" data-count="{{ (int)$proposal->proposed_car_value }}">
                {{ number_format($proposal->proposed_car_value, 0, ',', '.') }} €
              </div>
            </div>

            <div class="izp-cost-row">
              <div class="izp-cost-row__left">
                <div class="izp-cost-row__icon" style="background:#fff4e6">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#e67700" stroke-width="2"><path d="M17 4.5C15.5 3.6 13.8 3 12 3 8 3 5 6 5 10s3 7 7 7c1.8 0 3.5-.6 5-1.5"/><line x1="3" y1="9" x2="15" y2="9"/><line x1="3" y1="11" x2="15" y2="11"/></svg>
                </div>
                <div>
                  <div class="izp-cost-row__name">ISV</div>
                  <div class="izp-cost-row__hint">Imposto sobre veículos</div>
                </div>
              </div>
              <div class="izp-cost-row__value" data-count="{{ (int)$proposal->isv_cost }}">
                {{ number_format($proposal->isv_cost, 0, ',', '.') }} €
              </div>
            </div>


            <div class="izp-cost-row izp-cost-row--service">
              <div class="izp-cost-row__left">
                <div class="izp-cost-row__icon" style="background:#faf5ec">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#92642D" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div>
                  <div class="izp-cost-row__name">Serviço Izzycar</div>
                  <div class="izp-cost-row__hint">Inspeção na origem · Transporte · IPO · IMT · Matrícula · Gestão</div>
                </div>
              </div>
              <div class="izp-cost-row__value" data-count="{{ (int)$serviceCost }}">
                {{ number_format($serviceCost, 0, ',', '.') }} €
              </div>
            </div>
          </div>

          <div class="izp-costs__total-wrap">
            <div class="izp-costs__total-label">Total Chave na Mão</div>
            <div class="izp-costs__total" data-count="{{ (int)$totalCost }}">{{ number_format($totalCost, 0, ',', '.') }} €</div>
          </div>

          <div class="izp-iuc-note">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>
              <strong>Nota:</strong> O valor apresentado não inclui o IUC, uma vez que este é um imposto anual da responsabilidade do proprietário e é pago após a matrícula portuguesa, dentro do prazo legal.
              @if($proposal->iuc_cost > 0)
                Valor estimado: <strong>{{ number_format($proposal->iuc_cost, 0, ',', '.') }} €/ano</strong>.
              @endif
            </span>
          </div>

          @if($isElectric)
          <div class="izp-business-box">
            <div class="izp-business-box__badge">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
              Para Empresas
            </div>
            <div class="izp-business-box__value">{{ number_format($totalNoVat, 0, ',', '.') }} €</div>
            <div class="izp-business-box__label">Preço sem IVA (dedutível)</div>
          </div>
          @endif

          @if($canAccept)
          <button class="izp-accept-btn" onclick="openModal()">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Aceitar Esta Cotação
          </button>
          @elseif($isAccepted)
          <div class="izp-accepted-pill">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Cotação Aceite — Em Processamento
          </div>
          @endif
        </div>
      </div>
    </div>
  </section>

  {{-- ── OUTRAS OPÇÕES (restantes oportunidades do mesmo pedido) ── --}}
  @if(isset($otherOpportunities) && $otherOpportunities->isNotEmpty())
  <section class="izp-section izp-reveal" id="outras-opcoes">
    <div class="izp-section-head">
      <div class="izp-section-head__icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      </div>
      <div>
        <h2 class="izp-section-title">Outras opções encontradas para si</h2>
        <p class="izp-section-sub">Viaturas que também analisámos para o seu pedido</p>
      </div>
    </div>

    <div class="izp-alt-grid">
      @foreach($otherOpportunities as $alt)
      @php $altName = trim($alt->brand . ' ' . $alt->model); @endphp
      <article class="izp-alt">
        <div class="izp-alt__photo" @if($alt->photo_url) style="background-image:url('{{ $alt->photo_url }}')" @endif>
          @unless($alt->photo_url)
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 17h14M6 17l1.5-5h9L18 17M7 17v2M17 17v2"/><circle cx="8" cy="14.5" r=".8"/><circle cx="16" cy="14.5" r=".8"/></svg>
          @endunless
        </div>
        <div class="izp-alt__body">
          <div class="izp-alt__title">{{ $altName }}</div>
          @if($alt->version)<div class="izp-alt__version">{{ $alt->version }}</div>@endif
          <div class="izp-alt__specs">
            @if($alt->year)<span>{{ $alt->year }}</span>@endif
            @if($alt->mileage !== null)<span>{{ number_format($alt->mileage, 0, ',', '.') }} km</span>@endif
          </div>
          <div class="izp-alt__price">{{ $alt->formatted_price ?? 'Preço sob consulta' }}</div>
          <div class="izp-alt__actions">
            @if($alt->listing_url)
            <a href="{{ $alt->listing_url }}" target="_blank" rel="noopener nofollow" class="izp-alt__link">Ver anúncio
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M7 17L17 7M8 7h9v9"/></svg>
            </a>
            @endif
            @if($alt->client_quote_requested_at)
            <span class="izp-alt__requested">✓ Cotação pedida</span>
            @else
            <button type="button" class="izp-alt__quote" data-alt-quote
                    data-url="{{ route('proposals.request-alternative', [$proposal->proposal_code, $alt->id]) }}"
                    data-token="{{ csrf_token() }}">Pedir cotação</button>
            @endif
          </div>
        </div>
      </article>
      @endforeach
    </div>

    <p class="izp-alt-note">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
      <span>Os valores apresentados são os preços dos anúncios. O valor do serviço Izzycar pode variar ligeiramente de viatura para viatura — se preferir uma destas opções, carregue em <strong>Pedir cotação</strong> e enviamos-lhe a cotação dessa viatura.</span>
    </p>
    <p class="izp-alt-feedback" data-alt-feedback hidden></p>
  </section>
  @endif

  {{-- ── EQUIPMENT ── --}}
  @if(count($attributes) > 0)
  <section class="izp-section izp-reveal">
    <div class="izp-section-head">
      <div class="izp-section-head__icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><circle cx="12" cy="12" r="10"/></svg>
      </div>
      <div>
        <h2 class="izp-section-title">Equipamento Incluído</h2>
        <p class="izp-section-sub">Todas as características e extras deste veículo</p>
      </div>
    </div>

    <div class="izp-equipment">
      @foreach ($attributes as $group => $attrs)
      @php
        $filteredAttrs = collect($attrs)->filter(fn($v, $k) => !in_array($k, ['Potência','Cilindrada','Transmissão']));
      @endphp
      @if($filteredAttrs->count() > 0)
      <div class="izp-eq-group izp-reveal">
        <h3 class="izp-eq-group__title">
          <span class="izp-eq-group__dot"></span>
          {{ $group }}
        </h3>
        <div class="izp-eq-grid">
          @foreach ($filteredAttrs as $attr => $value)
          <div class="izp-eq-item">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#92642D" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
            <span>{{ $attr == $value ? $attr : $attr . ': ' . $value }}</span>
          </div>
          @endforeach
        </div>
      </div>
      @endif
      @endforeach
    </div>
  </section>
  @endif

  {{-- ── TIMELINE ── --}}
  <section class="izp-section izp-section--dark izp-reveal">
    <div class="izp-section-head izp-section-head--light">
      <div class="izp-section-head__icon izp-section-head__icon--light">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      </div>
      <div>
        <h2 class="izp-section-title izp-section-title--light">Da Escolha à Entrega</h2>
        <p class="izp-section-sub izp-section-sub--light">O seu veículo em 5 etapas · ~31 dias no total</p>
      </div>
    </div>

    <div class="izp-timeline">
      @php
        $steps = [
          ['num'=>1, 'title'=>'Aprovação',      'desc'=>'Análise da cotação e confirmação de disponibilidade do veículo no stand',              'days'=>'~3 dias'],
          ['num'=>2, 'title'=>'Pagamento',       'desc'=>'Processamento seguro do pagamento e aquisição formal do veículo',                     'days'=>'~4 dias'],
          ['num'=>3, 'title'=>'Transporte',      'desc'=>'Transporte seguro e segurado do veículo desde o país de origem até Portugal',          'days'=>'21 dias úteis'],
          ['num'=>4, 'title'=>'Legalização ISV', 'desc'=>'Inspeção técnica, cálculo e pagamento do Imposto Sobre Veículos (ISV)',                'days'=>'~3 dias'],
          ['num'=>5, 'title'=>'Entrega',         'desc'=>'Emissão de matrícula portuguesa, documentação final e entrega do veículo',            'days'=>null],
        ];
      @endphp

      @foreach($steps as $i => $step)
      <div class="izp-step izp-reveal" style="--delay:{{ $i * 0.1 }}s">
        <div class="izp-step__connector @if($loop->last) izp-step__connector--last @endif"></div>
        <div class="izp-step__num">{{ $step['num'] }}</div>
        <div class="izp-step__body">
          <div class="izp-step__top">
            <span class="izp-step__title">{{ $step['title'] }}</span>
            @if($step['days'])
              <span class="izp-step__days">{{ $step['days'] }}</span>
            @endif
          </div>
          <p class="izp-step__desc">{{ $step['desc'] }}</p>
        </div>
      </div>
      @endforeach
    </div>

    <p class="izp-timeline-note">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
      Os prazos são aproximados e podem variar por motivos logísticos ou administrativos.
    </p>
  </section>

  {{-- ── CONTRACTS + PAYMENT ── --}}
  <section class="izp-section izp-reveal">
    <div class="izp-two-col">

      <div class="izp-info-card izp-reveal">
        <div class="izp-info-card__icon">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#92642D" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        </div>
        <h3 class="izp-info-card__title">Formalização Contratual</h3>
        <p class="izp-info-card__desc">O processo é oficializado com dois contratos que garantem total segurança jurídica.</p>
        <ul class="izp-contract-list">
          <li>
            <div class="izp-contract-list__bullet">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div>
              <strong>Contrato de Prestação de Serviços</strong>
              <p>Define todos os serviços incluídos, prazos e responsabilidades da Izzycar</p>
            </div>
          </li>
          <li>
            <div class="izp-contract-list__bullet">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div>
              <strong>Contrato de Compra e Venda</strong>
              <p>Formaliza a aquisição do veículo e a sua legalização em Portugal</p>
            </div>
          </li>
        </ul>
      </div>

      <div class="izp-info-card izp-reveal" style="--delay:.1s">
        <div class="izp-info-card__icon">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#92642D" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        </div>
        <h3 class="izp-info-card__title">Modelo de Pagamento</h3>
        <p class="izp-info-card__desc">Pagamentos simples e seguros, divididos em etapas claras e transparentes.</p>

        <div class="izp-payment-cards">
          <div class="izp-payment-card">
            <div class="izp-payment-card__label">Serviço Izzycar</div>
            <div class="izp-payment-card__steps">
              <div class="izp-payment-step">
                <span class="izp-payment-step__pct">{{ $initPay }}</span>
                <span class="izp-payment-step__when">Na assinatura do contrato</span>
              </div>
              <div class="izp-payment-step__divider">+</div>
              <div class="izp-payment-step">
                <span class="izp-payment-step__pct">{{ $finalPay }}</span>
                <span class="izp-payment-step__when">Na entrega do veículo</span>
              </div>
            </div>
          </div>
          <div class="izp-payment-card izp-payment-card--secondary">
            <div class="izp-payment-card__label">Veículo + ISV</div>
            <p class="izp-payment-card__note">Pagamento directo ao stand e ao Estado por transferência bancária</p>
          </div>
        </div>
      </div>

    </div>
  </section>

  {{-- ── FINAL CTA ── --}}
  @if($canAccept)
  <section class="izp-cta-section izp-reveal">
    <div class="izp-cta">
      <h2 class="izp-cta__title">Pronto para Avançar?</h2>
      <p class="izp-cta__sub">A nossa equipa está disponível para responder a todas as suas questões.</p>
      <div class="izp-cta__contacts">
        @if($phone)
        <a href="tel:{{ $phone }}" class="izp-cta__contact">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/></svg>
          {{ $phone }}
        </a>
        @endif
        @if($email)
        <a href="mailto:{{ $email }}" class="izp-cta__contact">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          {{ $email }}
        </a>
        @endif
      </div>
      <button class="izp-accept-btn izp-accept-btn--large" onclick="openModal()">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        Aceitar Esta Cotação
      </button>
    </div>
  </section>
  @endif

</div>{{-- /izp-page --}}

{{-- ══════════════════════════════════════════════
     ACCEPT MODAL
══════════════════════════════════════════════ --}}
@if($canAccept)
<div class="izp-modal-backdrop" id="modalBackdrop" onclick="closeModal()"></div>
<div class="izp-modal" id="acceptModal" role="dialog" aria-labelledby="modalTitle">
  <div class="izp-modal__card">

    <div class="izp-modal__header">
      <div>
        <h2 class="izp-modal__title" id="modalTitle">Confirmar Aceitação</h2>
        <p class="izp-modal__sub">{{ $proposal->brand }} {{ $proposal->model }} · {{ $proposal->version }}</p>
      </div>
      <button class="izp-modal__close" onclick="closeModal()" aria-label="Fechar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>

    <div class="izp-modal__body">
      <div class="izp-modal__info">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#3b5bdb" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        <span>Ao aceitar confirma que leu e concordou com todos os termos desta cotação.</span>
      </div>

      <form id="acceptForm" action="{{ route('proposals.accept', $proposal->proposal_code) }}" method="POST">
        @csrf

        @php
          $missingFields = [];
          if(!$client->phone || !$client->email || !$client->address ||
             !$client->postal_code || !$client->city || !$client->vat_number ||
             !$client->identification_number || !$client->validate_identification_number) {
            $missingFields = true;
          }
        @endphp

        @if($client->phone == null || $client->phone == '')
        <div class="izp-modal__field">
          <label class="izp-modal__label">Telemóvel</label>
          <input type="tel" name="phone" class="izp-modal__input" placeholder="9XX XXX XXX" required>
        </div>
        @endif

        @if($client->email == null || $client->email == '')
        <div class="izp-modal__field">
          <label class="izp-modal__label">Email</label>
          <input type="email" name="email" class="izp-modal__input" placeholder="email@exemplo.com" required>
        </div>
        @endif

        @if($client->address == null || $client->address == '')
        <div class="izp-modal__field">
          <label class="izp-modal__label">Morada</label>
          <input type="text" name="address" class="izp-modal__input" placeholder="Rua, nº, andar" required>
        </div>
        @endif

        @if($client->postal_code == null || $client->postal_code == '')
        <div class="izp-modal__field">
          <label class="izp-modal__label">Código Postal</label>
          <input type="text" name="postal_code" class="izp-modal__input" placeholder="0000-000" required>
        </div>
        @endif

        @if($client->city == null || $client->city == '')
        <div class="izp-modal__field">
          <label class="izp-modal__label">Cidade</label>
          <input type="text" name="city" class="izp-modal__input" placeholder="Cidade" required>
        </div>
        @endif

        @if($client->vat_number == null || $client->vat_number == '')
        <div class="izp-modal__field">
          <label class="izp-modal__label">NIF</label>
          <input type="text" name="vat_number" class="izp-modal__input" placeholder="000 000 000" required>
        </div>
        @endif

        @if($client->identification_number == null || $client->identification_number == '')
        <div class="izp-modal__field">
          <label class="izp-modal__label">Nº Cartão de Cidadão</label>
          <input type="text" name="identification_number" class="izp-modal__input" placeholder="00000000 0 ZZ0" required>
        </div>
        @endif

        @if(!$client->validate_identification_number)
        <div class="izp-modal__field">
          <label class="izp-modal__label">Validade do Cartão de Cidadão</label>
          <input type="date" name="validate_identification_number" class="izp-modal__input" required>
        </div>
        @endif

        <div class="izp-modal__summary">
          <div class="izp-modal__summary-row">
            <span>{{ $proposal->brand }} {{ $proposal->model }}</span>
            <span>{{ number_format($proposal->proposed_car_value, 0, ',', '.') }} €</span>
          </div>
          <div class="izp-modal__summary-row">
            <span>Impostos (ISV)</span>
            <span>{{ number_format($proposal->isv_cost, 0, ',', '.') }} €</span>
          </div>
          <div class="izp-modal__summary-row">
            <span>Serviço Izzycar</span>
            <span>{{ number_format($serviceCost, 0, ',', '.') }} €</span>
          </div>
          <div class="izp-modal__summary-row izp-modal__summary-row--total">
            <span>Total Chave na Mão</span>
            <span>{{ number_format($totalCost, 0, ',', '.') }} €</span>
          </div>
        </div>

        <button type="submit" class="izp-modal__submit" id="modalSubmit">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
          Confirmar Aceitação
        </button>
      </form>
    </div>
  </div>
</div>
@endif

@endsection

@push('scripts')
<script>
/* Outras opções: pedir cotação (email automático à equipa, o cliente só clica). */
document.querySelectorAll('[data-alt-quote]').forEach(button => {
  button.addEventListener('click', async () => {
    const feedback = document.querySelector('[data-alt-feedback]');
    button.disabled = true;
    button.textContent = 'A enviar…';
    try {
      const response = await fetch(button.dataset.url, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': button.dataset.token },
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || !data.success) throw new Error(data.message || 'Não foi possível enviar o pedido. Tente novamente.');
      const done = document.createElement('span');
      done.className = 'izp-alt__requested';
      done.textContent = '✓ Cotação pedida';
      button.replaceWith(done);
      feedback.classList.remove('is-error');
      feedback.textContent = 'Recebemos o seu pedido — vamos preparar a cotação e entramos em contacto consigo.';
      feedback.hidden = false;
    } catch (error) {
      button.disabled = false;
      button.textContent = 'Pedir cotação';
      feedback.classList.add('is-error');
      feedback.textContent = error.message;
      feedback.hidden = false;
    }
  });
});

/* ── Modal ── */
function openModal() {
  document.getElementById('modalBackdrop').classList.add('is-open');
  document.getElementById('acceptModal').classList.add('is-open');
  document.body.style.overflow = 'hidden';
}
function closeModal() {
  document.getElementById('modalBackdrop').classList.remove('is-open');
  document.getElementById('acceptModal').classList.remove('is-open');
  document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });

/* ── Form submit lock ── */
const form = document.getElementById('acceptForm');
if(form) {
  form.addEventListener('submit', function() {
    const btn = document.getElementById('modalSubmit');
    btn.disabled = true;
    btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin .8s linear infinite"><path d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" opacity=".25"/><path d="M21 12A9 9 0 003 12"/></svg> A enviar...';
  });
}

/* ── Floating bar: appears after scrolling past the hero ── */
const bar = document.getElementById('izBar');
const heroEl = document.querySelector('.izp-hero');
function updateBar() {
  const heroBottom = heroEl ? heroEl.getBoundingClientRect().bottom : 300;
  bar.classList.toggle('is-scrolled', heroBottom < 0);
}
window.addEventListener('scroll', updateBar, { passive: true });

/* ── Reveal on scroll ── */
const reveal = new IntersectionObserver((entries) => {
  entries.forEach(e => { if(e.isIntersecting) e.target.classList.add('is-visible'); });
}, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

document.querySelectorAll('.izp-reveal').forEach(el => reveal.observe(el));

/* ── Counter animation ── */
function animateCount(el) {
  const target = parseInt(el.dataset.count);
  if(!target) return;
  const duration = 1200;
  const start = performance.now();
  function update(now) {
    const elapsed = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - elapsed, 3);
    const val = Math.round(eased * target);
    el.textContent = val.toLocaleString('pt-PT') + ' €';
    if(elapsed < 1) requestAnimationFrame(update);
  }
  requestAnimationFrame(update);
}
const counterObs = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if(e.isIntersecting && e.target.dataset.count) {
      animateCount(e.target);
      counterObs.unobserve(e.target);
    }
  });
}, { threshold: 0.5 });
document.querySelectorAll('[data-count]').forEach(el => counterObs.observe(el));
</script>

<style>
/* ════════════════════════════════════════
   IZZYCAR PROPOSAL V4
   Self-contained — no Bootstrap dependency
════════════════════════════════════════ */
:root {
  --izp-brand:   #92642D;
  --izp-brand-d: #7a5224;
  --izp-black:   #0d0d0d;
  --izp-dark:    #111827;
  --izp-gray:    #6b7280;
  --izp-light:   #f9fafb;
  --izp-border:  #e5e7eb;
  --izp-white:   #ffffff;
  --izp-radius:  16px;
  --izp-shadow:  0 2px 12px rgba(0,0,0,.07), 0 1px 3px rgba(0,0,0,.05);
  --izp-shadow-md: 0 8px 32px rgba(0,0,0,.12);
}

@keyframes fadeUp   { from { opacity:0; transform:translateY(28px); } to { opacity:1; transform:none; } }
@keyframes fadeIn   { from { opacity:0; } to { opacity:1; } }
@keyframes spin     { to { transform:rotate(360deg); } }
@keyframes pulse-brand { 0%,100%{ box-shadow:0 0 0 0 rgba(146,100,45,.3); } 50%{ box-shadow:0 0 0 10px rgba(146,100,45,0); } }

/* ── Sticky bar (bottom floating, appears after hero) ── */
.izp-bar {
  position: fixed; bottom: 1.5rem; left:50%; transform:translateX(-50%) translateY(120%);
  z-index: 1050; max-width:680px; width:calc(100% - 2rem);
  background: rgba(13,13,13,.92);
  backdrop-filter: saturate(180%) blur(16px);
  -webkit-backdrop-filter: saturate(180%) blur(16px);
  border:1px solid rgba(255,255,255,.1);
  border-radius:16px;
  box-shadow:0 16px 48px rgba(0,0,0,.35);
  transition: transform .4s cubic-bezier(0.34,1.56,0.64,1), opacity .3s;
  opacity:0;
}
.izp-bar.is-scrolled { transform:translateX(-50%) translateY(0); opacity:1; }
.izp-bar__inner {
  display: flex; align-items: center; gap: 1rem;
  padding: .75rem 1rem;
}
.izp-bar__logo { display:flex; align-items:center; gap:.45rem; color:#fff; font-weight:700; font-size:.85rem; flex-shrink:0; }
.izp-bar__vehicle { flex:1; color:rgba(255,255,255,.65); font-size:.78rem; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.izp-bar__vehicle strong { color:#fff; }
.izp-bar__cta {
  flex-shrink:0; padding:.5rem 1.1rem; border-radius:10px;
  background: var(--izp-brand); color:#fff; font-size:.8rem; font-weight:600;
  border:none; cursor:pointer; transition: background .2s, transform .15s;
}
.izp-bar__cta:hover { background: var(--izp-brand-d); transform:scale(1.03); }
.izp-bar__accepted { flex-shrink:0; display:flex; align-items:center; gap:.4rem; color:#4ade80; font-size:.78rem; font-weight:600; }

/* ── Hero ── */
.izp-hero {
  position: relative; min-height: 65vh;
  display:flex; align-items:center; justify-content:center;
  overflow:hidden; padding: 100px 1.5rem 3rem;
}
.izp-hero__bg {
  position:absolute; inset:0;
  background-size:cover; background-position:center;
  filter: blur(3px) brightness(.5) saturate(1.2);
  transform: scale(1.05);
}
.izp-hero__overlay {
  position:absolute; inset:0;
  background: linear-gradient(to bottom, rgba(0,0,0,.3) 0%, rgba(13,13,13,.85) 100%);
}
.izp-hero__content {
  position:relative; text-align:center; max-width:700px; width:100%;
  animation: fadeUp .8s ease-out both;
}
.izp-hero__badge {
  display:inline-flex; align-items:center; gap:.5rem;
  background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.2);
  color:rgba(255,255,255,.9); font-size:.78rem; font-weight:500;
  padding:.4rem 1rem; border-radius:100px; margin-bottom:1.5rem;
  backdrop-filter:blur(8px);
}
.izp-hero__brand {
  font-size: clamp(2.2rem, 6vw, 4rem); font-weight:800;
  color:#fff; line-height:1.1; margin-bottom:.5rem; letter-spacing:-.02em;
}
.izp-hero__version {
  font-size: clamp(.9rem, 2vw, 1.15rem);
  color:rgba(255,255,255,.6); margin-bottom:2rem;
}
.izp-hero__price-wrap { margin-bottom:2rem; }
.izp-hero__price-label { color:rgba(255,255,255,.5); font-size:.8rem; font-weight:500; text-transform:uppercase; letter-spacing:.08em; margin-bottom:.3rem; }
.izp-hero__price {
  font-size: clamp(2rem,5vw,3.2rem); font-weight:800; color:#fff;
  letter-spacing:-.02em; line-height:1;
}
.izp-hero__cta {
  display:inline-flex; align-items:center; gap:.6rem;
  padding:.9rem 2.2rem; border-radius:12px;
  background: var(--izp-brand); color:#fff; font-size:1rem; font-weight:700;
  border:none; cursor:pointer; transition: background .2s, transform .15s, box-shadow .2s;
  animation: pulse-brand 2.5s ease-in-out 1.5s infinite;
}
.izp-hero__cta:hover { background: var(--izp-brand-d); transform:translateY(-2px); box-shadow:0 8px 24px rgba(146,100,45,.4); }
.izp-hero__accepted-badge {
  display:inline-flex; align-items:center; gap:.5rem;
  background:rgba(74,222,128,.15); border:1px solid rgba(74,222,128,.3);
  color:#4ade80; padding:.7rem 1.4rem; border-radius:12px; font-weight:600;
}
.izp-hero__scroll {
  position:absolute; bottom:2rem; left:50%; transform:translateX(-50%);
  animation: fadeUp 1s ease-out .8s both;
}

/* ── Page wrapper ── */
.izp-page {
  background: var(--izp-light); position:relative;
}

/* ── Alert ── */
.izp-alert {
  display:flex; align-items:center; gap:.75rem;
  max-width:1200px; margin:1.5rem auto 0; padding:1rem 1.5rem;
  border-radius:12px; font-size:.9rem;
}
.izp-alert--success { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
.izp-alert--error   { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }

/* ── Sections ── */
.izp-section {
  max-width:1200px; margin:0 auto; padding: 5rem 1.5rem;
}
.izp-section--dark {
  max-width:100%; background: #111111;
  padding: 5rem 1.5rem;
}
.izp-section--dark .izp-section {
  max-width:1200px; margin:0 auto; padding:0;
}

.izp-section-head {
  display:flex; align-items:flex-start; gap:1rem; margin-bottom:2.5rem;
}
.izp-section-head--light .izp-section-title,
.izp-section-title--light { color:#fff; }
.izp-section-head--light .izp-section-sub,
.izp-section-sub--light { color:rgba(255,255,255,.5); }

.izp-section-head__icon {
  width:48px; height:48px; border-radius:14px;
  background:#fff; border:1px solid var(--izp-border);
  display:flex; align-items:center; justify-content:center; flex-shrink:0;
  color: var(--izp-brand);
}
.izp-section-head__icon--light {
  background:rgba(255,255,255,.1); border-color:rgba(255,255,255,.12); color:#fff;
}
.izp-section-title { font-size:1.6rem; font-weight:800; color: var(--izp-dark); margin:0 0 .25rem; }
.izp-section-sub   { color: var(--izp-gray); font-size:.9rem; margin:0; }

/* ── Vehicle grid ── */
.izp-vehicle-grid {
  display:grid; gap:2rem;
  grid-template-columns: 1fr;
}
@media(min-width:1024px) {
  .izp-vehicle-grid { grid-template-columns: 1fr 1fr; }
}

/* ── Image ── */
.izp-img-wrap {
  position:relative; border-radius: var(--izp-radius); overflow:hidden;
  background:#000; aspect-ratio:16/10; margin-bottom:1.25rem;
}
.izp-img {
  width:100%; height:100%; object-fit:cover; display:block;
  transition:transform .4s ease;
}
.izp-img-wrap:hover .izp-img { transform:scale(1.03); }
.izp-img-link {
  position:absolute; bottom:1rem; right:1rem;
  display:inline-flex; align-items:center; gap:.4rem;
  background:rgba(0,0,0,.7); backdrop-filter:blur(8px);
  color:#fff; font-size:.75rem; font-weight:600;
  padding:.45rem .9rem; border-radius:9px; text-decoration:none;
  transition:background .2s;
}
.izp-img-link:hover { background:rgba(0,0,0,.9); color:#fff; }

/* ── Specs ── */
.izp-specs { display:grid; grid-template-columns:1fr 1fr; gap:.75rem; }
.izp-spec {
  display:flex; align-items:center; gap:.75rem;
  background:#fff; border:1px solid var(--izp-border);
  border-radius:12px; padding:.9rem 1rem;
  transition:box-shadow .2s;
}
.izp-spec:hover { box-shadow: var(--izp-shadow); }
.izp-spec__icon { color: var(--izp-brand); flex-shrink:0; }
.izp-spec__label { font-size:.7rem; color: var(--izp-gray); font-weight:500; text-transform:uppercase; letter-spacing:.05em; }
.izp-spec__value { font-size:.9rem; font-weight:700; color: var(--izp-dark); margin-top:.15rem; }

/* ── Costs ── */
.izp-costs {
  background:#fff; border:1px solid var(--izp-border);
  border-radius: var(--izp-radius); padding:2rem;
  box-shadow: var(--izp-shadow);
  height:100%;
}
.izp-costs__header { margin-bottom:1.5rem; }
.izp-costs__title { font-size:1.15rem; font-weight:800; color: var(--izp-dark); margin:0 0 .25rem; }
.izp-costs__sub   { font-size:.8rem; color: var(--izp-gray); margin:0; }

.izp-costs__list { display:flex; flex-direction:column; gap:1rem; margin-bottom:1.5rem; }
.izp-cost-row {
  display:flex; align-items:center; justify-content:space-between; gap:1rem;
  padding:.75rem 1rem; border-radius:12px;
  background: var(--izp-light); border:1px solid transparent;
  transition:border-color .2s, box-shadow .2s;
}
.izp-cost-row:hover { border-color:var(--izp-border); box-shadow:var(--izp-shadow); }
.izp-cost-row--service { background:#faf5ec; }
.izp-cost-row__left { display:flex; align-items:center; gap:.75rem; min-width:0; }
.izp-cost-row__icon {
  width:36px; height:36px; border-radius:10px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
}
.izp-cost-row__name  { font-size:.85rem; font-weight:600; color: var(--izp-dark); }
.izp-cost-row__hint  { font-size:.72rem; color: var(--izp-gray); margin-top:.1rem; }
.izp-cost-row__value { font-size:1rem; font-weight:800; color: var(--izp-dark); white-space:nowrap; }

.izp-costs__total-wrap {
  padding:1.25rem; border-radius:12px;
  background: linear-gradient(135deg, #B59151 0%, var(--izp-brand) 100%);
  margin-bottom:1.25rem;
  display:flex; align-items:center; justify-content:space-between;
  box-shadow: 0 4px 16px rgba(146,100,45,.35);
}
.izp-costs__total-label { font-size:.8rem; font-weight:500; color:rgba(255,255,255,.75); }
.izp-costs__total { font-size:1.6rem; font-weight:800; color:#fff; text-shadow: 0 1px 4px rgba(0,0,0,.25); }

.izp-iuc-note {
  display:flex; gap:.6rem; align-items:flex-start;
  background:#fafafa; border:1px solid #e5e7eb; border-radius:10px;
  padding:.9rem 1rem; margin-bottom:1.25rem;
  font-size:.8rem; color:#6b7280; line-height:1.5;
}
.izp-iuc-note svg { flex-shrink:0; margin-top:2px; color:#9ca3af; }
.izp-iuc-note strong { color:#374151; }

.izp-business-box {
  background:linear-gradient(135deg,#f0fdf4,#dcfce7);
  border:1px solid #86efac; border-radius:12px;
  padding:1rem 1.25rem; margin-bottom:1.25rem;
  display:flex; align-items:center; gap:1rem; flex-wrap:wrap;
}
.izp-business-box__badge {
  display:inline-flex; align-items:center; gap:.4rem;
  background:#fff; border:1px solid #86efac;
  color:#166534; font-size:.72rem; font-weight:700;
  padding:.3rem .7rem; border-radius:100px; white-space:nowrap;
}
.izp-business-box__value { font-size:1.3rem; font-weight:800; color:#166534; }
.izp-business-box__label { font-size:.72rem; color:#15803d; }

.izp-accept-btn {
  width:100%; padding:1rem; border-radius:12px;
  background: var(--izp-brand); color:#fff;
  font-size:.95rem; font-weight:700;
  border:none; cursor:pointer;
  display:flex; align-items:center; justify-content:center; gap:.6rem;
  transition: background .2s, transform .15s, box-shadow .2s;
}
.izp-accept-btn:hover { background: var(--izp-brand-d); transform:translateY(-1px); box-shadow:0 6px 20px rgba(146,100,45,.35); }
.izp-accept-btn--large { display:inline-flex; padding:1.1rem 2.5rem; width:auto; font-size:1.05rem; margin-top:1.5rem; }
.izp-accepted-pill {
  display:flex; align-items:center; justify-content:center; gap:.5rem;
  padding:1rem; border-radius:12px;
  background:#dcfce7; border:1px solid #86efac;
  color:#166534; font-weight:600; font-size:.9rem;
}

/* ── Equipment ── */
.izp-equipment { display:flex; flex-direction:column; gap:1.5rem; }
.izp-eq-group {
  background:#fff; border:1px solid var(--izp-border);
  border-radius: var(--izp-radius); padding:1.5rem;
}
.izp-eq-group__title {
  display:flex; align-items:center; gap:.6rem;
  font-size:.85rem; font-weight:700; color: var(--izp-dark);
  text-transform:uppercase; letter-spacing:.06em; margin:0 0 1rem;
}
.izp-eq-group__dot {
  width:8px; height:8px; border-radius:50%; background: var(--izp-brand); flex-shrink:0;
}
.izp-eq-grid {
  display:grid; grid-template-columns:repeat(auto-fill, minmax(200px,1fr)); gap:.5rem;
}
.izp-eq-item {
  display:flex; align-items:center; gap:.5rem;
  font-size:.82rem; color:#374151; padding:.35rem 0;
}

/* ── Outras opções ── */
.izp-alt-grid {
  display:grid; grid-template-columns:repeat(auto-fill, minmax(260px,1fr)); gap:1rem;
}
.izp-alt {
  display:flex; gap:.9rem; background:var(--izp-white); border:1px solid var(--izp-border);
  border-radius:12px; padding:.75rem; box-shadow:var(--izp-shadow);
}
.izp-alt__photo {
  width:96px; height:72px; flex-shrink:0; border-radius:8px;
  background:var(--izp-light) center / cover no-repeat;
  display:flex; align-items:center; justify-content:center; color:#c4c8cf;
}
.izp-alt__body { min-width:0; display:flex; flex-direction:column; gap:.15rem; }
.izp-alt__title { font-weight:700; font-size:.92rem; color:var(--izp-dark); line-height:1.25; }
.izp-alt__version { font-size:.78rem; color:var(--izp-gray); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.izp-alt__specs { font-size:.78rem; color:var(--izp-gray); display:flex; gap:.6rem; }
.izp-alt__price { font-weight:800; color:var(--izp-brand); font-size:.98rem; margin-top:.1rem; }
.izp-alt__actions { display:flex; flex-wrap:wrap; gap:.75rem; margin-top:.25rem; align-items:center; }
.izp-alt__link { font-size:.78rem; font-weight:600; color:var(--izp-dark); text-decoration:none; display:inline-flex; align-items:center; gap:.2rem; }
.izp-alt__link:hover { color:var(--izp-brand); }
.izp-alt__quote {
  font-size:.75rem; font-weight:700; color:var(--izp-brand); text-decoration:none;
  border:1px solid var(--izp-brand); border-radius:999px; padding:.15rem .6rem;
}
.izp-alt__quote { background:transparent; cursor:pointer; font-family:inherit; }
.izp-alt__quote:hover { background:var(--izp-brand); color:var(--izp-white); }
.izp-alt__quote[disabled] { opacity:.6; cursor:wait; }
.izp-alt__requested { font-size:.75rem; font-weight:700; color:#15803d; }
#outras-opcoes .izp-alt-feedback {
  margin-top:.75rem; font-size:.88rem; font-weight:600; color:#15803d;
  background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:.7rem .9rem;
}
#outras-opcoes .izp-alt-feedback.is-error { color:#b91c1c; background:#fef2f2; border-color:#fecaca; }
.izp-alt-note {
  display:flex; gap:.5rem; align-items:flex-start; margin-top:1rem;
  font-size:.82rem; color:var(--izp-gray); background:var(--izp-light);
  border:1px solid var(--izp-border); border-radius:10px; padding:.75rem .9rem;
}
.izp-alt-note svg { flex-shrink:0; margin-top:.1rem; color:var(--izp-brand); }

/* ── Timeline ── */
.izp-timeline {
  max-width:1200px; margin:0 auto;
  display:flex; flex-direction:column; gap:0;
}
.izp-step {
  display:flex; gap:1.5rem; position:relative;
  animation-delay: var(--delay,0s);
}
.izp-step__connector {
  position:absolute; left:20px; top:44px; bottom:-20px;
  width:2px; background:rgba(255,255,255,.15);
}
.izp-step__connector--last { display:none; }
.izp-step__num {
  width:40px; height:40px; border-radius:12px; flex-shrink:0;
  background: var(--izp-brand); color:#fff;
  font-size:.8rem; font-weight:800;
  display:flex; align-items:center; justify-content:center;
  position:relative; z-index:1; margin-top:.2rem;
  box-shadow:0 0 0 4px rgba(146,100,45,.2);
}
.izp-step__body { padding-bottom:2.5rem; flex:1; }
.izp-step__top { display:flex; align-items:center; gap:1rem; margin-bottom:.4rem; }
.izp-step__title { font-size:1.05rem; font-weight:700; color:#fff; }
.izp-step__days {
  font-size:.72rem; font-weight:600;
  background:rgba(255,255,255,.1); color:rgba(255,255,255,.7);
  padding:.25rem .65rem; border-radius:100px;
}
.izp-step__desc { font-size:.85rem; color:rgba(255,255,255,.55); line-height:1.6; margin:0; }

.izp-timeline-note {
  display:flex; align-items:center; gap:.5rem;
  color:rgba(255,255,255,.35); font-size:.78rem;
  max-width:1200px; margin:1rem auto 0; padding:0 1.5rem;
}
@media(min-width:768px) {
  .izp-timeline { flex-direction:row; flex-wrap:nowrap; gap:0; }
  .izp-step { flex-direction:column; flex:1; gap:.75rem; }
  .izp-step__connector {
    top:20px; left:44px; right:-20px; bottom:auto; height:2px; width:auto;
  }
  .izp-step__body { padding-bottom:0; }
  .izp-step__top { flex-direction:column; align-items:flex-start; gap:.25rem; }
}

/* ── Contracts & Payment ── */
.izp-two-col {
  display:grid; gap:1.5rem; grid-template-columns:1fr;
}
@media(min-width:768px) { .izp-two-col { grid-template-columns:1fr 1fr; } }

.izp-info-card {
  background:#fff; border:1px solid var(--izp-border);
  border-radius: var(--izp-radius); padding:2rem;
  box-shadow: var(--izp-shadow);
  animation-delay: var(--delay,0s);
}
.izp-info-card__icon {
  width:52px; height:52px; border-radius:14px;
  background:#faf5ec; border:1px solid #ead9b8;
  display:flex; align-items:center; justify-content:center; margin-bottom:1.25rem;
}
.izp-info-card__title { font-size:1.1rem; font-weight:800; color: var(--izp-dark); margin:0 0 .5rem; }
.izp-info-card__desc  { font-size:.85rem; color: var(--izp-gray); margin:0 0 1.25rem; line-height:1.6; }

.izp-contract-list { list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:.9rem; }
.izp-contract-list li { display:flex; gap:.9rem; }
.izp-contract-list__bullet {
  width:22px; height:22px; border-radius:7px; flex-shrink:0;
  background: var(--izp-brand); color:#fff;
  display:flex; align-items:center; justify-content:center; margin-top:.1rem;
}
.izp-contract-list strong { font-size:.88rem; color: var(--izp-dark); display:block; margin-bottom:.2rem; }
.izp-contract-list p { font-size:.8rem; color: var(--izp-gray); margin:0; line-height:1.5; }

.izp-payment-cards { display:flex; flex-direction:column; gap:.75rem; }
.izp-payment-card {
  background: var(--izp-light); border:1px solid var(--izp-border);
  border-radius:12px; padding:1rem 1.25rem;
}
.izp-payment-card--secondary { background:#f8f9fa; }
.izp-payment-card__label { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color: var(--izp-brand); margin-bottom:.6rem; }
.izp-payment-card__steps { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; }
.izp-payment-step { display:flex; flex-direction:column; }
.izp-payment-step__pct  { font-size:1.3rem; font-weight:800; color: var(--izp-dark); }
.izp-payment-step__when { font-size:.75rem; color: var(--izp-gray); }
.izp-payment-step__divider { font-size:1rem; color: var(--izp-gray); font-weight:300; }
.izp-payment-card__note { font-size:.82rem; color: var(--izp-gray); margin:0; line-height:1.5; }

/* ── Final CTA ── */
.izp-cta-section { padding:4rem 1.5rem; }
.izp-cta {
  max-width:640px; margin:0 auto; text-align:center;
  background:#fff; border:1px solid var(--izp-border);
  border-radius:24px; padding:3rem 2rem;
  box-shadow: var(--izp-shadow-md);
}
.izp-cta__title { font-size:1.8rem; font-weight:800; color: var(--izp-dark); margin:0 0 .5rem; }
.izp-cta__sub   { font-size:.9rem; color: var(--izp-gray); margin:0 0 1.5rem; }
.izp-cta__contacts { display:flex; gap:.75rem; justify-content:center; flex-wrap:wrap; margin-bottom:.5rem; }
.izp-cta__contact {
  display:inline-flex; align-items:center; gap:.5rem;
  padding:.65rem 1.2rem; border-radius:10px;
  background: var(--izp-light); border:1px solid var(--izp-border);
  color: var(--izp-dark); font-size:.85rem; font-weight:600; text-decoration:none;
  transition:background .2s, border-color .2s;
}
.izp-cta__contact:hover { background:#e9e9ea; border-color:#ccc; color: var(--izp-dark); }

/* ── Modal ── */
.izp-modal-backdrop {
  position:fixed; inset:0; background:rgba(0,0,0,.6);
  backdrop-filter:blur(4px); z-index:2000;
  opacity:0; pointer-events:none;
  transition:opacity .25s;
}
.izp-modal-backdrop.is-open { opacity:1; pointer-events:all; }

.izp-modal {
  position:fixed; inset:0; z-index:2001;
  display:flex; align-items:center; justify-content:center;
  padding:1rem; pointer-events:none;
  opacity:0; transform:translateY(20px) scale(.97);
  transition:opacity .25s, transform .25s;
}
.izp-modal.is-open { opacity:1; transform:none; pointer-events:all; }

.izp-modal__card {
  background:#fff; border-radius:20px; width:100%; max-width:480px;
  box-shadow:0 24px 64px rgba(0,0,0,.25);
  overflow:hidden; max-height:90vh; display:flex; flex-direction:column;
}
.izp-modal__header {
  display:flex; align-items:flex-start; justify-content:space-between; gap:1rem;
  padding:1.5rem 1.75rem 1.25rem;
  border-bottom:1px solid var(--izp-border);
}
.izp-modal__title { font-size:1.2rem; font-weight:800; color: var(--izp-dark); margin:0 0 .2rem; }
.izp-modal__sub   { font-size:.8rem; color: var(--izp-gray); margin:0; }
.izp-modal__close {
  width:34px; height:34px; border-radius:9px; border:1px solid var(--izp-border);
  background:transparent; color: var(--izp-gray); cursor:pointer; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  transition:background .2s, color .2s;
}
.izp-modal__close:hover { background: var(--izp-light); color: var(--izp-dark); }

.izp-modal__body { padding:1.5rem 1.75rem; overflow-y:auto; }

.izp-modal__info {
  display:flex; align-items:flex-start; gap:.6rem;
  background:#eff6ff; border:1px solid #bfdbfe;
  border-radius:10px; padding:.75rem 1rem;
  font-size:.8rem; color:#1e40af; line-height:1.5; margin-bottom:1.25rem;
}
.izp-modal__field { margin-bottom:1rem; }
.izp-modal__label { display:block; font-size:.75rem; font-weight:600; color:#374151; text-transform:uppercase; letter-spacing:.05em; margin-bottom:.4rem; }
.izp-modal__input {
  width:100%; padding:.7rem 1rem; border-radius:10px;
  border:1.5px solid var(--izp-border); background:#fff;
  font-size:.9rem; color: var(--izp-dark); outline:none;
  transition:border-color .2s, box-shadow .2s;
}
.izp-modal__input:focus { border-color: var(--izp-brand); box-shadow:0 0 0 3px rgba(146,100,45,.1); }

.izp-modal__summary {
  background: var(--izp-light); border:1px solid var(--izp-border);
  border-radius:12px; padding:1rem 1.25rem; margin:1.25rem 0;
  display:flex; flex-direction:column; gap:.5rem;
}
.izp-modal__summary-row {
  display:flex; justify-content:space-between;
  font-size:.83rem; color: var(--izp-gray);
}
.izp-modal__summary-row--total {
  font-size:.95rem; font-weight:800; color: var(--izp-dark);
  padding-top:.5rem; margin-top:.25rem;
  border-top:1px solid var(--izp-border);
}

.izp-modal__submit {
  width:100%; padding:1rem; border-radius:12px;
  background: var(--izp-brand); color:#fff;
  font-size:.95rem; font-weight:700;
  border:none; cursor:pointer;
  display:flex; align-items:center; justify-content:center; gap:.6rem;
  transition:background .2s;
}
.izp-modal__submit:hover:not(:disabled) { background: var(--izp-brand-d); }
.izp-modal__submit:disabled { opacity:.7; cursor:not-allowed; }

/* ── Reveal animation ── */
.izp-reveal { opacity:0; transform:translateY(24px); transition:opacity .55s ease, transform .55s ease; }
.izp-reveal.is-visible { opacity:1; transform:none; }
</style>
@endpush
