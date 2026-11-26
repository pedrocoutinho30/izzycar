@extends('emails.layouts.izzy')

@section('title', 'Recomendações de importação')

@section('tagline', 'Importação de veículos de qualidade com transparência e confiança')

@section('footer_note')
    <a href="https://izzycar.pt/importacao" style="color:#ffffff;text-decoration:underline;">Importação</a> &nbsp;·&nbsp;
    <a href="https://izzycar.pt/legalizacao" style="color:#ffffff;text-decoration:underline;">Legalização</a> &nbsp;·&nbsp;
    <a href="{{ \App\Support\NewsletterLinks::unsubscribe($previewClient['email'] ?? '') }}" style="color:#ffffff;text-decoration:underline;">Cancelar subscrição</a>
@endsection

@section('content')
    @if($newsletter->offers->count() > 0)
        <h2 style="margin:0 0 16px;font-size:20px;line-height:1.3;color:#111111;">Recomendações do mês</h2>

        @foreach($newsletter->offers as $offer)
        @if($offer->is_active)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;border:1px solid #e8e4dd;border-radius:8px;">
            @if($offer->image)
            <tr>
                <td style="padding:0;border-radius:8px 8px 0 0;">
                    <img src="{{ url('storage/' . $offer->image) }}" alt="{{ $offer->brand }} {{ $offer->model }}" width="518" style="display:block;width:100%;max-width:100%;height:auto;border-radius:8px 8px 0 0;">
                </td>
            </tr>
            @endif
            <tr>
                <td bgcolor="#faf8f5" style="padding:18px 20px;">
                    <h3 style="margin:0 0 6px;font-size:18px;line-height:1.3;color:#111111;">{{ $offer->brand }} {{ $offer->model }}</h3>
                    <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#5f5f5f;">
                        {{ $offer->year }} • {{ number_format($offer->kms, 0, ',', '.') }} km @if($offer->combustivel) • {{ $offer->combustivel }} @endif
                    </p>

                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 14px;">
                        <tr>
                            <td bgcolor="#ffffff" style="background-color:#ffffff;border:1px solid #e8e4dd;border-left:4px solid #92642D;border-radius:6px;padding:12px 16px;">
                                <p style="margin:0 0 4px;font-size:16px;line-height:1.4;font-weight:700;color:#92642D;">Preço Chave na mão: {{ number_format($offer->price, 0, ',', '.') }}€</p>
                                <p style="margin:0;font-size:20px;line-height:1.4;font-weight:700;color:#0f766e;">Poupança {{ number_format($offer->savings, 0, ',', '.') }}€</p>
                            </td>
                        </tr>
                    </table>

                    @if($offer->equipamentos)
                    <p style="margin:0 0 4px;font-size:13px;line-height:1.6;font-weight:700;color:#111111;">Equipamentos:</p>
                    <p style="margin:0 0 6px;font-size:13px;line-height:1.7;color:#5f5f5f;">
                        @foreach(array_filter(array_map('trim', explode(';', $offer->equipamentos))) as $equip)
                            • {{ $equip }}<br>
                        @endforeach
                    </p>
                    @endif

                    @include('emails.partials.button', [
                        'url' => 'https://wa.me/351928459346?text=Olá!%20Tenho%20interesse%20no%20' . urlencode($offer->brand . ' ' . $offer->model),
                        'label' => 'Quero mais informações',
                        'align' => 'left',
                    ])
                </td>
            </tr>
        </table>
        @endif
        @endforeach
    @endif

    @include('emails.partials.rows', ['rows' => [
        ['100% Seguro', 'Processo transparente e garantido'],
        ['Entrega Rápida', '4-6 semanas em média'],
        ['Melhor Preço', 'Economize até 30%'],
        ['Suporte Total', 'Do início ao fim'],
    ]])

    @include('emails.partials.section-title', ['text' => 'Porquê escolher a Izzycar?'])

    @component('emails.partials.card', ['title' => 'Análise Rigorosa', 'tone' => 'accent'])
        Todas as viaturas apresentadas são previamente analisadas, com base em histórico, quilometragem, estado geral e enquadramento de preço no mercado europeu.
        <strong style="display:block;margin-top:8px;color:#111111;">O objetivo não é encontrar o mais barato, mas sim o melhor negócio possível.</strong>
    @endcomponent

    @component('emails.partials.card', ['title' => 'Acompanhamento Completo', 'tone' => 'accent'])
        O serviço inclui acompanhamento completo: pesquisa, validação da viatura, negociação, transporte, inspeção e legalização em Portugal.
        <strong style="display:block;margin-top:8px;color:#111111;">O cliente recebe sempre o valor final chave-na-mão, sem surpresas.</strong>
    @endcomponent

    @component('emails.partials.card', ['title' => 'Transparência Total', 'tone' => 'accent'])
        Os valores apresentados já incluem todos os custos associados ao processo de importação, incluindo ISV, transporte e legalização.
        <strong style="display:block;margin-top:8px;color:#111111;">Sempre que aplicável, o IUC também é considerado no valor final.</strong>
    @endcomponent

    @component('emails.partials.card', ['title' => 'Critério de Seleção', 'tone' => 'accent'])
        Nem todas as viaturas compensam importar.
        <strong style="display:block;margin-top:8px;color:#111111;">As sugestões enviadas refletem apenas oportunidades que fazem sentido em termos de preço, estado e histórico.</strong>
    @endcomponent

    @component('emails.partials.card', ['title' => 'Oportunidades Dinâmicas', 'tone' => 'accent'])
        As oportunidades apresentadas são dinâmicas e podem deixar de estar disponíveis sem aviso prévio, dado o ritmo do mercado europeu.
        <strong style="display:block;margin-top:8px;color:#111111;">Se algo lhe interessar, contacte-nos o mais rapidamente possível.</strong>
    @endcomponent

    <h2 style="margin:32px 0 8px;font-size:22px;line-height:1.3;color:#111111;text-align:center;">Pronto para importar o seu próximo carro?</h2>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#5f5f5f;text-align:center;">Entre em contacto connosco e receba uma cotação personalizada sem compromisso</p>

    @include('emails.partials.button', ['url' => 'https://wa.me/351928459346?text=Olá!%20Gostaria%20de%20saber%20mais%20sobre%20importação%20de%20veículos', 'label' => 'Falar no WhatsApp'])
    <div style="height:0;line-height:0;margin-top:-12px;"></div>
    @include('emails.partials.button', ['url' => 'https://izzycar.pt/formulario-importacao', 'label' => 'Pedir Cotação', 'variant' => 'secondary'])
@endsection
