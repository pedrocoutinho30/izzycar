@extends('emails.layouts.izzy')

@section('title', 'Documentação para o Financiamento')

@section('eyebrow', 'Consulte os anexos deste email')

@section('footer_note', 'Este é um email automático. Para responder, utilize geral@izzycar.pt')

@section('content')
    <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#111111;">Olá, {{ $client->name }}!</p>
    <p style="margin:0 0 8px;">
        Segue em anexo a lista de documentação necessária para o processo de crédito pessoal, bem como o
        formulário de RGPD relativo ao tratamento de dados pessoais (este último deve ser assinado e enviado
        juntamente com os restantes documentos).
    </p>

    @include('emails.partials.section-title', ['text' => 'Anexos'])
    @component('emails.partials.step', ['n' => 1, 'title' => 'Lista de documentação necessária'])
        Documentos a reunir para o processo de crédito pessoal.
    @endcomponent
    @component('emails.partials.step', ['n' => 2, 'title' => 'Formulário de RGPD'])
        Deve ser assinado e enviado junto com os restantes documentos.
    @endcomponent

    <div style="height:8px;line-height:8px;font-size:8px;">&nbsp;</div>
    @component('emails.partials.card', ['tone' => 'note'])
        Pode enviar tudo diretamente para a <strong style="color:#111111;">xFin</strong>, parceira de financiamento da IzzyCar, ou,
        se preferir, enviar-nos a nós que tratamos de fazer chegar a informação ao parceiro.
    @endcomponent

    <p style="margin:0 0 24px;">Qualquer dúvida, estamos à disposição.</p>

    <p style="margin:0;font-size:14px;line-height:1.6;color:#5f5f5f;text-align:center;padding-top:20px;border-top:1px solid #e8e4dd;">
        Tem alguma dúvida? Fale connosco:
        <a href="mailto:geral@izzycar.pt" style="color:#92642D;font-weight:700;">geral@izzycar.pt</a>
    </p>
@endsection
