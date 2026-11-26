@extends('emails.layouts.izzy')

@section('title', $forAngariador ? 'Cotação Enviada ao Cliente' : 'A Sua Cotação Está Pronta')

@section('content')
    @if($forAngariador)
    <p style="margin:0 0 16px;">Olá,</p>
    <p style="margin:0 0 24px;">
        Foi enviada uma cotação ao cliente <strong style="color:#111111;">{{ $proposal->client->name ?? '—' }}</strong>, de uma das suas leads.
        Pode consultar exatamente o mesmo documento que o cliente recebeu através do link abaixo.
    </p>
    @else
    <p style="margin:0 0 16px;">Olá <strong style="color:#111111;">{{ $proposal->client->name ?? '' }}</strong>,</p>
    <p style="margin:0 0 24px;">A sua cotação para a importação do seu novo carro já está disponível. Pode consultá-la através do link abaixo.</p>
    @endif

    @php
        $__rows = [];
        if ($proposal->brand) { $__rows[] = ['Marca', $proposal->brand]; }
        if ($proposal->model) { $__rows[] = ['Modelo', $proposal->model]; }
        if ($proposal->version) { $__rows[] = ['Versão', $proposal->version]; }
    @endphp
    @if(count($__rows))
        @include('emails.partials.rows', ['rows' => $__rows, 'title' => 'Detalhes do carro'])
    @endif

    @include('emails.partials.button', ['url' => $url, 'label' => 'Ver Cotação'])

    <p style="margin:0 0 24px;font-size:13px;line-height:1.5;color:#5f5f5f;text-align:center;word-break:break-all;">{{ $url }}</p>

    @if($forAngariador)
        @component('emails.partials.card', ['title' => 'O que deve fazer agora', 'tone' => 'accent'])
            <ul style="margin:0;padding-left:18px;">
                <li style="margin:0 0 8px;">Dentro de <strong style="color:#111111;">{{ $followupDays }} dias</strong>, faça um ponto de situação com o cliente sobre esta cotação.</li>
                <li style="margin:0 0 8px;">Confirme com o cliente se recebeu o email com a proposta — se necessário, reforce o link da cotação por mensagem (WhatsApp/SMS).</li>
                <li style="margin:0;">Já agendámos automaticamente um follow-up para si, {{ $followupDays }} dias após o envio desta cotação, para não se esquecer.</li>
            </ul>
        @endcomponent
    @else
        <p style="margin:0 0 16px;">Qualquer dúvida, estamos disponíveis para ajudar.</p>
    @endif

    <p style="margin:0;">Obrigado pela confiança na Izzycar!</p>
@endsection
