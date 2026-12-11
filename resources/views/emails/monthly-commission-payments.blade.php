@php
    $nomeMes = $mes->copy()->locale('pt')->translatedFormat('F \d\e Y');
    $euros = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
@endphp
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Comissões a pagar</title></head>
<body style="font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color:#333; background:#f5f5f5; padding:20px;">
<div style="max-width:640px; margin:0 auto; background:#fff; border-radius:8px; padding:28px 32px;">
    <h2 style="margin-top:0;">Comissões a pagar — {{ $nomeMes }}</h2>
    <p>Processos concluídos (entregues) em {{ $nomeMes }}, e ainda por pagar, por parceiro. Total: <b>{{ $euros($grupos->sum('total')) }}</b>.</p>

    @foreach($grupos as $g)
        @php $p = $g['parceiro']; @endphp
        <div style="border:1px solid #e5e5e5; border-radius:6px; padding:14px 16px; margin:16px 0;">
            <div style="font-weight:700; font-size:1.05rem;">{{ $p?->full_name ?? 'Parceiro removido' }} — {{ $euros($g['total']) }}</div>
            <div style="font-size:.82rem; color:#666; margin:4px 0 8px;">
                IBAN: {{ $p?->iban ?: 'não preenchido' }} · NIF: {{ $p?->nif ?: '—' }}
                @if($p?->commission_vat_treatment) · {{ \App\Enums\TratamentoIvaComissao::tryFrom($p->commission_vat_treatment)?->label() }}@else · IVA por definir @endif
            </div>
            @foreach(['do_mes' => 'Concluídos em '.$nomeMes, 'em_atraso' => 'Meses anteriores ainda por pagar'] as $chave => $titulo)
                @if($g[$chave]->isNotEmpty())
                    <div style="font-size:.75rem; font-weight:700; text-transform:uppercase; color:#999; margin-top:8px;">{{ $titulo }}</div>
                    <table style="width:100%; font-size:.88rem; border-collapse:collapse;">
                        @foreach($g[$chave] as $c)
                            <tr>
                                <td style="padding:4px 0;">{{ $c->client->name ?? 'Cliente #'.$c->client_id }} — {{ trim(($c->brand ?? '').' '.($c->modelCar ?? '')) }}</td>
                                <td style="padding:4px 0; color:#888;">{{ \App\Services\MonthlyCommissionReport::concluidoEm($c)?->format('d/m/Y') }}</td>
                                <td style="padding:4px 0; text-align:right;">{{ $euros($c->angariadorCommissionAmount()) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            @endforeach
            <a href="{{ route('admin.v2.angariadores.comissoes', ['owner_id' => $p?->id, 'status' => 'pendente']) }}" style="font-size:.82rem;">Abrir no BO para marcar como pagas →</a>
        </div>
    @endforeach
</div>
</body>
</html>
