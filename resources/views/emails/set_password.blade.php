@extends('emails.layouts.izzy')

@section('title', 'Bem-vindo à Izzycar')

@section('content')
    <p style="margin:0 0 16px;">Olá <strong style="color:#111111;">{{ $user->name }}</strong>,</p>

    <p style="margin:0 0 8px;">Foi criada uma conta de acesso ao backoffice da Izzycar para si. Para começar a utilizá-la, defina a sua password clicando no botão abaixo.</p>

    @include('emails.partials.button', ['url' => $url, 'label' => 'Definir a minha password'])

    <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#5f5f5f;">Se o botão não funcionar, copie e cole este link no seu navegador:</p>
    <p style="margin:0 0 20px;font-size:13px;line-height:1.5;color:#5f5f5f;word-break:break-all;">{{ $url }}</p>

    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#5f5f5f;">Este link é válido durante 3 dias. Se não pediu a criação desta conta, pode ignorar este email.</p>

    <p style="margin:0;">Até já!</p>
@endsection
