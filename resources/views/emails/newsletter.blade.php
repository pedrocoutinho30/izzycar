@extends('emails.layouts.izzy')

@section('title', $headline)

@section('footer_note')
    Recebeste este email porque subscreveste a newsletter da Izzycar.
    @if(isset($email))
        <br>
        <a href="{{ \App\Support\NewsletterLinks::unsubscribe($email) }}" style="color:#ffffff;text-decoration:underline;">Deixar de subscrever</a>
    @endif
@endsection

@section('content')
    <p style="margin:0 0 12px;font-size:17px;line-height:1.6;color:#111111;">{{ $intro }}</p>
    <p style="margin:0 0 8px;font-size:15px;line-height:1.6;color:#5f5f5f;">
        Selecionámos oportunidades especiais para si. Veja os destaques abaixo.
    </p>

    @include('emails.partials.button', ['url' => url('/'), 'label' => 'Visitar Izzycar', 'align' => 'left'])

    @foreach ($offers as $car)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;border:1px solid #e8e4dd;border-radius:8px;">
            <tr>
                <td style="padding:0;border-radius:8px 8px 0 0;">
                    <img src="{{ $car['image'] }}" alt="{{ $car['brand'] }} {{ $car['model'] }}" width="518" style="display:block;width:100%;height:auto;border-radius:8px 8px 0 0;">
                </td>
            </tr>
            <tr>
                <td style="padding:18px 20px;" bgcolor="#faf8f5">
                    <h3 style="margin:0 0 10px;font-size:18px;line-height:1.3;color:#111111;">{{ $car['brand'] }} - {{ $car['model'] }}</h3>
                    <p style="margin:0 0 6px;font-size:14px;line-height:1.6;color:#333333;">
                        Ano: <strong>{{ $car['year'] }}</strong> &nbsp;|&nbsp; Kms: <strong>{{ $car['kms'] }} km</strong>
                    </p>
                    @if(!empty($car['combustivel']))
                        <p style="margin:0 0 6px;font-size:14px;line-height:1.6;color:#333333;">
                            Combustível: <strong>{{ $car['combustivel'] }}</strong>
                        </p>
                    @endif
                    <p style="margin:0 0 6px;font-size:14px;line-height:1.6;color:#333333;">
                        Preço chave na mão: <strong style="color:#92642D;font-size:16px;">{{ $car['price'] }}</strong>
                    </p>
                    <p style="margin:0 0 6px;font-size:14px;line-height:1.6;color:#0f766e;">
                        Poupança face ao mercado nacional: <strong>{{ $car['savings'] }}</strong>
                    </p>
                    @if(!empty($car['equipamentos']))
                        <p style="margin:0;font-size:13px;line-height:1.6;color:#5f5f5f;">
                            Equipamentos: {{ $car['equipamentos'] }}
                        </p>
                    @endif
                </td>
            </tr>
        </table>
    @endforeach
@endsection
