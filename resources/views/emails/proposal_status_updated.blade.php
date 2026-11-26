@extends('emails.layouts.izzy')

@section('title', 'Atualização do Estado da Cotação')

@section('footer_note', 'Este é um email automático, por favor não responda diretamente a esta mensagem.')

@section('content')
    <p style="margin:0 0 16px;">Olá <strong style="color:#111111;">{{ $client_name }}</strong>,</p>

    @php
    $message = '';

    if ($newStatus === 'Iniciada') {
    $message = "Demos início ao processo do seu carro. Em breve terá novidades sobre os próximos passos.";
    } elseif ($newStatus === 'Negociação Carro') {
    $message = "Estamos a negociar o seu carro com o stand de origem, para garantir as melhores condições para si.";
    } elseif ($newStatus === 'Pagamento do Carro') {
    $message = "A negociação ficou fechada e estamos agora a tratar do pagamento do seu carro ao stand de origem.";
    } elseif ($newStatus === 'Transporte') {
    $message = "O seu carro já está a caminho! O transporte foi iniciado e em breve chegará a Portugal.";
    } elseif ($newStatus === 'IPO') {
    $message = "O seu carro encontra-se agora em inspeção (IPO), um passo essencial para garantir a sua conformidade.";
    } elseif ($newStatus === 'DAV') {
    $message = "Estamos a tratar da Declaração Aduaneira de Veículo (DAV). O processo continua a avançar.";
    } elseif ($newStatus === 'ISV') {
    $message = "Estamos a tratar do pagamento do ISV, aproximando-nos cada vez mais da legalização do seu carro.";
    } elseif ($newStatus === 'IMT') {
    $message = "O processo de registo no IMT está em curso. Em breve o seu carro estará pronto para circular legalmente em Portugal.";
    } elseif ($newStatus === 'Matriculação') {
    $message = "A nova matrícula do seu carro ($matricula) está a ser tratada. Já falta pouco para o ter consigo!";
    } elseif ($newStatus === 'Entrega') {
    $message = "Estamos a preparar a entrega do seu carro. Muito em breve poderá conduzir o seu novo automóvel.";
    } elseif ($newStatus === 'Registo automóvel') {
    $message = "Estamos a ultimar o registo automóvel em seu nome. O carro ficará oficialmente registado como seu.";
    } elseif ($newStatus === 'Concluido') {
    $message = "Parabéns! O processo do seu carro está concluído. Desejamos-lhe muitos quilómetros de felicidade ao volante.";
    } elseif (in_array($newStatus, ['Cancelado', 'Cancelada'], true)) {
    $message = "O processo foi cancelado. Se desejar, estamos disponíveis para esclarecer dúvidas ou apresentar novas soluções para si.";
    }
    @endphp
    <p style="margin:0 0 24px;">{{ $message }}</p>

    @component('emails.partials.card', ['title' => 'Viatura', 'tone' => 'accent'])
        <p style="margin:0;font-size:17px;line-height:1.4;font-weight:700;color:#111111;">{{ $convertedProposal->brand }} {{ $convertedProposal->modelCar }} {{ $convertedProposal->version }}</p>
    @endcomponent

    @component('emails.partials.card', ['title' => 'Estado'])
        <p style="margin:0;font-size:16px;line-height:1.5;"><span style="color:#5f5f5f;">{{ $oldStatus }}</span> &nbsp;&rarr;&nbsp; <strong style="color:#92642D;">{{ $newStatus }}</strong></p>
    @endcomponent

    <p style="margin:0 0 8px;">Iremos mantê-lo informado sobre os próximos passos do processo.</p>

    @if($convertedProposal->tracking_code)
        @include('emails.partials.button', ['url' => $convertedProposal->trackingUrl(), 'label' => 'Acompanhar o Processo'])
    @endif

    <p style="margin:0;">Equipa Izzycar</p>
@endsection
