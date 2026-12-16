@extends('layouts.admin-v2')

@php
    $isNew = ! $deal->exists;
    $st = $deal->exists ? $deal->effectiveStatus() : null;
    $v = fn (string $k, $d = null) => old($k, $deal->{$k} ?? $d);
    $dt = fn ($x) => $x ? \Illuminate\Support\Carbon::parse($x)->format('Y-m-d\TH:i') : '';
    $d10 = fn ($x) => $x ? \Illuminate\Support\Carbon::parse($x)->format('Y-m-d') : '';
    // <select> que mantém um valor antigo/fora da lista (ex.: oportunidades criadas com texto livre)
    $sel = function (string $name, string $label, array $options, string $col = 'col-md-3') use ($v) {
        $cur = (string) $v($name);
        if ($cur !== '' && ! in_array($cur, $options, true)) { $options[] = $cur; }
        $h = '<div class="'.$col.'"><label class="form-label">'.$label.'</label><select name="'.$name.'" class="form-select"><option value="">—</option>';
        foreach ($options as $o) { $h .= '<option value="'.e($o).'"'.($cur === $o ? ' selected' : '').'>'.e($o).'</option>'; }
        return $h.'</select></div>';
    };
    // Lista de checkboxes: guarda uma linha por item selecionado
    $checks = function (string $name, string $label, array $options, ?string $help = null) use ($deal) {
        $chosen = old($name) !== null ? (array) (is_array(old($name)) ? old($name) : preg_split('/\R/', (string) old($name))) : $deal->lines($deal->{$name});
        $chosen = array_values(array_filter(array_map('trim', $chosen)));
        $all = array_values(array_unique(array_merge($options, $chosen)));
        $h = '<div class="col-md-6"><label class="form-label">'.$label.'</label><div class="border rounded p-2" style="max-height:220px;overflow:auto">';
        foreach ($all as $i => $o) {
            $id = $name.'_'.$i;
            $h .= '<div class="form-check"><input class="form-check-input" type="checkbox" name="'.$name.'[]" id="'.$id.'" value="'.e($o).'"'.(in_array($o, $chosen, true) ? ' checked' : '').'><label class="form-check-label" for="'.$id.'">'.e($o).'</label></div>';
        }
        return $h.'</div>'.($help ? '<div class="form-text">'.$help.'</div>' : '').'</div>';
    };
    $money = fn (string $k, string $label) => '<div class="col-md-3"><label class="form-label">'.$label.'</label><input type="number" step="0.01" min="0" name="'.$k.'" class="form-control" value="'.e(old($k, $deal->{$k})).'"></div>';
@endphp

@section('title', $isNew ? 'Nova oportunidade' : 'Editar oportunidade')

@section('content')
@include('components.admin.page-header', [
'breadcrumbs' => [
['icon' => 'bi bi-house-door', 'label' => 'Dashboard', 'href' => route('admin.v2.dashboard')],
['icon' => 'bi bi-globe-europe-africa', 'label' => 'Oportunidades de Importação', 'href' => route('admin.import-deals.index')],
['icon' => 'bi bi-pencil', 'label' => $isNew ? 'Nova' : 'Editar', 'href' => ''],
],
'title' => $isNew ? 'Nova oportunidade' : $deal->displayTitle(),
'subtitle' => $isNew ? 'Preenche o essencial: viatura, análise financeira e fotografias.' : 'Estado: ' . $st->label(),
])

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@if(! $isNew && $deal->savings_amount !== null && $deal->savings_amount <= 0)
<div class="alert alert-warning">A poupança é nula ou negativa: não é mostrada ao público. Podes publicar na mesma se houver outras vantagens.</div>
@endif

@unless($isNew)
<div class="card mb-4"><div class="card-body d-flex flex-wrap gap-2 align-items-center">
    <a class="btn btn-outline-secondary" target="_blank" href="{{ route('admin.import-deals.preview', $deal) }}"><i class="bi bi-eye"></i> Pré-visualizar</a>
    @foreach(['publicada' => ['Publicar', 'success'], 'rascunho' => ['Despublicar', 'outline-secondary'], 'indisponivel' => ['Marcar indisponível', 'outline-warning'], 'arquivada' => ['Arquivar', 'outline-dark']] as $to => [$label, $cls])
    @if($deal->status->value !== $to)
    <form method="post" action="{{ route('admin.import-deals.status', $deal) }}">@csrf<input type="hidden" name="to" value="{{ $to }}"><button class="btn btn-{{ $cls }}">{{ $label }}</button></form>
    @endif
    @endforeach
    <form method="post" action="{{ route('admin.import-deals.duplicate', $deal) }}">@csrf<button class="btn btn-outline-secondary"><i class="bi bi-copy"></i> Duplicar</button></form>
    @if($deal->isLive() || $deal->isClosed())<a class="btn btn-link" target="_blank" href="{{ $deal->publicUrl() }}">Ver no site</a>@endif
    <form method="post" action="{{ route('admin.import-deals.destroy', $deal) }}" class="ms-auto" onsubmit="return confirm('Eliminar esta oportunidade? Os pedidos de cotação já recebidos mantêm-se.')">@csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Eliminar</button></form>
</div></div>

<div class="card mb-4"><div class="card-header fw-semibold">Estatísticas</div><div class="card-body">
    <div class="row g-3 text-center">
        @foreach([['Visualizações', $stats['views']], ['Cliques no CTA', $stats['cta']], ['Pedidos de cotação', $stats['requests']], ['Partilhas iniciadas*', $stats['shares']], ['Importações concretizadas', $stats['imports']], ['Conversão', $stats['conversion'] === null ? '—' : str_replace('.', ',', (string) $stats['conversion']).' %']] as [$l, $val])
        <div class="col-6 col-md-2"><div class="fs-4 fw-semibold">{{ $val }}</div><div class="text-muted small">{{ $l }}</div></div>
        @endforeach
    </div>
    @if($stats['by_channel'])<div class="mt-3 small text-muted">Visualizações por origem: @foreach($stats['by_channel'] as $ch => $n)<span class="badge bg-light text-dark border">{{ $ch }}: {{ $n }}</span> @endforeach</div>@endif
    <div class="small text-muted mt-2">* Cliques nos botões de partilha, não partilhas concluídas. Contagens anónimas (sem cookies nem IP).</div>
</div></div>
@endunless

<form method="post" enctype="multipart/form-data" action="{{ $isNew ? route('admin.import-deals.store') : route('admin.import-deals.update', $deal) }}" id="dealForm">
    @csrf
    @unless($isNew) @method('PUT') @endunless

    <div class="card mb-4"><div class="card-header fw-semibold">A. Identificação da viatura</div><div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label">Marca *</label>
            <select name="brand" id="dealBrand" class="form-select" required><option value="">—</option>
                @php $curBrand = (string) $v('brand'); @endphp
                @foreach($brands as $b)<option value="{{ $b->name }}" data-models='@json($b->models->pluck('name')->values())' @selected($curBrand === $b->name)>{{ $b->name }}</option>@endforeach
                @if($curBrand !== '' && ! $brands->contains('name', $curBrand))<option value="{{ $curBrand }}" data-models="[]" selected>{{ $curBrand }}</option>@endif
            </select></div>
        <div class="col-md-4"><label class="form-label">Modelo *</label>
            <select name="model" id="dealModel" class="form-select" data-current="{{ $v('model') }}" required><option value="">—</option></select></div>
        <div class="col-md-4"><label class="form-label">Versão</label><input name="version" class="form-control" value="{{ $v('version') }}"></div>
        <div class="col-md-2"><label class="form-label">Ano</label><input type="number" name="year" class="form-control" value="{{ $v('year') }}"></div>
        <div class="col-md-3"><label class="form-label">1.ª matrícula</label><input type="date" name="first_registration" class="form-control" value="{{ old('first_registration', $d10($deal->first_registration)) }}"></div>
        <div class="col-md-3"><label class="form-label">Quilometragem</label><input type="number" name="mileage" class="form-control" value="{{ $v('mileage') }}"></div>
        <div class="col-md-2"><label class="form-label">Potência (cv)</label><input type="number" name="power" class="form-control" value="{{ $v('power') }}"></div>
        {!! $sel('fuel', 'Combustível', $fuels, 'col-md-2') !!}
        {!! $sel('transmission', 'Caixa', $gearboxes) !!}
        {!! $sel('origin_country', 'País de origem', $countries) !!}
        {!! $sel('color', 'Cor', $colors) !!}
        <div class="col-12"><label class="form-label">Equipamento relevante (uma linha por item)</label><textarea name="equipment" rows="3" class="form-control">{{ $v('equipment') }}</textarea></div>
    </div></div>

    <div class="card mb-4"><div class="card-header fw-semibold">B. Anúncio original <span class="badge bg-secondary">uso interno</span></div><div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label">URL do anúncio</label><input type="url" name="source_url" class="form-control" value="{{ $v('source_url') }}"><div class="form-text">Só referência: não é aberto nem importado automaticamente, nem aparece no site.</div></div>
        <div class="col-md-3"><label class="form-label">Plataforma</label><input name="source_platform" class="form-control" value="{{ $v('source_platform') }}"></div>
        <div class="col-md-3"><label class="form-label">Referência do anúncio</label><input name="listing_ref" class="form-control" value="{{ $v('listing_ref') }}"></div>
        <div class="col-md-4"><label class="form-label">Vendedor</label><input name="seller_name" class="form-control" value="{{ $v('seller_name') }}"></div>
        <div class="col-md-3"><label class="form-label">Data da análise</label><input type="date" name="analysed_at" class="form-control" value="{{ old('analysed_at', $d10($deal->analysed_at)) }}"></div>
        <div class="col-12"><label class="form-label">Observações internas</label><textarea name="internal_notes" rows="2" class="form-control">{{ $v('internal_notes') }}</textarea></div>
    </div></div>

    <div class="card mb-4"><div class="card-header fw-semibold">C/D. Análise financeira</div><div class="card-body row g-3">
        <div class="col-12">
            @php $mode = old('pricing_mode', $deal->pricing_mode ?: 'detailed'); @endphp
            <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="pricing_mode" id="m1" value="detailed" @checked($mode === 'detailed')><label class="form-check-label" for="m1">Cálculo detalhado (soma dos custos)</label></div>
            <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="pricing_mode" id="m2" value="manual" @checked($mode === 'manual')><label class="form-check-label" for="m2">Introduzir o preço final estimado</label></div>
            <div class="form-text">O modo escolhido decide o preço final usado: não há custos duplicados.</div>
        </div>
        <div class="col-12" id="detailedBox"><div class="row g-3">
            {!! $money('purchase_price', 'Preço no estrangeiro (€)') !!}{!! $money('transport_cost', 'Transporte (€)') !!}{!! $money('isv_cost', 'ISV (€)') !!}{!! $money('inspection_cost', 'Inspeção (€)') !!}
            {!! $money('legalization_cost', 'Legalização (€)') !!}{!! $money('registration_cost', 'Registo automóvel (€)') !!}{!! $money('fees_cost', 'Honorários Izzycar (€)') !!}{!! $money('other_costs', 'Outros custos (€)') !!}
        </div></div>
        <div class="col-md-4" id="manualBox"><label class="form-label">Preço estimado chave na mão (€)</label><input type="number" step="0.01" min="0" name="turnkey_manual" class="form-control" value="{{ $v('turnkey_manual') }}"></div>
        <div class="col-md-4"><label class="form-label">Preço de referência em Portugal (€)</label><input type="number" step="0.01" min="0" name="reference_price" class="form-control" value="{{ $v('reference_price') }}"></div>
        <div class="col-12"><div class="p-3 bg-light border rounded" id="calcBox">
            <strong>Chave na mão:</strong> <span id="outTurnkey">—</span> &nbsp;·&nbsp; <strong>Poupança:</strong> <span id="outSavings">—</span> &nbsp;·&nbsp; <strong>%:</strong> <span id="outPct">—</span>
        </div></div>
    </div></div>

    <div class="card mb-4"><div class="card-header fw-semibold">E. Referência de mercado nacional <span class="badge bg-secondary">sobretudo interno</span></div><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label">Data da referência <span class="text-muted">(pode ser mostrada)</span></label><input type="date" name="reference_date" class="form-control" value="{{ old('reference_date', $d10($deal->reference_date)) }}"></div>
        <div class="col-md-3"><label class="form-label">N.º de anúncios analisados</label><input type="number" name="reference_count" class="form-control" value="{{ $v('reference_count') }}"></div>
        <div class="col-12"><label class="form-label">Ligações para anúncios comparáveis</label><textarea name="reference_links" rows="2" class="form-control">{{ $v('reference_links') }}</textarea></div>
        <div class="col-12"><label class="form-label">Observações sobre a comparação</label><textarea name="reference_notes" rows="2" class="form-control">{{ $v('reference_notes') }}</textarea></div>
    </div></div>

    <div class="card mb-4"><div class="card-header fw-semibold">F. Conteúdo público</div><div class="card-body row g-3">
        <div class="col-12"><label class="form-label">Título</label><input name="title" class="form-control" value="{{ $v('title') }}" placeholder="{{ $deal->defaultTitle() ?: 'Por omissão: marca modelo versão ano' }}"></div>
        <div class="col-12"><label class="form-label">Descrição (opcional)</label><textarea name="description" rows="3" class="form-control">{{ $v('description') }}</textarea></div>
        {!! $checks('reasons', 'Porque selecionámos', \App\Models\ImportDeal::REASON_OPTIONS) !!}
        <div class="col-md-6"><label class="form-label">Equipamento em destaque (uma linha por item)</label><textarea name="highlights" rows="4" class="form-control">{{ $v('highlights') }}</textarea></div>
        {!! $checks('included', 'Incluído na estimativa', \App\Models\ImportDeal::INCLUDED_OPTIONS, 'Só indica o que foi realmente considerado na estimativa.') !!}
        <div class="col-md-6"><label class="form-label">Observações públicas</label><textarea name="public_notes" rows="4" class="form-control">{{ $v('public_notes') }}</textarea></div>
    </div></div>

    <div class="card mb-4"><div class="card-header fw-semibold">G. Fotografias</div><div class="card-body">
        <div class="mb-3"><input type="file" name="photos[]" accept="image/*" multiple class="form-control"></div>
        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="photo_rights_confirmed" value="1" id="rights" @checked(old('photo_rights_confirmed', $deal->photo_rights_confirmed))><label class="form-check-label" for="rights">Confirmo que tenho autorização ou direitos para usar estas fotografias no site e em materiais promocionais.</label></div>
        <div class="form-text">Não são descarregadas fotografias de plataformas externas. A principal, a ordem e a remoção gerem-se abaixo, depois de guardar.</div>
    </div></div>

    <div class="card mb-4"><div class="card-header fw-semibold">H. Publicação</div><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label">Estado</label><select name="status" class="form-select">
            @foreach(['rascunho' => 'Rascunho', 'agendada' => 'Agendada', 'publicada' => 'Publicada', 'indisponivel' => 'Indisponível', 'arquivada' => 'Arquivada'] as $k => $l)<option value="{{ $k }}" @selected(old('status', $deal->status?->value ?? 'rascunho') === $k)>{{ $l }}</option>@endforeach
        </select></div>
        <div class="col-md-3"><label class="form-label">Data de publicação</label><input type="datetime-local" name="published_at" class="form-control" value="{{ $dt(old('published_at', $deal->published_at)) }}"><div class="form-text">Em «Agendada», publica-se nesta data.</div></div>
        <div class="col-md-3"><label class="form-label">Validade</label><input type="datetime-local" name="expires_at" class="form-control" value="{{ $dt(old('expires_at', $deal->expires_at)) }}"><div class="form-text">Vazio ao publicar = {{ $validityDays }} dias (Configurações).</div></div>
        <div class="col-md-1"><label class="form-label">Ordem</label><input type="number" name="sort_order" class="form-control" value="{{ $v('sort_order', 0) }}"></div>
        <div class="col-md-2 pt-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="featured" value="1" id="feat" @checked(old('featured', $deal->featured))><label class="form-check-label" for="feat">Em destaque</label></div></div>
    </div></div>

    <div class="card mb-4"><div class="card-header fw-semibold">I. SEO</div><div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label">Slug</label><input name="slug" class="form-control" value="{{ $v('slug') }}" placeholder="gerado a partir do título"></div>
        <div class="col-md-6"><label class="form-label">Palavra-chave principal</label><input name="focus_keyword" class="form-control" value="{{ $v('focus_keyword') }}"></div>
        <div class="col-md-6"><label class="form-label">Meta title</label><input name="meta_title" class="form-control" maxlength="255" value="{{ $v('meta_title') }}" placeholder="Por omissão: o título"></div>
        <div class="col-md-6"><label class="form-label">Imagem Open Graph</label><input type="file" name="og_image_file" accept="image/*" class="form-control"><div class="form-text">Por omissão, a fotografia principal.</div></div>
        <div class="col-12"><label class="form-label">Meta description</label><textarea name="meta_description" rows="2" maxlength="320" class="form-control" placeholder="Por omissão: dados da viatura e preço estimado">{{ $v('meta_description') }}</textarea></div>
    </div></div>

    <button class="btn btn-primary btn-lg mb-4"><i class="bi bi-check-lg"></i> Guardar</button>
</form>

@unless($isNew)
@if($deal->photos->isNotEmpty())
<div class="card mb-4"><div class="card-header fw-semibold">Fotografias carregadas</div><div class="card-body"><div class="row g-3">
    @foreach($deal->photos as $p)
    <div class="col-6 col-md-3 col-xl-2"><div class="border rounded p-2 h-100">
        <img src="{{ $p->url() }}" alt="" class="img-fluid rounded mb-2">
        @if($p->is_cover)<span class="badge bg-success mb-1">Principal</span>@endif
        <div class="d-flex flex-wrap gap-1">
            @unless($p->is_cover)<form method="post" action="{{ route('admin.import-deals.photos.cover', [$deal, $p]) }}">@csrf<button class="btn btn-sm btn-outline-success" title="Tornar principal"><i class="bi bi-star"></i></button></form>@endunless
            <form method="post" action="{{ route('admin.import-deals.photos.move', [$deal, $p]) }}">@csrf<input type="hidden" name="dir" value="up"><button class="btn btn-sm btn-outline-secondary" title="Subir"><i class="bi bi-arrow-left"></i></button></form>
            <form method="post" action="{{ route('admin.import-deals.photos.move', [$deal, $p]) }}">@csrf<input type="hidden" name="dir" value="down"><button class="btn btn-sm btn-outline-secondary" title="Descer"><i class="bi bi-arrow-right"></i></button></form>
            <form method="post" action="{{ route('admin.import-deals.photos.destroy', [$deal, $p]) }}" onsubmit="return confirm('Remover esta fotografia?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Remover"><i class="bi bi-trash"></i></button></form>
        </div>
    </div></div>
    @endforeach
</div></div></div>
@endif

<div class="card mb-5" id="marketing"><div class="card-header fw-semibold">Gerar publicação para redes sociais</div><div class="card-body">
    <p class="text-muted">Cria um rascunho no Marketing Studio com o template «Oportunidade de Importação» (fotos, preços e texto sugerido com UTM). Lá escolhes a fotografia, editas os textos, pré-visualizas e descarregas a imagem. Não publica nada automaticamente.</p>
    <form method="post" action="{{ route('admin.import-deals.marketing', $deal) }}" class="d-flex flex-wrap gap-2 align-items-center">
        @csrf
        <select name="format" class="form-select w-auto">@foreach($formats as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <button class="btn btn-dark"><i class="bi bi-stars"></i> Gerar publicação</button>
    </form>
    @if($posts->isNotEmpty())
    <hr><div class="small text-muted mb-2">Publicações já geradas:</div>
    @foreach($posts as $post)
    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <a href="{{ route('admin.marketing.editor', $post) }}">#{{ $post->id }} · {{ $post->status->label() }} · {{ $post->format->label() }}</a>
        <form method="post" action="{{ route('admin.import-deals.marketing', $deal) }}">@csrf<input type="hidden" name="post" value="{{ $post->id }}"><button class="btn btn-sm btn-outline-secondary" title="Relê os dados da oportunidade (mantém as edições visuais)">Atualizar dados</button></form>
    </div>
    @endforeach
    @endif
</div></div>
@endunless

<script>
(function () {
  var f = document.getElementById('dealForm'); if (!f) return;
  var costs = ['purchase_price','transport_cost','isv_cost','inspection_cost','legalization_cost','registration_cost','fees_cost','other_costs'];
  var num = function (n) { var e = f.elements[n]; return e && e.value !== '' ? parseFloat(e.value) : 0; };
  var eur = function (v) { return v.toLocaleString('pt-PT', {maximumFractionDigits: 0}) + ' €'; };
  function calc() {
    var manual = f.elements.pricing_mode.value === 'manual';
    document.getElementById('detailedBox').style.display = manual ? 'none' : '';
    document.getElementById('manualBox').style.display = manual ? '' : 'none';
    var t = manual ? num('turnkey_manual') : (num('purchase_price') > 0 ? costs.reduce(function (s, n) { return s + num(n); }, 0) : 0);
    var ref = num('reference_price');
    document.getElementById('outTurnkey').textContent = t > 0 ? eur(t) : '—';
    var ok = t > 0 && ref > 0;
    document.getElementById('outSavings').textContent = ok ? eur(ref - t) : '—';
    document.getElementById('outPct').textContent = ok ? ((ref - t) / ref * 100).toFixed(1).replace('.', ',') + ' %' : '—';
    document.getElementById('calcBox').className = 'p-3 border rounded ' + (ok && ref - t <= 0 ? 'bg-warning-subtle' : 'bg-light');
  }
  f.addEventListener('input', calc); f.addEventListener('change', calc); calc();
})();
</script>
@endsection

@push('scripts')
<script>
// Modelo depende da marca (catálogo de viaturas); o admin-selects.js acompanha as alterações às options
document.addEventListener('DOMContentLoaded', function () {
    var brand = document.getElementById('dealBrand'), model = document.getElementById('dealModel');
    if (!brand || !model) return;
    function load(keep) {
        var opt = brand.options[brand.selectedIndex], models = [];
        try { models = JSON.parse(opt ? (opt.dataset.models || '[]') : '[]'); } catch (e) {}
        var cur = keep || '';
        if (cur && models.indexOf(cur) === -1) models.push(cur);
        model.innerHTML = '<option value="">—</option>' + models.map(function (m) {
            return '<option value="' + m.replace(/"/g, '&quot;') + '"' + (m === cur ? ' selected' : '') + '>' + m + '</option>';
        }).join('');
        if (model.tomselect) { model.tomselect.sync(); model.tomselect.setValue(cur, true); }
    }
    brand.addEventListener('change', function () { load(''); });
    load(model.dataset.current);
});
</script>
@endpush
