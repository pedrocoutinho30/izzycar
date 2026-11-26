{{-- Cartão. Uso: @component('emails.partials.card', ['title' => '…', 'tone' => 'soft|accent|note']) … @endcomponent --}}
@php
    $__tone = $tone ?? 'soft';
    $__left = $__tone === 'accent' ? 'border-left:4px solid #92642D;' : '';
    $__bg = $__tone === 'note' ? '#f4ecde' : '#faf8f5';
    $__border = $__tone === 'note' ? '#e3d3b4' : '#e8e4dd';
@endphp
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 24px;">
    <tr>
        <td bgcolor="{{ $__bg }}" style="background-color:{{ $__bg }};border:1px solid {{ $__border }};{{ $__left }}border-radius:8px;padding:18px 22px;font-size:15px;line-height:1.65;color:#333333;">
            @if(!empty($title))
            <p style="margin:0 0 10px;font-size:12px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#5f5f5f;">{{ $title }}</p>
            @endif
            {{ $slot }}
        </td>
    </tr>
</table>
