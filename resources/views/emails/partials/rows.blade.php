{{-- Linhas etiqueta/valor num cartão. Params: $rows = [[label, value], …], $title (opcional), $total = [label, value] (opcional) --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 24px;">
    <tr>
        <td bgcolor="#faf8f5" style="background-color:#faf8f5;border:1px solid #e8e4dd;border-radius:8px;padding:6px 22px;">
            @if(!empty($title))
            <p style="margin:14px 0 4px;font-size:12px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#5f5f5f;">{{ $title }}</p>
            @endif
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                @foreach($rows as $__r)
                <tr>
                    <td style="padding:11px 0;font-size:15px;line-height:1.5;color:#5f5f5f;@if(! $loop->last || ! empty($total)) border-bottom:1px solid #e8e4dd; @endif">{{ $__r[0] }}</td>
                    <td align="right" style="padding:11px 0 11px 16px;font-size:15px;line-height:1.5;font-weight:700;color:#111111;text-align:right;@if(! $loop->last || ! empty($total)) border-bottom:1px solid #e8e4dd; @endif">{{ $__r[1] }}</td>
                </tr>
                @endforeach
                @if(!empty($total))
                <tr>
                    <td style="padding:14px 0 12px;font-size:16px;line-height:1.4;font-weight:700;color:#111111;">{{ $total[0] }}</td>
                    <td align="right" style="padding:14px 0 12px 16px;font-size:20px;line-height:1.4;font-weight:700;color:#92642D;text-align:right;">{{ $total[1] }}</td>
                </tr>
                @endif
            </table>
        </td>
    </tr>
</table>
