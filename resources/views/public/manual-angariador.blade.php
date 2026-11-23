@extends('layouts.iz')

{{-- Manual do angariador (AngariadorManualController@index, só com sessão; inalterado). Conteúdo igual ao da
     página antiga, em <details> (a primeira secção aberta). Mantém "noindex, follow". Os ícones Material
     Symbols (decorativos; a fonte não é carregada em layouts.iz) saíram. --}}
@section('title', 'Manual do Angariador - Izzycar')
@section('meta_description', 'Guia completo do programa de angariadores Izzycar: como apresentar o serviço, como funciona o teu link pessoal e como e quando recebes a tua comissão.')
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
                    <p>Este manual explica tudo o que precisas de saber para trabalhar como <strong>angariador Izzycar</strong>: como apresentar o serviço, como funciona o teu link pessoal, como acompanhar as tuas leads dentro da plataforma e como e quando recebes a tua comissão.</p>
                    <p>Como angariador, o teu papel é <strong>encontrar pessoas interessadas em importar um carro e colocá-las em contacto com a Izzycar através do teu link pessoal</strong>. A partir daí, a equipa Izzycar trata de todo o processo — pesquisa, negociação, transporte, legalização e entrega. A ti cabe angariar, acompanhar o contacto com a lead e não a deixar esfriar.</p>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">
                        Como Apresentar a Izzycar
                    </h3>
                    <p>Quando falares com um potencial cliente, usa sempre a mesma mensagem — já testada e pronta a usar. Podes adaptar o tom (WhatsApp, email, conversa presencial), mas <strong>mantém a informação sobre o serviço e o valor sempre igual</strong>, para que não haja expectativas erradas.</p>

                    <div class="iz-page-manual-quote-box">
                        <span class="iz-page-manual-quote-box__label">Texto de Apresentação</span>
                        <p>"Trabalhamos com um serviço completo de importação automóvel, acompanhado por nós do início ao fim, para que todo o processo seja simples e transparente.</p>
                        <p>O custo da importação varia consoante o veículo e a localização, mas o serviço inclui sempre: verificação do histórico, transporte, IPO, legalização completa e entrega. O valor ronda, em média, os <strong>2.500 €</strong>, acrescendo ISV e IUC apenas quando aplicável.</p>
                        <p>Se fizer sentido, posso enviar-lhe uma proposta sem compromisso. Basta preencher este formulário: [O TEU LINK]"</p>
                    </div>

                    <div class="iz-page-manual-callout">
                        <div>
                            <h4 class="iz-page-manual-callout__title">Regras Importantes</h4>
                            <ul>
                                <li><strong>Nunca garantas um preço final</strong> antes de a Izzycar enviar a proposta.</li>
                                <li><strong>Nunca inventes informações</strong> sobre prazos ou garantias.</li>
                                <li>O preenchimento do formulário <strong>não é um compromisso de compra</strong>.</li>
                                <li>A negociação final é feita pela equipa Izzycar, nunca por ti.</li>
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
                    <h3 class="iz-page-manual-topic-block__title">Como a Lead é Criada</h3>
                    <ol>
                        <li>É criado um registo na plataforma, com o teu código associado.</li>
                        <li>O cliente recebe automaticamente um email de confirmação.</li>
                        <li>A equipa Izzycar é notificada e começa a tratar o pedido.</li>
                        <li>A lead aparece de imediato em <strong>As Minhas Leads</strong>.</li>
                    </ol>
                    <div class="iz-page-manual-callout iz-page-manual-callout--info">
                        <p>Se a pessoa já for cliente, o sistema não cria duplicados. A administração analisa manualmente e decide a atribuição.</p>
                    </div>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">O Meu Painel</h3>
                    <p>A tua página inicial mostra um resumo de tudo o que precisas:</p>
                    <ul class="iz-page-manual-feature-list">
                        <li> O teu link de angariador</li>
                        <li> Leads Geradas &amp; Convertidas</li>
                        <li> Comissão Pendente &amp; Recebida</li>
                    </ul>
                    <figure class="iz-page-manual-screenshot">
                        <img src="{{ asset('img/manual/painel.png') }}" alt="O Meu Painel do angariador" loading="lazy" decoding="async">
                    </figure>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">As Minhas Leads</h3>
                    <p>Lista todas as pessoas que preencheram o formulário através do teu link. O tratamento comercial (pesquisa, negociação, proposta) é sempre feito pela equipa Izzycar — não pelo angariador.</p>
                    <figure class="iz-page-manual-screenshot">
                        <img src="{{ asset('img/manual/leads.png') }}" alt="Lista de leads do angariador" loading="lazy" decoding="async">
                    </figure>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Contactos e Follow-ups</h3>
                    <p>Dentro de cada lead, regista cada contacto (chamada, WhatsApp, email...) na Timeline &amp; Notas, e agenda sempre o próximo follow-up quando um assunto fica em aberto. Recebes um email automático no momento exato do follow-up agendado.</p>
                    <figure class="iz-page-manual-screenshot">
                        <img src="{{ asset('img/manual/contactos.png') }}" alt="Timeline e follow-up de uma lead" loading="lazy" decoding="async">
                    </figure>
                </section>

            </div>
        </details>

        {{-- ═══════════ PROPOSTAS & COMISSÕES ═══════════ --}}
        <details class="iz-page-manual-group">
            <summary class="iz-page-manual-group__summary">
                <h2 class="iz-page-manual-group__title">Cotações &amp; Comissões</h2>
                <span class="iz-faq__mark" aria-hidden="true"></span>
            </summary>
            <div class="iz-page-manual-group__body">

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Cotações</h3>
                    <p>Quando a equipa Izzycar envia uma cotação a uma das tuas leads, ela aparece aqui — com o mesmo documento/link que o cliente recebeu e o valor total. Não vês valores internos como margens ou custos de compra.</p>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Cotações convertidas</h3>
                    <p>Quando o cliente aceita a cotação, ela passa a cotação convertida. Vês o <strong>estado do processo</strong> (negociação, transporte, IPO, entrega…) e o <strong>valor final</strong>, quase como o cliente — sem a divisão dos custos (transporte, ISV, IPO, etc.). Só vês as dos clientes das tuas leads.</p>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Comissões</h3>
                    <p>A tua comissão tem um <strong>valor fixo</strong> (referência de 100 € por cotação convertida, ajustável caso a caso). É gerada automaticamente quando uma lead aceita a cotação.</p>
                    <div class="iz-page-manual-info-box">
                        <h4 class="iz-page-manual-info-box__title">Quando é Paga</h4>
                        <ul>
                            <li>Fica <strong>pendente</strong> desde a aceitação da cotação.</li>
                            <li>É paga quando o processo chega ao estado <strong>"Entrega"</strong>.</li>
                            <li>Pagamento efetuado até <strong>48 horas</strong> após a entrega.</li>
                        </ul>
                    </div>
                    <figure class="iz-page-manual-screenshot">
                        <img src="{{ asset('img/manual/comissoes.png') }}" alt="Página de comissões do angariador" loading="lazy" decoding="async">
                    </figure>
                </section>

                <section class="iz-page-manual-topic-block">
                    <h3 class="iz-page-manual-topic-block__title">Pedidos de importação</h3>
                    <p>Os pedidos de importação (formulários) submetidos através do teu link ficam dentro de cada lead, na página dessa lead, juntamente com as cotações e as cotações convertidas dela.</p>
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
                    <li><strong>Apresentar a Izzycar</strong> exatamente como descrito neste manual.</li>
                    <li><strong>Registar todos os contactos</strong> com cada lead na Timeline &amp; Notas.</li>
                    <li><strong>Agendar sempre um follow-up</strong> quando um assunto fica em aberto.</li>
                    <li><strong>Não tratar comercialmente</strong> a lead por conta própria.</li>
                    <li><strong>Respeitar a confidencialidade</strong> dos dados dos clientes.</li>
                </ol>
            </div>
        </details>

    </div>


    <div class="iz-page-manual-cta">
        <h2 class="iz-h2">Quero Ser Angariador Izzycar</h2>
        <p class="iz-lead">Se leste este manual e queres começar a angariar para a Izzycar, candidata-te — a administração analisa o teu registo e ativa a tua conta.</p>
        <x-iz.button :href="route('public.angariador.register')" icon="arrow-right">Candidatar-me a Angariador</x-iz.button>
    </div>
</x-iz.section>
@endsection
