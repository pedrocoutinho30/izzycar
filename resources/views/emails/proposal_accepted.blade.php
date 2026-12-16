@extends('emails.layouts.izzy')

@section('title', ($forAngariador ?? false) ? 'Cliente Aceitou a Proposta' : 'Proposta Aceite')

@section('eyebrow', ($forAngariador ?? false) ? 'Já pode acompanhar o processo de importação' : 'O seu processo de importação vai começar')

@section('heading', ($forAngariador ?? false) ? 'O Cliente Aceitou a Proposta!' : 'Proposta Aceite!')

@section('footer_note', 'Este é um email automático. Para responder, utilize geral@izzycar.pt')

@section('content')
    @if($forAngariador ?? false)
        <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#111111;">Boas notícias!</p>
        <p style="margin:0 0 24px;">
            O cliente <strong style="color:#111111;">{{ $data['client_name'] }}</strong> acabou de aceitar a cotação de uma das suas leads.
            A partir de agora pode acompanhar o progresso do processo de importação — transporte, legalização e entrega —
            sempre que quiser, no seu painel, através do botão mais abaixo (precisa de iniciar sessão).
        </p>
    @else
        <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#111111;">Olá, {{ $data['client_name'] }}!</p>
        <p style="margin:0 0 24px;">
            Acabou de aceitar a cotação feita pela <strong style="color:#111111;">Izzycar</strong> para a importação do seu novo carro.
            Estamos muito felizes por continuar este processo consigo — faltam apenas alguns passos para o seu carro
            chegar até si.
        </p>
    @endif

    @include('emails.partials.rows', ['title' => 'O Seu Carro', 'rows' => [
        ['Marca', $data['brand']],
        ['Modelo', $data['model']],
        ['Versão', $data['version']],
    ]])

    @if(!empty($data['car_image']))
        <img src="{{ url($data['car_image']) }}" alt="{{ $data['brand'] }} {{ $data['model'] }}" width="520" style="display:block;width:100%;max-width:100%;height:auto;border-radius:8px;margin:0 0 24px;">
    @endif

    @if($forAngariador ?? false)
        @component('emails.partials.card', ['tone' => 'accent'])
            Não precisa de fazer mais nada — a Izzycar trata de todo o processo com o cliente. Este acesso é só para acompanhar o estado.
        @endcomponent
    @else
        @component('emails.partials.step', ['n' => 1, 'title' => 'Assine o contrato em anexo'])
            Vai encontrar o contrato entre si e a Izzycar em PDF, junto a este email.
        @endcomponent
        @component('emails.partials.step', ['n' => 2, 'title' => 'Envie o contrato assinado e o seu cartão de cidadão'])
            Pode enviar por <strong>email</strong> ou <strong>WhatsApp</strong>, como lhe for mais conveniente.
        @endcomponent
        @component('emails.partials.step', ['n' => 3, 'title' => 'Efetue a transferência de 60% do valor do serviço'])
            O processo de importação arranca com a maior brevidade possível assim que recebermos o comprovativo.
        @endcomponent

        <div style="height:8px;line-height:8px;font-size:8px;">&nbsp;</div>
        @component('emails.partials.card', ['tone' => 'note'])
            <strong style="color:#111111;">Nota importante:</strong> assim que a transferência de 60% do valor do serviço for recebida, o processo será iniciado de imediato.
        @endcomponent
    @endif

    @if(!empty($tracking_url))
        @include('emails.partials.button', ['url' => $tracking_url, 'label' => 'Acompanhar o Processo'])
        <p style="margin:0 0 24px;font-size:13px;line-height:1.5;color:#5f5f5f;text-align:center;word-break:break-all;">{{ $tracking_url }}</p>
    @endif

    <p style="margin:0;font-size:14px;line-height:1.6;color:#5f5f5f;text-align:center;">
        Tem alguma dúvida? Fale connosco:
        <a href="mailto:geral@izzycar.pt" style="color:#92642D;font-weight:700;">geral@izzycar.pt</a>
    </p>
@endsection
