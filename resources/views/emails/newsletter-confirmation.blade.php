@extends('emails.layouts.izzy')

@section('title', 'Confirme a sua subscrição')

@section('content')
    <p style="margin:0 0 8px;">Olá{{ $recipientName !== '' ? ' ' . $recipientName : '' }}, recebemos um pedido para subscrever a newsletter da Izzycar com este email.</p>

    @include('emails.partials.button', ['url' => $confirmUrl, 'label' => 'Confirmar subscrição'])

    <p style="margin:0;font-size:14px;line-height:1.6;color:#5f5f5f;">O link é válido durante 7 dias. Se não fez este pedido, ignore este email e não receberá nada.</p>
@endsection
