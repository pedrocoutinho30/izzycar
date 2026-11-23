@extends('layouts.iz')

{{-- Programa de angariadores (AngariadorManualController@landing, inalterado). Texto igual ao da página antiga.
     Indexável como antes; SEO via x-iz.seo (acrescenta canonical e OG). --}}
@section('seo')
<x-iz.seo title="Torna-te Angariador Izzycar | Ganha Comissões a Indicar Importações"
          description="Conhece pessoas interessadas em importar um carro? Torna-te angariador Izzycar: partilha o teu link pessoal e recebe uma comissão por cada negócio fechado. A Izzycar trata de todo o resto."
          :canonical="route('public.angariador.landing')" />
@endsection

@section('content')
<x-iz.section tone="soft" class="iz-service__hero">
    <header class="iz-service__head">
        <p class="iz-eyebrow">Programa de Angariadores</p>
        <h1 class="iz-h1 iz-service__title">Torna-te Angariador Izzycar</h1>
        <p class="iz-lead iz-service__lead">Não precisas de saber nada sobre importação de carros. Só precisas de conhecer pessoas interessadas — nós tratamos de tudo o resto, da pesquisa à entrega chave na mão.</p>
        <div class="iz-actions iz-service__actions">
            <x-iz.button :href="route('public.angariador.register')" icon="arrow-right">Candidatar-me a Angariador</x-iz.button>
            <x-iz.button href="#como-funciona" variant="secondary">Ver Como Funciona</x-iz.button>
        </div>
    </header>
</x-iz.section>

<x-iz.section>
    <x-iz.heading eyebrow="Porque Ser Angariador" title="Uma Forma Simples de Ganhar Dinheiro Extra" subtitle="Angarias contactos, a Izzycar fecha o negócio." />
    <div class="iz-grid iz-grid--4">
        <x-iz.feature title="Zero Conhecimento Técnico" text="Não precisas de entender de carros, impostos ou importação. A nossa equipa trata de toda a pesquisa, negociação, transporte e legalização." />
        <x-iz.feature title="O Teu Link Pessoal" text="Recebes um código único. Qualquer pessoa que preencha o formulário através do teu link fica associada a ti durante 30 dias." />
        <x-iz.feature title="Comissão Por Cada Negócio" text="Recebes uma comissão fixa por cada proposta convertida em negócio, paga até 48 horas após a entrega do veículo ao cliente." />
        <x-iz.feature title="Tudo Num Painel" text="Acompanhas as tuas leads, o estado de cada proposta e a tua comissão pendente e recebida, tudo num único painel." />
    </div>
</x-iz.section>

<x-iz.section tone="soft" id="como-funciona">
    <x-iz.heading eyebrow="Como Funciona" title="Do Registo à Comissão em 4 Passos" subtitle="Sem burocracia, sem necessidade de dedicação a tempo inteiro." />
    <ol class="iz-step-list">
        <x-iz.step :n="1" title="Candidata-te" text="Preenches o formulário de candidatura. A nossa equipa analisa o teu registo e ativa a tua conta." />
        <x-iz.step :n="2" title="Recebe o Teu Link" text="Depois de aprovado, recebes um código pessoal e um link único para partilhares com quem conheces." />
        <x-iz.step :n="3" title="Partilha e Acompanha" text="Envias o teu link a quem tem interesse em importar um carro e acompanhas cada lead e proposta no teu painel." />
        <x-iz.step :n="4" title="Recebe a Tua Comissão" text="Quando o negócio se fecha e o carro é entregue, a tua comissão é paga até 48 horas depois." />
    </ol>
</x-iz.section>

<x-iz.section width="narrow">
    <div class="iz-page-commission">
        <p class="iz-page-commission__value">100€</p>
        <p class="iz-page-commission__label">por cada proposta convertida em negócio</p>
        <p class="iz-page-commission__note">Valor de referência, gerado automaticamente quando a lead aceita a proposta e pago até 48h após a entrega do veículo.</p>
    </div>
</x-iz.section>

<x-iz.section tone="soft" width="narrow">
    <x-iz.heading eyebrow="O Teu Painel" title="Tudo o Que Precisas, Num Só Lugar" subtitle='Sem folhas de cálculo, sem perguntar "em que ponto está a minha lead?".' />
    <x-iz.check-list :items="['O teu link de angariador', 'Leads Geradas & Convertidas', 'Comissão Pendente & Recebida']" />
</x-iz.section>

<x-iz.cta-band title="Pronto Para Começares a Ganhar?" text="Candidata-te agora — a nossa equipa analisa o teu registo e entra em contacto para ativar a tua conta.">
    <x-iz.button :href="route('public.angariador.register')" icon="arrow-right">Candidatar-me a Angariador</x-iz.button>
    <x-iz.button :href="route('public.manual.angariador')" variant="secondary">Já Sou Angariador — Ver Manual</x-iz.button>
    <p class="iz-page-login">Já tens conta? <a href="{{ route('login') }}">Iniciar Sessão</a></p>
</x-iz.cta-band>
@endsection
