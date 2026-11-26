{{-- Botão à prova de Outlook (célula com fundo + ligação). Params: $url, $label, $variant (primary|secondary), $align (center|left) --}}
@php
    $__secondary = ($variant ?? 'primary') === 'secondary';
    $__align = $align ?? 'center';
@endphp
<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="{{ $__align }}" style="margin:{{ $__align === 'center' ? '28px auto' : '24px 0' }};">
    <tr>
        <td align="center" bgcolor="{{ $__secondary ? '#ffffff' : '#92642D' }}" style="background-color:{{ $__secondary ? '#ffffff' : '#92642D' }};border:2px solid #92642D;border-radius:999px;">
            <a href="{{ $url }}" target="_blank" style="display:inline-block;padding:13px 32px;font-family:'Segoe UI',Arial,Helvetica,sans-serif;font-size:16px;line-height:1.2;font-weight:700;color:{{ $__secondary ? '#92642D' : '#ffffff' }};text-decoration:none;border-radius:999px;">{{ $label }}</a>
        </td>
    </tr>
</table>
