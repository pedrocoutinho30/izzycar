@extends('emails.layouts.izzy')

@section('title', 'A sua Simulação de Custos de Importação')

@section('eyebrow', $vehicle)

@section('footer_note', 'Pediu o envio desta simulação através do site da Izzycar. Não vamos usar este email para outros fins.')

@section('content')
    <p style="margin:0 0 24px;">
        Aqui está a simulação de custos de importação que pediu. O PDF com a discriminação completa vai em anexo.
    </p>

    @include('emails.partials.rows', [
        'rows' => [
            ['Valor da viatura', $eur($breakdown['car'])],
            ['ISV estimado', $eur($breakdown['isv'])],
            ['Serviços e encargos', $eur($breakdown['services'])],
        ],
        'total' => ['Custo total estimado', $eur($breakdown['total'])],
    ])

    <p style="margin:0 0 24px;font-size:13px;line-height:1.5;color:#5f5f5f;">Valores estimados: podem variar em função das características e da documentação efetiva da viatura.</p>

    @include('emails.partials.button', ['url' => $resultUrl, 'label' => 'Ver Resultado Completo'])

    <p style="margin:0;font-size:14px;line-height:1.6;color:#5f5f5f;text-align:center;padding-top:20px;border-top:1px solid #e8e4dd;">
        Quer ajuda com esta importação?<br>
        <a href="{{ $resultUrl }}#pedido-contacto" style="color:#92642D;font-weight:700;">Peça acompanhamento sem compromisso</a>
    </p>
@endsection
