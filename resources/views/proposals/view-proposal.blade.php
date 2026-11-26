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

{{-- Cotação pública (ProposalController@detail, inalterado), sobre o design system (layouts.iz, classes iz-*;
     as poucas classes próprias estão em izzy.css com o prefixo iz-quote-, JS em public/js/izzy-quote.js).
     Mantém noindex, o header do site e nenhum rodapé. O formulário de aceitação é um <dialog> (com JS) e,
     sem JS, aparece no fim da página; os botões "Aceitar" são âncoras para ele. --}}
@extends('layouts.iz')
<?php $no_footer = true; ?>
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
@php
  $vehicleName = trim($proposal->brand . ' ' . $proposal->model);
  $total = number_format($totalCost, 0, ',', '.') . ' €';
  $eur = fn ($value) => number_format($value, 0, ',', '.') . ' €';
  $steps = [
    ['title'=>'Aprovação',      'desc'=>'Análise da cotação e confirmação de disponibilidade do veículo no stand',              'days'=>'~3 dias'],
    ['title'=>'Pagamento',       'desc'=>'Processamento seguro do pagamento e aquisição formal do veículo',                     'days'=>'~4 dias'],
    ['title'=>'Transporte',      'desc'=>'Transporte seguro e segurado do veículo desde o país de origem até Portugal',          'days'=>'21 dias úteis'],
    ['title'=>'Legalização ISV', 'desc'=>'Inspeção técnica, cálculo e pagamento do Imposto Sobre Veículos (ISV)',                'days'=>'~3 dias'],
    ['title'=>'Entrega',         'desc'=>'Emissão de matrícula portuguesa, documentação final e entrega do veículo',            'days'=>null],
  ];
  $isRejected = !$isAccepted && !$canAccept;
@endphp

{{-- Cabeçalho --}}
<x-iz.section tone="soft" class="iz-quote-hero" data-quote-hero>
  @if(session('success'))
    <div class="iz-page-alert iz-page-alert--ok" role="status">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="iz-page-alert iz-page-alert--error" role="alert">{{ session('error') }}</div>
  @endif

  <div class="iz-quote-hero__grid">
    <x-iz.heading as="h1" class="iz-quote-hero__head"
      :eyebrow="'Cotação Personalizada · ' . $proposal->proposal_code . ' · ' . $client->name"
      :title="$vehicleName" :subtitle="$proposal->version" />

    <div class="iz-quote-hero__aside">
      <div class="iz-quote-total">
        <p class="iz-quote-total__label">Total Chave na Mão</p>
        <p class="iz-quote-total__value">{{ $total }}</p>
      </div>

      @if($canAccept)
        <x-iz.button href="#acceptModal" icon="arrow-right" data-quote-open>Aceitar Esta Cotação</x-iz.button>
      @elseif($isAccepted)
        <p class="iz-quote-state"><x-iz.icon name="check" size="20" />Cotação Aceite — Em Processamento</p>
      @else
        <div class="iz-quote-closed">
          <p>Esta cotação já não pode ser aceite online. Fale com a nossa equipa para a rever ou pedir uma nova.</p>
          @if($phone || $email)
          <div class="iz-actions">
            @if($phone)<x-iz.button :href="'tel:' . $phone" variant="secondary"><x-iz.icon name="phone" size="20" />{{ $phone }}</x-iz.button>@endif
            @if($email)<x-iz.button :href="'mailto:' . $email" variant="secondary"><x-iz.icon name="mail" size="20" />{{ $email }}</x-iz.button>@endif
          </div>
          @endif
        </div>
      @endif
    </div>
  </div>
</x-iz.section>

{{-- Viatura e custos --}}
<x-iz.section>
  <div class="iz-quote-vehicle">
    <div class="iz-quote-vehicle__main">
      @if($proposal->images)
      <figure class="iz-quote-photo">
        <img src="{{ asset('storage/' . $proposal->images) }}"
             onerror="this.src='{{ asset('img/logo-simples.png') }}';"
             alt="{{ $vehicleName }}" width="960" height="600" decoding="async">
      </figure>
      @if($proposal->url)
      <x-iz.link-arrow :href="$proposal->url" target="_blank" rel="noopener nofollow" class="iz-quote-photo__link">Ver Anúncio Original</x-iz.link-arrow>
      @endif
      @endif

      <dl class="iz-quote-specs">
        <div><dt>Ano</dt><dd>{{ $proposal->proposed_car_year_month }}</dd></div>
        <div><dt>Combustível</dt><dd>{{ $proposal->fuel }}</dd></div>
        <div><dt>Quilómetros</dt><dd>{{ number_format($proposal->proposed_car_mileage, 0, ',', '.') }} km</dd></div>
        @if($caixa)<div><dt>Transmissão</dt><dd>{{ $caixa }}</dd></div>@endif
        @if($potencia)<div><dt>Potência</dt><dd>{{ $potencia }}</dd></div>@endif
        @if($proposal->fuel !== 'Elétrico' && $proposal->engine_capacity)<div><dt>Cilindrada</dt><dd>{{ $proposal->engine_capacity }} cc</dd></div>@endif
        @if($proposal->co2)<div><dt>CO₂</dt><dd>{{ $proposal->co2 }} g/km</dd></div>@endif
      </dl>
    </div>

    <section class="iz-quote-costs" aria-labelledby="iz-quote-costs-title">
      <h2 class="iz-h3" id="iz-quote-costs-title">Resumo de Custos</h2>
      <p class="iz-quote-costs__sub">Transparência total — sem surpresas</p>

      <dl class="iz-quote-rows">
        <div class="iz-quote-row">
          <dt>Preço do Veículo<span class="iz-quote-row__hint">Valor no país de origem</span></dt>
          <dd>{{ $eur($proposal->proposed_car_value) }}</dd>
        </div>
        <div class="iz-quote-row">
          <dt>ISV<span class="iz-quote-row__hint">Imposto sobre veículos</span></dt>
          <dd>{{ $eur($proposal->isv_cost) }}</dd>
        </div>
        <div class="iz-quote-row">
          <dt>Serviço Izzycar<span class="iz-quote-row__hint">Inspeção na origem · Transporte · IPO · IMT · Matrícula · Gestão</span></dt>
          <dd>{{ $eur($serviceCost) }}</dd>
        </div>
        <div class="iz-quote-row iz-quote-row--total">
          <dt>Total Chave na Mão</dt>
          <dd>{{ $total }}</dd>
        </div>
      </dl>

      <p class="iz-quote-note">
        <strong>Nota:</strong> O valor apresentado não inclui o IUC, uma vez que este é um imposto anual da responsabilidade do proprietário e é pago após a matrícula portuguesa, dentro do prazo legal.
        @if($proposal->iuc_cost > 0)
          Valor estimado: <strong>{{ number_format($proposal->iuc_cost, 0, ',', '.') }} €/ano</strong>.
        @endif
      </p>

      @if($isElectric)
      <div class="iz-quote-business">
        <p class="iz-quote-business__badge">Para Empresas</p>
        <p class="iz-quote-business__value">{{ $eur($totalNoVat) }}</p>
        <p class="iz-quote-business__label">Preço sem IVA (dedutível)</p>
      </div>
      @endif

      @if($canAccept)
        <x-iz.button href="#acceptModal" icon="arrow-right" data-quote-open>Aceitar Esta Cotação</x-iz.button>
      @elseif($isAccepted)
        <p class="iz-quote-state"><x-iz.icon name="check" size="20" />Cotação Aceite — Em Processamento</p>
      @endif
    </section>
  </div>
</x-iz.section>

{{-- Outras opções (restantes oportunidades do mesmo pedido) --}}
@if(isset($otherOpportunities) && $otherOpportunities->isNotEmpty())
<x-iz.section tone="soft" id="outras-opcoes">
  <x-iz.heading title="Outras opções encontradas para si" subtitle="Viaturas que também analisámos para o seu pedido" class="iz-reveal" />

  <ul class="iz-quote-alts">
    @foreach($otherOpportunities as $alt)
    @php $altName = trim($alt->brand . ' ' . $alt->model); @endphp
    <li class="iz-quote-alt">
      <div class="iz-quote-alt__photo">
        @if($alt->photo_url)
        <img src="{{ $alt->photo_url }}" alt="" loading="lazy" decoding="async">
        @else
        <x-iz.icon name="car" size="40" />
        @endif
      </div>
      <div class="iz-quote-alt__body">
        <h3 class="iz-quote-alt__title">{{ $altName }}</h3>
        @if($alt->version)<p class="iz-quote-alt__version">{{ $alt->version }}</p>@endif
        <p class="iz-quote-alt__specs">
          @if($alt->year)<span>{{ $alt->year }}</span>@endif
          @if($alt->mileage !== null)<span>{{ number_format($alt->mileage, 0, ',', '.') }} km</span>@endif
        </p>
        <p class="iz-quote-alt__price">{{ $alt->formatted_price ?? 'Preço sob consulta' }}</p>
        <div class="iz-quote-alt__actions">
          @if($alt->listing_url)
          <x-iz.link-arrow :href="$alt->listing_url" target="_blank" rel="noopener nofollow">Ver anúncio</x-iz.link-arrow>
          @endif
          @if($alt->client_quote_requested_at)
          <span class="iz-status__badge">✓ Cotação pedida</span>
          @else
          <button type="button" class="iz-btn iz-btn--secondary" data-alt-quote
                  data-url="{{ route('proposals.request-alternative', [$proposal->proposal_code, $alt->id]) }}"
                  data-token="{{ csrf_token() }}">Pedir cotação</button>
          @endif
        </div>
      </div>
    </li>
    @endforeach
  </ul>

  <p class="iz-quote-alts-note">Os valores apresentados são os preços dos anúncios. O valor do serviço Izzycar pode variar ligeiramente de viatura para viatura — se preferir uma destas opções, carregue em <strong>Pedir cotação</strong> e enviamos-lhe a cotação dessa viatura.</p>
  <p class="iz-page-alert iz-quote-alts-feedback" data-alt-feedback role="status" hidden></p>
</x-iz.section>
@endif

{{-- Equipamento --}}
@if(count($attributes) > 0)
<x-iz.section>
  <x-iz.heading title="Equipamento Incluído" subtitle="Todas as características e extras deste veículo" class="iz-reveal" />

  <div class="iz-quote-eq">
    @foreach ($attributes as $group => $attrs)
    @php
      $filteredAttrs = collect($attrs)->filter(fn($v, $k) => !in_array($k, ['Potência','Cilindrada','Transmissão']));
      $eqItems = $filteredAttrs->map(fn ($value, $attr) => $attr == $value ? $attr : $attr . ': ' . $value)->values()->all();
    @endphp
    @if($eqItems)
    <div class="iz-reveal">
      <h3 class="iz-h3 iz-quote-eq__title">{{ $group }}</h3>
      <x-iz.check-list :items="$eqItems" />
    </div>
    @endif
    @endforeach
  </div>
</x-iz.section>
@endif

{{-- Da escolha à entrega --}}
<x-iz.section tone="dark" id="etapas">
  <x-iz.heading title="Da Escolha à Entrega" subtitle="O seu veículo em 5 etapas · ~31 dias no total" class="iz-reveal" />

  <ol class="iz-step-list iz-quote-steps">
    @foreach($steps as $step)
    <x-iz.step :n="$loop->iteration" :title="$step['title']" :text="$step['desc']" class="iz-reveal">
      @if($step['days'])<p class="iz-quote-step__days">{{ $step['days'] }}</p>@endif
    </x-iz.step>
    @endforeach
  </ol>

  <p class="iz-quote-footnote">Os prazos são aproximados e podem variar por motivos logísticos ou administrativos.</p>
</x-iz.section>

{{-- Contratos e pagamento --}}
<x-iz.section>
  <div class="iz-quote-info">
    <section class="iz-quote-card iz-reveal" aria-labelledby="iz-quote-contracts-title">
      <h2 class="iz-h3" id="iz-quote-contracts-title">Formalização Contratual</h2>
      <p class="iz-quote-card__text">O processo é oficializado com dois contratos que garantem total segurança jurídica.</p>
      <ul class="iz-quote-contracts">
        <li>
          <x-iz.icon name="file-check" size="20" />
          <div>
            <strong>Contrato de Prestação de Serviços</strong>
            <p>Define todos os serviços incluídos, prazos e responsabilidades da Izzycar</p>
          </div>
        </li>
        <li>
          <x-iz.icon name="file-check" size="20" />
          <div>
            <strong>Contrato de Compra e Venda</strong>
            <p>Formaliza a aquisição do veículo e a sua legalização em Portugal</p>
          </div>
        </li>
      </ul>
    </section>

    <section class="iz-quote-card iz-reveal" aria-labelledby="iz-quote-payment-title">
      <h2 class="iz-h3" id="iz-quote-payment-title">Modelo de Pagamento</h2>
      <p class="iz-quote-card__text">Pagamentos simples e seguros, divididos em etapas claras e transparentes.</p>

      <div class="iz-quote-pay">
        <div class="iz-quote-pay__block">
          <p class="iz-quote-pay__label">Serviço Izzycar</p>
          <div class="iz-quote-pay__steps">
            <p><span class="iz-quote-pay__pct">{{ $initPay }}</span><span class="iz-quote-pay__when">Na assinatura do contrato</span></p>
            <span class="iz-quote-pay__plus" aria-hidden="true">+</span>
            <p><span class="iz-quote-pay__pct">{{ $finalPay }}</span><span class="iz-quote-pay__when">Na entrega do veículo</span></p>
          </div>
        </div>
        <div class="iz-quote-pay__block">
          <p class="iz-quote-pay__label">Veículo + ISV</p>
          <p class="iz-quote-pay__note">Pagamento directo ao stand e ao Estado por transferência bancária</p>
        </div>
      </div>
    </section>
  </div>
</x-iz.section>

{{-- Chamada final --}}
@if($canAccept)
<x-iz.section tone="dark" id="avancar">
  <x-iz.heading title="Pronto para Avançar?" subtitle="A nossa equipa está disponível para responder a todas as suas questões." class="iz-reveal" />
  <div class="iz-actions iz-reveal">
    <x-iz.button href="#acceptModal" icon="arrow-right" data-quote-open>Aceitar Esta Cotação</x-iz.button>
    @if($phone)
    <x-iz.button :href="'tel:' . $phone" variant="secondary"><x-iz.icon name="phone" size="20" />{{ $phone }}</x-iz.button>
    @endif
    @if($email)
    <x-iz.button :href="'mailto:' . $email" variant="secondary"><x-iz.icon name="mail" size="20" />{{ $email }}</x-iz.button>
    @endif
  </div>
</x-iz.section>
@endif

{{-- Barra fixa (só com JS) --}}
@if($canAccept || $isAccepted)
<div class="iz-quote-bar" data-quote-bar>
  <div class="iz-quote-bar__inner">
    <p class="iz-quote-bar__car"><span>{{ $vehicleName }}</span><strong>{{ $total }}</strong></p>
    @if($canAccept)
      <x-iz.button href="#acceptModal" data-quote-open>Aceitar Cotação</x-iz.button>
    @else
      <p class="iz-quote-state"><x-iz.icon name="check" size="20" />Aceite</p>
    @endif
  </div>
</div>
@endif

{{-- Confirmação da aceitação --}}
@if($canAccept)
<dialog id="acceptModal" class="iz-quote-dialog" aria-labelledby="modalTitle" data-open-on-load="{{ $errors->any() ? '1' : '0' }}">
  <div class="iz-quote-dialog__head">
    <div>
      <h2 class="iz-h3" id="modalTitle">Confirmar Aceitação</h2>
      <p class="iz-quote-dialog__sub">{{ $proposal->brand }} {{ $proposal->model }} · {{ $proposal->version }}</p>
    </div>
    <button type="button" class="iz-quote-dialog__close" data-quote-close aria-label="Fechar"><x-iz.icon name="close" size="20" /></button>
  </div>

  <div class="iz-quote-dialog__body">
    <p class="iz-quote-dialog__info">Ao aceitar confirma que leu e concordou com todos os termos desta cotação.</p>

    @if($errors->any())
    <p class="iz-page-alert iz-page-alert--error" role="alert">Não foi possível confirmar a aceitação. Reveja os campos assinalados.</p>
    @endif

    <form id="acceptForm" action="{{ route('proposals.accept', $proposal->proposal_code) }}" method="POST">
      @csrf

      <div class="iz-quote-form">
        @if($client->phone == null || $client->phone == '')
        <x-iz.field name="phone" id="accept-phone" type="tel" label="Telemóvel" placeholder="9XX XXX XXX" autocomplete="tel" required />
        @endif
        @if($client->email == null || $client->email == '')
        <x-iz.field name="email" id="accept-email" type="email" label="Email" placeholder="email@exemplo.com" autocomplete="email" required />
        @endif
        @if($client->address == null || $client->address == '')
        <x-iz.field name="address" id="accept-address" label="Morada" placeholder="Rua, nº, andar" autocomplete="street-address" required />
        @endif
        @if($client->postal_code == null || $client->postal_code == '')
        <x-iz.field name="postal_code" id="accept-postal-code" label="Código Postal" placeholder="0000-000" autocomplete="postal-code" required />
        @endif
        @if($client->city == null || $client->city == '')
        <x-iz.field name="city" id="accept-city" label="Cidade" placeholder="Cidade" autocomplete="address-level2" required />
        @endif
        @if($client->vat_number == null || $client->vat_number == '')
        <x-iz.field name="vat_number" id="accept-vat" label="NIF" placeholder="000 000 000" inputmode="numeric" required />
        @endif
        @if($client->identification_number == null || $client->identification_number == '')
        <x-iz.field name="identification_number" id="accept-id-number" label="Nº Cartão de Cidadão" placeholder="00000000 0 ZZ0" required />
        @endif
        @if(!$client->validate_identification_number)
        <x-iz.field name="validate_identification_number" id="accept-id-validity" type="date" label="Validade do Cartão de Cidadão" required />
        @endif
      </div>

      <dl class="iz-quote-rows">
        <div class="iz-quote-row"><dt>{{ $proposal->brand }} {{ $proposal->model }}</dt><dd>{{ $eur($proposal->proposed_car_value) }}</dd></div>
        <div class="iz-quote-row"><dt>Impostos (ISV)</dt><dd>{{ $eur($proposal->isv_cost) }}</dd></div>
        <div class="iz-quote-row"><dt>Serviço Izzycar</dt><dd>{{ $eur($serviceCost) }}</dd></div>
        <div class="iz-quote-row iz-quote-row--total"><dt>Total Chave na Mão</dt><dd>{{ $total }}</dd></div>
      </dl>

      <x-iz.button type="submit" id="modalSubmit" icon="check">Confirmar Aceitação</x-iz.button>
    </form>
  </div>
</dialog>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/izzy-quote.js') }}?v={{ @filemtime(public_path('js/izzy-quote.js')) }}" defer></script>
@endpush
