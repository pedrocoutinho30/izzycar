@extends('emails.layouts.izzy')

@section('title', 'Quanto paga mesmo ao importar um carro?')

@section('preheader', 'A conta completa — ISV, IMT, IPO, transporte e tudo o mais — sem surpresas no final.')

@section('eyebrow', 'Guia de Custos 2025')

@section('subtitle', 'A conta completa — ISV, IMT, IPO, transporte e tudo o mais — sem surpresas no final.')

@section('tagline', 'Importação automóvel em Portugal')

@section('footer_note')
    Recebeu este email porque está na nossa lista de contactos.<br>
    <a href="{{ \App\Support\NewsletterLinks::unsubscribe($email ?? '') }}" style="color:#ffffff;text-decoration:underline;">Cancelar subscrição</a>
@endsection

@php
    $custos = [
        ['ISV', 'Imposto Sobre Veículos', 'O maior custo. Depende do CO₂, combustível e data de matrícula.'],
        ['Inspeção de Origem', 'No país de compra', 'Verificação do estado real do carro antes de comprar.'],
        ['Transporte', 'Origem → Portugal', 'Transporte seguro do carro desde o país de origem.'],
        ['IPO', 'Inspeção periódica', 'Inspeção obrigatória em Portugal para legalização.'],
        ['DAV', 'Declaração Aduaneira', 'Processamento aduaneiro do veículo importado.'],
        ['IMT + Registo Automóvel', 'Imposto e registo em Portugal', 'Taxa de transmissão e registo do veículo em seu nome no IMT.'],
        ['Matrícula', 'Chapas portuguesas', 'Novas chapas nacionais emitidas para o veículo.'],
    ];
@endphp

@section('content')
    <p style="margin:0 0 16px;">Olá</p>
    <p style="margin:0 0 16px;">
        A maioria das pessoas que nos contacta sabe mais ou menos quanto custa o carro que quer — mas não tem ideia do custo total até chegar a Portugal com matrícula nacional.
    </p>
    <p style="margin:0;">
        A diferença pode ser de <strong style="color:#111111;">3.000€ a 10.000€</strong>, consoante o veículo. Por isso, preparámos este guia com todos os custos reais, por ordem de impacto.
    </p>

    {{-- Secção 1: custos --}}
    @include('emails.partials.section-head', ['eyebrow' => 'Os custos', 'title' => 'O que paga além do carro'])
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 20px;border:1px solid #e8e4dd;border-radius:8px;">
        <tr>
            <td width="40%" bgcolor="#111111" style="width:40%;background-color:#111111;padding:11px 16px;font-size:12px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#bdb6aa;border-radius:8px 0 0 0;">Custo</td>
            <td bgcolor="#111111" style="background-color:#111111;padding:11px 16px;font-size:12px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#bdb6aa;border-radius:0 8px 0 0;">O que é</td>
        </tr>
        @foreach($custos as $c)
        <tr>
            <td valign="top" bgcolor="{{ $loop->odd ? '#ffffff' : '#faf8f5' }}" style="padding:13px 16px;background-color:{{ $loop->odd ? '#ffffff' : '#faf8f5' }};@if(! $loop->last) border-bottom:1px solid #e8e4dd; @endif">
                <p style="margin:0;font-size:15px;line-height:1.4;font-weight:700;color:{{ $loop->first ? '#92642D' : '#111111' }};">{{ $c[0] }}</p>
                <p style="margin:2px 0 0;font-size:12px;line-height:1.4;color:#5f5f5f;">{{ $c[1] }}</p>
            </td>
            <td valign="top" bgcolor="{{ $loop->odd ? '#ffffff' : '#faf8f5' }}" style="padding:13px 16px;background-color:{{ $loop->odd ? '#ffffff' : '#faf8f5' }};font-size:14px;line-height:1.5;color:#333333;@if(! $loop->last) border-bottom:1px solid #e8e4dd; @endif">{{ $c[2] }}</td>
        </tr>
        @endforeach
    </table>

    @component('emails.partials.card', ['tone' => 'note'])
        <strong style="display:block;margin-bottom:6px;color:#111111;">O ISV é o que mais varia — e onde está a maior diferença</strong>
        O ISV é calculado com base nas emissões de CO₂ e na cilindrada do motor. Um diesel com 150g CO₂ pode pagar 3–5× mais ISV do que um híbrido plug-in equivalente. Carros elétricos pagam ISV zero — e ainda têm IUC zero todos os anos, o que representa uma poupança adicional de 400€ a 600€/ano face a um carro a gasolina equivalente.
    @endcomponent

    {{-- Secção 2: exemplo real --}}
    @include('emails.partials.section-head', ['eyebrow' => 'Caso prático', 'title' => 'Mercedes EQS 450+ AMG Line · 2023 · Elétrico'])
    <p style="margin:0 0 12px;font-size:14px;line-height:1.5;color:#5f5f5f;">Elétrico · AMG Line · 80.000km · Origem: Alemanha</p>
    @include('emails.partials.rows', [
        'rows' => [
            ['Carro (origem)', '56.000€'],
            ['ISV', '0€'],
            ['Transporte, inspeção e legalização completa', '~2.200€'],
        ],
        'total' => ['Total em Portugal', '~58.200€'],
    ])
    @component('emails.partials.card', ['tone' => 'accent'])
        <p style="margin:0 0 4px;font-size:12px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#5f5f5f;">Preço equivalente em stand português</p>
        <p style="margin:0 0 10px;">O mesmo Mercedes EQS 450+ 2023 está a partir de <strong style="color:#111111;">70.000€</strong> no mercado nacional. Mais IUC: <strong style="color:#111111;">0€/ano</strong> para sempre.</p>
        <p style="margin:0;font-size:13px;color:#5f5f5f;">Poupança estimada</p>
        <p style="margin:0;font-size:24px;line-height:1.3;font-weight:700;color:#0f766e;">~11.800€</p>
    @endcomponent

    {{-- Secção 3: combustível vs ISV --}}
    @include('emails.partials.section-head', ['eyebrow' => 'Dica importante', 'title' => 'Como o combustível afeta o ISV'])
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 8px;">
        <tr>
            <td class="em-stack" valign="top" width="32%" bgcolor="#faf8f5" style="width:32%;background-color:#faf8f5;border:1px solid #e8e4dd;border-radius:8px;padding:16px;">
                <p style="margin:0 0 4px;font-size:15px;line-height:1.4;font-weight:700;color:#111111;">Diesel</p>
                <p style="margin:0;font-size:13px;line-height:1.5;color:#333333;">ISV mais elevado. CO₂ alto penaliza bastante.</p>
            </td>
            <td class="em-gap" width="2%" style="width:2%;">&nbsp;</td>
            <td class="em-stack" valign="top" width="32%" bgcolor="#faf8f5" style="width:32%;background-color:#faf8f5;border:1px solid #e8e4dd;border-radius:8px;padding:16px;">
                <p style="margin:0 0 4px;font-size:15px;line-height:1.4;font-weight:700;color:#111111;">Híbrido Plug-in</p>
                <p style="margin:0;font-size:13px;line-height:1.5;color:#333333;">ISV reduzido. Excelente custo-benefício na importação.</p>
            </td>
            <td class="em-gap" width="2%" style="width:2%;">&nbsp;</td>
            <td class="em-stack" valign="top" width="32%" bgcolor="#faf8f5" style="width:32%;background-color:#faf8f5;border:1px solid #e8e4dd;border-radius:8px;padding:16px;">
                <p style="margin:0 0 4px;font-size:15px;line-height:1.4;font-weight:700;color:#111111;">Elétrico</p>
                <p style="margin:0;font-size:13px;line-height:1.5;color:#333333;">ISV zero. IUC também zero. A opção mais vantajosa fiscalmente, de longe.</p>
            </td>
        </tr>
    </table>

    {{-- Secção 4: processo --}}
    @include('emails.partials.section-head', ['eyebrow' => 'Como trabalhamos', 'title' => 'O processo Izzycar, do início ao fim'])
    @component('emails.partials.step', ['n' => 1, 'title' => 'Pedido de cotação gratuita'])
        Diz-nos o carro que queres e respondemos em 24h com uma proposta detalhada e sem compromisso.
    @endcomponent
    @component('emails.partials.step', ['n' => 2, 'title' => 'Pesquisa e inspeção no país de origem'])
        Encontramos o carro, fazemos uma inspeção técnica presencial antes de qualquer pagamento.
    @endcomponent
    @component('emails.partials.step', ['n' => 3, 'title' => 'Transporte e legalização completa'])
        Tratamos de tudo — IPO, DAV, ISV, IMT, matrícula e registo. Acompanhas o processo em tempo real.
    @endcomponent
    @component('emails.partials.step', ['n' => 4, 'title' => 'Entrega com matrícula portuguesa'])
        Recebes o carro pronto a circular, legal, sem burocracia pendente e com toda a documentação.
    @endcomponent

    {{-- CTA --}}
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:32px 0 0;">
        <tr>
            <td align="center" bgcolor="#faf8f5" style="background-color:#faf8f5;border:1px solid #e8e4dd;border-radius:8px;padding:28px 24px;">
                <p style="margin:0 0 8px;font-size:12px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#92642D;">Sem compromisso · Resposta em 24h</p>
                <h2 style="margin:0 0 12px;font-size:22px;line-height:1.3;color:#111111;">Quer saber o custo total<br>do seu carro específico?</h2>
                <p style="margin:0;font-size:15px;line-height:1.6;color:#333333;">
                    Diz-nos marca, modelo, combustível e ano — e damos-te a conta completa, com ISV calculado e todos os custos discriminados.
                </p>
                @include('emails.partials.button', ['url' => 'https://izzycar.pt/formulario-importacao', 'label' => 'Pedir Cotação Gratuita'])
                <p style="margin:0;font-size:13px;line-height:1.5;color:#5f5f5f;">
                    Também pode simular os custos em <a href="https://izzycar.pt/simulador-custos" style="color:#92642D;text-decoration:underline;">izzycar.pt/simulador-custos</a>
                </p>
            </td>
        </tr>
    </table>
@endsection
