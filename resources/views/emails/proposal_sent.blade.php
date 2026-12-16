@extends('emails.layouts.izzy')

@section('title', 'A Sua Cotação Está Pronta')

@section('content')
    <p style="margin:0 0 16px;">Olá <strong style="color:#111111;">{{ $proposal->client->name ?? '' }}</strong>,</p>
    <p style="margin:0 0 24px;">A sua cotação para a importação do seu novo carro já está disponível. Pode consultá-la através do link abaixo.</p>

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

    <p style="margin:0 0 16px;">Qualquer dúvida, estamos disponíveis para ajudar.</p>

    <p style="margin:0;">Obrigado pela confiança na Izzycar!</p>
@endsection
