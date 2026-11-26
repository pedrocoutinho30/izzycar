@extends('emails.layouts.izzy')

@section('title', 'Recebemos o seu pedido')

@section('eyebrow', 'A nossa equipa vai entrar em contacto brevemente')

@section('heading', 'Recebemos o seu pedido!')

@section('footer_note', 'Este é um email automático. Para responder, utilize geral@izzycar.pt')

@section('content')
    <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#111111;">Olá, {{ $client->name }}!</p>
    <p style="margin:0 0 8px;">
        O seu pedido de importação foi recebido com sucesso. Já analisámos centenas de casos como o seu e estamos
        prontos para tornar todo o processo simples, transparente e sem surpresas.
    </p>

    @include('emails.partials.section-title', ['text' => 'O que acontece a seguir'])
    @component('emails.partials.step', ['n' => 1, 'title' => 'Análise do pedido'])
        A nossa equipa irá analisar os detalhes do seu pedido nas próximas horas.
    @endcomponent
    @component('emails.partials.step', ['n' => 2, 'title' => 'Contacto personalizado'])
        Um especialista irá contactá-lo por telefone ou email para esclarecer dúvidas e apresentar opções.
    @endcomponent
    @component('emails.partials.step', ['n' => 3, 'title' => 'Cotação detalhada'])
        Receberá uma cotação completa com todos os custos — ISV, transporte, IPO e serviços — sem surpresas.
    @endcomponent

    {{-- Resumo do pedido --}}
    @php
        $purchaseLabels = [
            'imediato'    => 'O mais breve possível',
            '1_3_meses'   => '1 a 3 meses',
            '3_6_meses'   => '3 a 6 meses',
            'pesquisar'   => 'Ainda a pesquisar',
        ];
        $paymentLabels = [
            'pronto_pagamento' => 'Pronto pagamento',
            'financiamento'    => 'Financiamento',
        ];

        $summaryRows = [];
        if ($proposal->brand || $proposal->model) {
            $summaryRows[] = [
                'Veículo',
                implode(' ', array_filter([$proposal->brand, $proposal->model, $proposal->version])) ?: '— (a definir)',
            ];
        }
        if ($proposal->fuel) {
            $summaryRows[] = ['Combustível', $proposal->fuel];
        }
        if ($proposal->budget) {
            $summaryRows[] = ['Orçamento', 'até ' . number_format($proposal->budget, 0, ',', '.') . ' €'];
        }
        if ($proposal->estimated_purchase_date) {
            $summaryRows[] = [
                'Prazo estimado',
                $purchaseLabels[$proposal->estimated_purchase_date] ?? $proposal->estimated_purchase_date,
            ];
        }
        if ($proposal->buyer_type) {
            $summaryRows[] = [
                'Comprador',
                ['particular' => 'Particular', 'empresa' => 'Empresa'][$proposal->buyer_type] ?? $proposal->buyer_type,
            ];
        }
        if ($proposal->payment_type) {
            $summaryRows[] = [
                'Pagamento',
                $paymentLabels[$proposal->payment_type] ?? $proposal->payment_type,
            ];
        }
    @endphp
    <div style="height:12px;line-height:12px;font-size:12px;">&nbsp;</div>
    @if(count($summaryRows))
        @include('emails.partials.rows', ['title' => 'Resumo do seu pedido', 'rows' => $summaryRows])
    @endif

    @component('emails.partials.card', ['tone' => 'note'])
        <strong style="color:#111111;">Entraremos em contacto em até 24 horas úteis.</strong> Entretanto, fique à vontade para explorar mais sobre o processo no nosso site.
    @endcomponent

    @include('emails.partials.button', ['url' => 'https://izzycar.pt', 'label' => 'Visitar o Nosso Site'])

    <p style="margin:0;font-size:14px;line-height:1.6;color:#5f5f5f;text-align:center;">
        Tem alguma dúvida? Fale connosco:
        <a href="mailto:geral@izzycar.pt" style="color:#92642D;font-weight:700;">geral@izzycar.pt</a>
    </p>
@endsection
