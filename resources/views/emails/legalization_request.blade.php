@extends('emails.layouts.izzy')

@section('title', 'Novo pedido de legalização')

@section('eyebrow', 'Formulário do site')

@section('heading', 'Novo pedido de legalização')

@section('subtitle', $pedido->reference.' · '.$pedido->created_at->format('d/m/Y H:i'))

@section('footer_note', 'Aviso automático do site. Responder a este email responde diretamente ao cliente.')

@section('content')
    @include('emails.partials.rows', ['title' => 'Contacto', 'rows' => [
        ['Nome', $pedido->name],
        ['Email', $pedido->email],
        ['Telefone', $pedido->phone],
    ]])

    @if($pedido->servicePlanLabel())
    @include('emails.partials.rows', ['title' => 'Modalidade', 'rows' => [['Serviço escolhido', $pedido->servicePlanLabel()]]])
    @endif

    @include('emails.partials.rows', ['title' => 'Veículo', 'rows' => array_values(array_filter([
        ['Marca e modelo', $pedido->brand.' '.$pedido->model],
        ['Primeira matrícula', $pedido->first_registration_date->format('d/m/Y')],
        ['País de origem', $pedido->origin_country],
        ['Combustível', $pedido->fuelLabel()],
    ]))])

    @include('emails.partials.rows', ['title' => 'Situação do processo', 'rows' => array_values(array_filter([
        ['Já está em Portugal', $pedido->in_portugal ? 'Sim' : 'Não'],
        $pedido->entry_date ? ['Entrada em Portugal', $pedido->entry_date->format('d/m/Y')] : null,
        ['Possui COC', \App\Models\LegalizationRequest::RESPOSTAS[$pedido->has_coc] ?? $pedido->has_coc],
        ['Inspeção para matrícula', \App\Models\LegalizationRequest::RESPOSTAS[$pedido->inspection_done] ?? $pedido->inspection_done],
        ['Regime especial de ISV', $pedido->regimeLabel()],
        ['Anexos', count((array) $pedido->documents) ?: 'Nenhum'],
    ]))])

    @if(filled($pedido->message))
    <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#5f5f5f;">Observações</p>
    <p style="margin:0 0 8px;white-space:pre-line;">{{ $pedido->message }}</p>
    @endif

    @include('emails.partials.button', ['url' => route('admin.v2.legalization-requests.show', $pedido), 'label' => 'Abrir no backoffice'])
@endsection
