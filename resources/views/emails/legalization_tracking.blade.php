@extends('emails.layouts.izzy')

@section('title', __('legalization.email_heading'))

@section('eyebrow', trim($legalization->marca . ' ' . $legalization->modelo))

@section('tagline', __('legalization.email_tagline'))

@section('footer_note', __('legalization.email_disclaimer'))

@section('content')
    <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#111111;">{{ __('legalization.email_greeting', ['name' => $clientName]) }}</p>
    <p style="margin:0 0 8px;">
        {{ __('legalization.email_intro') }}
    </p>

    @include('emails.partials.button', ['url' => $trackingUrl, 'label' => __('legalization.email_cta')])
    <p style="margin:0 0 24px;font-size:13px;line-height:1.5;color:#5f5f5f;text-align:center;">{{ __('legalization.email_note') }}</p>

    <p style="margin:0;font-size:14px;line-height:1.6;color:#5f5f5f;text-align:center;padding-top:20px;border-top:1px solid #e8e4dd;">
        {{ __('legalization.email_question') }} <a href="{{ route('frontend.form-import') }}" style="color:#92642D;font-weight:700;">{{ __('legalization.email_contact') }}</a>
    </p>
@endsection
