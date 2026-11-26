@extends('emails.layouts.izzy')

@section('title', 'Simulação de Custos de Importação')

@section('eyebrow', trim(($simulation->brand ?? '') . ' ' . ($simulation->model ?? '')))

@section('footer_note', 'Este é um email automático, por favor não responda diretamente a esta mensagem.')

@section('content')
    <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#111111;">Olá, {{ $clientName }}!</p>
    <p style="margin:0 0 24px;">
        A sua simulação de custos de importação está pronta. Clique no botão abaixo para ver o resultado completo, incluindo a tabela detalhada de cálculo do ISV.
    </p>

    @include('emails.partials.rows', [
        'rows' => [
            ['Valor do carro', number_format($simulation->car_value, 2, ',', '.') . ' €'],
            ['ISV (Imposto)', number_format($simulation->isv_cost, 2, ',', '.') . ' €'],
            ['Custos de serviço', number_format($simulation->commission_cost + $simulation->inspection_commission_cost + $simulation->transport + $simulation->ipo_cost + $simulation->imt_cost + $simulation->registration_cost + $simulation->plates_cost + 300, 2, ',', '.') . ' €'],
        ],
        'total' => ['Preço Chave na Mão', number_format($simulation->total_cost, 2, ',', '.') . ' €'],
    ])

    @include('emails.partials.button', ['url' => $resultUrl, 'label' => 'Ver Resultado Completo'])
    <p style="margin:0 0 24px;font-size:13px;line-height:1.5;color:#5f5f5f;text-align:center;">Este link é pessoal e pode ser acedido a qualquer momento.</p>

    <p style="margin:0;font-size:14px;line-height:1.6;color:#5f5f5f;text-align:center;padding-top:20px;border-top:1px solid #e8e4dd;">
        Quer avançar com a importação?<br>
        <a href="https://izzycar.pt/formulario-importacao" style="color:#92642D;font-weight:700;">Preencha o formulário de importação</a>
    </p>
@endsection
