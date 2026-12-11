<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Conflito de parceiros</title></head>
<body style="font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color:#333; background:#f5f5f5; padding:20px;">
    <div style="max-width:580px; margin:0 auto; background:#fff; border-radius:8px; padding:28px 32px;">
        <h2 style="margin-top:0;">Conflito de parceiros</h2>
        <p>
            <b>{{ $parceiroPedido->full_name }}</b> submeteu um pedido de importação para um cliente que continua atribuído a
            <b>{{ $parceiroAtual->full_name }}</b>@if($expiraEm) até <b>{{ $expiraEm->format('d/m/Y') }}</b>@endif.
        </p>
        <p>O cliente <b>mantém-se com {{ $parceiroAtual->full_name }}</b> (a primeira atribuição válida prevalece durante {{ config('angariadores.atribuicao_meses', 12) }} meses). O pedido ficou registado na ficha, sem alterar o parceiro.</p>
        <p>
            Cliente: {{ $cliente->name }} (#{{ $cliente->id }})<br>
            Email: {{ $cliente->email }}<br>
            Telefone: {{ $cliente->phone }}
        </p>
        <p><a href="{{ route($cliente->is_lead ? 'admin.v2.leads.show' : 'admin.v2.clients.show', $cliente->id) }}">Abrir a ficha →</a></p>
        <p style="font-size:.85rem;color:#888;">Se entender que a comissão deve ir para {{ $parceiroPedido->full_name }}, altere o proprietário na ficha da lead.</p>
    </div>
</body>
</html>
