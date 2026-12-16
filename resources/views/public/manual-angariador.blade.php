@extends('layouts.iz')

{{-- Manual do angariador (AngariadorManualController@index, só com sessão; inalterado). Conteúdo igual ao da
     página antiga, em <details> (a primeira secção aberta). Mantém "noindex, follow". Os ícones Material
     Symbols (decorativos; a fonte não é carregada em layouts.iz) saíram. --}}
@section('seo')
<x-iz.seo :canonical="route('public.manual.angariador')" />
@endsection
@section('robots', 'noindex, follow')

@section('content')
<x-iz.section tone="soft" class="iz-service__hero">
    <header class="iz-service__head">
        <h1 class="iz-h1 iz-service__title">Manual do Angariador</h1>
        <p class="iz-lead iz-service__lead">Guia completo do programa de angariadores Izzycar</p>
    </header>
</x-iz.section>

<x-iz.section width="narrow" class="iz-page-manual">
    <div class="iz-page-manual-accordion">

        {{-- ═══════════ COMECE AQUI ═══════════ --}}
        <details class="iz-page-manual-group" open>
            <summary class="iz-page-manual-group__summary">
                <h2 class="iz-page-manual-group__title">Comece Aqui</h2>
                <span class="iz-faq__mark" aria-hidden="true"></span>
            </summary>
            <div class="iz-page-manual-group__body">

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">
                        Bem-vindo à Izzycar
                    </h3>
                    <p>Este manual explica tudo o que precisas de saber para trabalhar como <strong>angariador Izzycar</strong>: como apresentar o serviço, como funciona o teu link pessoal, como acompanhas o estado dos processos dos teus clientes e como e quando recebes a tua comissão.</p>
                    <p>Como angariador, o teu papel é <strong>encontrar pessoas interessadas em importar um carro e colocá-las em contacto com a Izzycar através do teu link pessoal</strong>. A partir daí, a equipa Izzycar trata de todo o processo — pesquisa, negociação, transporte, legalização e entrega. A ti cabe angariar. Por razões de privacidade, a tua área na plataforma é apenas de consulta: vês se há um processo em curso, em que estado está e a tua comissão — mais nada.</p>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">
                        Como Apresentar a Izzycar
                    </h3>
                    <p>Cada angariador apresenta a Izzycar à sua maneira — é a tua relação com a pessoa que conta. Não há um texto oficial para copiar. Fica só o essencial:</p>

                    <div class="iz-page-manual-callout">
                        <div>
                            <h4 class="iz-page-manual-callout__title">Algumas Luzes</h4>
                            <ul>
                                <li>A Izzycar trata de todo o processo de importação, do início ao fim: pesquisa, transporte, legalização e entrega.</li>
                                <li>O serviço é transparente e acompanhado de perto pela equipa Izzycar.</li>
                                <li>Pedir uma proposta é simples e <strong>não é um compromisso de compra</strong>: basta preencher o formulário através do teu link.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="iz-page-manual-callout">
                        <div>
                            <h4 class="iz-page-manual-callout__title">O Que Não Fazer</h4>
                            <ul>
                                <li><strong>Não indiques valores</strong> nem garantas preços: quem apresenta a proposta é sempre a equipa Izzycar.</li>
                                <li><strong>Nunca inventes informações</strong> sobre prazos, garantias ou condições.</li>
                                <li>A negociação é feita pela equipa Izzycar, nunca por ti.</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">
                        O Teu Link de Angariador
                    </h3>
                    <p>Cada angariador tem um <strong>código pessoal e único</strong>. Esse código garante que qualquer lead que chegue através de ti fica associada a ti.</p>

                    <div class="iz-page-manual-link-box">
                        <span class="iz-page-manual-link-box__label">O Teu Link (exemplo)</span>
                        <code class="iz-page-manual-link-box__code">https://izzycar.pt/formulario-importacao?angariador=O_TEU_CODIGO</code>
                    </div>

                    <div class="iz-page-manual-callout iz-page-manual-callout--gold">
                        <div>
                            <h4 class="iz-page-manual-callout__title">Regra de Ouro</h4>
                            <p>Deves <strong>sempre</strong> enviar o formulário através deste link. Se enviares o link errado (sem o teu código), a lead não fica associada a ti e não gera comissão.</p>
                        </div>
                    </div>

                    <p class="iz-page-manual-topic-block__note">Quando alguém abre o teu link, o código fica guardado 30 dias — mesmo que a pessoa não preencha o formulário de imediato. Se o link de outro angariador já tiver sido aberto antes do teu, a lead fica associada ao <strong>primeiro</strong>.</p>
                </section>

            </div>
        </details>

        {{-- ═══════════ COMO FUNCIONA ═══════════ --}}
        <details class="iz-page-manual-group">
            <summary class="iz-page-manual-group__summary">
                <h2 class="iz-page-manual-group__title">Como Funciona</h2>
                <span class="iz-faq__mark" aria-hidden="true"></span>
            </summary>
            <div class="iz-page-manual-group__body">

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Como o Contacto Chega a Nós</h3>
                    <ol>
                        <li>É criado um registo na plataforma, com o teu código associado.</li>
                        <li>O cliente recebe automaticamente um email de confirmação.</li>
                        <li>A equipa Izzycar é notificada e trata de tudo: contacto, pesquisa, cotação e negociação.</li>
                    </ol>
                    <div class="iz-page-manual-callout iz-page-manual-callout--info">
                        <p>Tu <strong>não vês</strong> os contactos do cliente, o pedido nem a cotação — só o nome, em <strong>As Minhas Leads</strong>. Se a pessoa já for cliente, o sistema não cria duplicados e a administração decide manualmente a atribuição.</p>
                    </div>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">O Meu Painel</h3>
                    <p>A tua página inicial mostra apenas números e o essencial:</p>
                    <ul class="iz-page-manual-feature-list">
                        <li> O teu link de angariador</li>
                        <li> Pedidos de cotação recebidos pelo teu link (só o número)</li>
                        <li> Processos: total, em curso e concluídos</li>
                        <li> Comissão Pendente &amp; Recebida</li>
                        <li> O teu contrato de angariação</li>
                    </ul>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">As Minhas Leads</h3>
                    <p>Lista das pessoas que chegaram através do teu link. De cada uma vês apenas o <strong>nome</strong>, a data e uma indicação de se <strong>já foi enviada uma cotação</strong> (ou se já há processo iniciado). Não vês a cotação, o seu valor, nem contactos ou notas.</p>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Processos</h3>
                    <p>Um processo só aparece quando o <strong>cliente aceita a cotação</strong>. Até lá, essa pessoa aparece apenas em As Minhas Leads.</p>
                    <p>Em cada processo vês o <strong>nome do cliente</strong>, o <strong>veículo</strong>, a data de início e o <strong>estado</strong> (Iniciada, Negociação Carro, Pagamento do Carro, Transporte, IPO, DAV, ISV, Matriculação, IMT, Entrega, Registo automóvel, Concluído), com a data de cada etapa. Se o processo for <strong>cancelado</strong>, aparece como Cancelada, com o <strong>motivo</strong> indicado pela Izzycar, e a comissão desse processo deixa de existir.</p>
                    <div class="iz-page-manual-callout iz-page-manual-callout--info">
                        <p>Não vês valores (nem o da cotação), custos, nem os contactos do cliente. Só aparecem os processos dos clientes que vieram pelo teu link.</p>
                    </div>
                </section>

            </div>
        </details>

        {{-- ═══════════ COMISSÕES ═══════════ --}}
        <details class="iz-page-manual-group">
            <summary class="iz-page-manual-group__summary">
                <h2 class="iz-page-manual-group__title">Comissões</h2>
                <span class="iz-faq__mark" aria-hidden="true"></span>
            </summary>
            <div class="iz-page-manual-group__body">

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Comissões</h3>
                    <p>A tua comissão tem um <strong>valor fixo</strong> (referência de 100 € por processo, ajustável caso a caso). É gerada automaticamente quando o cliente aceita a cotação.</p>
                    <div class="iz-page-manual-info-box">
                        <h4 class="iz-page-manual-info-box__title">Quando é Paga</h4>
                        <ul>
                            <li>Fica <strong>pendente</strong> desde que o processo começa.</li>
                            <li>É paga quando o processo chega ao estado <strong>"Entrega"</strong>.</li>
                            <li>Pagamento efetuado até <strong>48 horas</strong> após a entrega.</li>
                            <li>Se o processo for <strong>cancelado</strong>, a comissão deixa de existir (o motivo fica visível no processo).</li>
                        </ul>
                    </div>
                </section>

            </div>
        </details>

        {{-- ═══════════ REGRAS ═══════════ --}}
        <details class="iz-page-manual-group">
            <summary class="iz-page-manual-group__summary">
                <h2 class="iz-page-manual-group__title">Deveres &amp; Regras</h2>
                <span class="iz-faq__mark" aria-hidden="true"></span>
            </summary>
            <div class="iz-page-manual-group__body">
                <ol class="iz-page-manual-rules-list">
                    <li><strong>Usar sempre o teu link pessoal</strong> ao partilhar o formulário.</li>
                    <li><strong>Apresentar a Izzycar</strong> com as tuas palavras, sem indicar valores, prazos ou condições que não sejam confirmados pela Izzycar.</li>
                    <li><strong>Não tratar comercialmente</strong> o cliente por conta própria.</li>
                    <li><strong>Respeitar a confidencialidade</strong> dos dados dos clientes.</li>
                </ol>
            </div>
        </details>

    </div>


    <div class="iz-page-manual-cta">
        <h2 class="iz-h2">Quero Ser Angariador Izzycar</h2>
        <p class="iz-lead">As contas de angariador são criadas pela administração. Se queres começar a angariar para a Izzycar, fala connosco.</p>
        <x-iz.button href="mailto:geral@izzycar.pt" icon="arrow-right">Contactar a Izzycar</x-iz.button>
    </div>
</x-iz.section>
@endsection
