{{-- Passo numerado. Uso: @component('emails.partials.step', ['n' => 1, 'title' => '…']) texto @endcomponent --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 16px;">
    <tr>
        <td width="40" valign="top" style="width:40px;padding-right:12px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td width="28" height="28" align="center" valign="middle" bgcolor="#92642D" style="width:28px;height:28px;background-color:#92642D;border-radius:14px;font-size:14px;line-height:28px;font-weight:700;color:#ffffff;text-align:center;">{{ $n }}</td>
            </tr></table>
        </td>
        <td valign="top" style="font-size:15px;line-height:1.6;color:#333333;">
            <strong style="display:block;font-size:15px;color:#111111;">{{ $title }}</strong>
            {{ $slot }}
        </td>
    </tr>
</table>
