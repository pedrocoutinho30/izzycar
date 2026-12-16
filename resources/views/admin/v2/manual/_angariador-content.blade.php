<div class="row g-4" id="manualTop">

    {{-- ═══════════════════════════════════════
         SIDEBAR — Índice
    ═══════════════════════════════════════ --}}
    <div class="col-lg-3">
        <div class="modern-card manual-sidebar sticky-top" style="top: 80px;">
            <div class="modern-card-header">
                <h6 class="modern-card-title mb-0"><i class="bi bi-list-ul me-1"></i> Índice</h6>
            </div>
            <nav class="manual-nav p-2">
                @php
                $sectionGroups = [
                    'Comece Aqui' => [
                        ['id' => 'bem-vindo',      'icon' => 'bi-hand-thumbs-up',    'label' => 'Bem-vindo'],
                        ['id' => 'apresentacao',   'icon' => 'bi-megaphone',         'label' => 'Apresentar a Izzycar'],
                        ['id' => 'link',           'icon' => 'bi-link-45deg',        'label' => 'O Teu Link'],
                    ],
                    'Como Funciona' => [
                        ['id' => 'lead-criada',    'icon' => 'bi-inbox',             'label' => 'Como o Contacto Chega a Nós'],
                        ['id' => 'painel',         'icon' => 'bi-speedometer2',      'label' => 'O Meu Painel'],
                        ['id' => 'leads',          'icon' => 'bi-people',            'label' => 'As Minhas Leads'],
                        ['id' => 'processos',      'icon' => 'bi-check2-circle',     'label' => 'Processos'],
                    ],
                    'Comissões' => [
                        ['id' => 'comissoes',      'icon' => 'bi-cash-coin',         'label' => 'Comissões'],
                    ],
                    'Regras' => [
                        ['id' => 'visibilidade',   'icon' => 'bi-eye',               'label' => 'O Que Podes Ver'],
                        ['id' => 'deveres',        'icon' => 'bi-clipboard-check',   'label' => 'Os Teus Deveres'],
                    ],
                ];
                @endphp
                @foreach($sectionGroups as $groupLabel => $items)
                <div class="manual-nav__group-title">{{ $groupLabel }}</div>
                @foreach($items as $s)
                <a href="#{{ $s['id'] }}" class="manual-nav__item">
                    <i class="bi {{ $s['icon'] }}"></i>
                    {{ $s['label'] }}
                </a>
                @endforeach
                @endforeach
            </nav>
        </div>
    </div>

    {{-- ═══════════════════════════════════════
         CONTEÚDO
    ═══════════════════════════════════════ --}}
    <div class="col-lg-9">

        {{-- ── BEM-VINDO ── --}}
        <div class="manual-section modern-card mb-4" id="bem-vindo">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-hand-thumbs-up"></i> Bem-vindo à Izzycar</h4>
            </div>
            <div class="manual-section__body">
                <p>Este manual explica tudo o que precisas de saber para trabalhar como <strong>angariador Izzycar</strong>: como apresentar o serviço, como funciona o teu link pessoal, como acompanhas o estado dos processos dos teus clientes e como e quando recebes a tua comissão.</p>
                <p>Como angariador, o teu papel é <strong>encontrar pessoas interessadas em importar um carro e colocá-las em contacto com a Izzycar através do teu link pessoal</strong>. A partir daí, a equipa Izzycar trata de todo o processo — pesquisa, negociação, transporte, legalização e entrega. A ti cabe angariar. Por razões de privacidade, a tua área na plataforma é apenas de consulta: vês se há um processo em curso, em que estado está e a tua comissão — mais nada.</p>
            </div>
        </div>

        {{-- ── APRESENTAÇÃO ── --}}
        <div class="manual-section modern-card mb-4" id="apresentacao">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-megaphone"></i> Como Apresentar a Izzycar</h4>
            </div>
            <div class="manual-section__body">
                <p>Cada angariador apresenta a Izzycar à sua maneira — é a tua relação com a pessoa que conta. Não há um texto oficial para copiar. Fica só o essencial:</p>

                <h6 class="manual-topic">Algumas luzes</h6>
                <ul>
                    <li>A Izzycar trata de todo o processo de importação, do início ao fim: pesquisa, transporte, legalização e entrega.</li>
                    <li>O serviço é transparente e acompanhado de perto pela equipa Izzycar.</li>
                    <li>Pedir uma proposta é simples e <strong>não é um compromisso de compra</strong>: basta preencher o formulário através do teu link.</li>
                </ul>

                <h6 class="manual-topic">O que não fazer</h6>
                <ul>
                    <li><strong>Não indiques valores</strong> nem garantas preços — quem apresenta a proposta é sempre a equipa Izzycar.</li>
                    <li><strong>Nunca inventes informações</strong> sobre prazos, garantias ou condições.</li>
                    <li>A negociação é feita pela equipa Izzycar, nunca por ti.</li>
                </ul>
            </div>
        </div>

        {{-- ── O TEU LINK ── --}}
        <div class="manual-section modern-card mb-4" id="link">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-link-45deg"></i> O Teu Link de Angariador</h4>
                <a href="{{ route('admin.angariador.dashboard') }}" class="btn btn-sm btn-primary-modern">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver o meu link
                </a>
            </div>
            <div class="manual-section__body">
                <p>Cada angariador tem um <strong>código pessoal e único</strong>. Esse código é o que garante que qualquer lead que chegue através de ti fica associada a ti — e é isso que determina a tua comissão.</p>

                <h6 class="manual-topic">Onde encontrar o teu link</h6>
                <p>O teu link está sempre disponível em <strong>O Meu Painel</strong>, com um botão para copiar. Tem este formato:</p>
                <p><code>https://izzycar.pt/formulario-importacao?angariador=O_TEU_CODIGO</code></p>

                <div class="alert alert-danger py-2 small">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    <strong>Regra de ouro:</strong> Deves <strong>sempre</strong> enviar o formulário através deste link, nunca o link genérico do site. Se enviares o link errado (sem o teu código), a lead não fica associada a ti e não gera comissão — mesmo que tenhas sido tu a angariá-la.
                </div>

                <h6 class="manual-topic">Como funciona por dentro</h6>
                <ul>
                    <li>Quando alguém abre o teu link, o código fica guardado no telemóvel/computador da pessoa durante 30 dias — mesmo que ela não preencha o formulário de imediato.</li>
                    <li>Se a mesma pessoa preencher o formulário mais tarde (dentro desses 30 dias), a lead continua associada a ti.</li>
                    <li>Se alguém já tiver aberto o link de outro angariador antes do teu, a lead fica associada ao <strong>primeiro</strong> angariador — não é possível "roubar" uma lead já atribuída.</li>
                </ul>
            </div>
        </div>

        {{-- ── COMO O CONTACTO CHEGA A NÓS ── --}}
        <div class="manual-section modern-card mb-4" id="lead-criada">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-inbox"></i> Como o Contacto Chega a Nós</h4>
            </div>
            <div class="manual-section__body">
                <p>Quando o cliente preenche o <strong>formulário de importação</strong> através do teu link:</p>
                <ol>
                    <li>É criado um registo na plataforma, com o teu código de angariador associado.</li>
                    <li>O cliente recebe automaticamente um email de confirmação do pedido.</li>
                    <li>A equipa Izzycar é notificada e trata de tudo a partir daí: contacto, pesquisa, cotação e negociação.</li>
                </ol>
                <p>Tu <strong>não vês</strong> os contactos do cliente, o pedido nem a cotação — só o nome, em <strong>As Minhas Leads</strong>. O teu painel apenas passa a contar o pedido, e mostra o processo quando o cliente avança.</p>

                <h6 class="manual-topic">E se a pessoa já for cliente?</h6>
                <p>Se o email e o telefone já corresponderem a um registo existente na Izzycar (por exemplo, a pessoa já tinha pedido uma proposta antes, por outra via), o sistema não cria duplicados e a administração decide manualmente a atribuição.</p>
                <div class="alert alert-info py-2 small">
                    <i class="bi bi-lightbulb me-1"></i>
                    Se angariares alguém que já é (ou já foi) cliente Izzycar por outra via, a atribuição desse caso pode não ser tua.
                </div>
            </div>
        </div>

        {{-- ── O MEU PAINEL ── --}}
        <div class="manual-section modern-card mb-4" id="painel">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-speedometer2"></i> O Meu Painel</h4>
                <a href="{{ route('admin.angariador.dashboard') }}" class="btn btn-sm btn-primary-modern">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ir para o módulo
                </a>
            </div>
            <div class="manual-section__body">
                <p>É a tua página inicial. Mostra apenas números e o essencial:</p>
                <ul>
                    <li><strong>O teu link de angariador</strong>, sempre pronto a copiar.</li>
                    <li><strong>Pedidos de cotação</strong> — quantos pedidos chegaram através do teu link (só o número).</li>
                    <li><strong>Processos</strong> — total, em curso e concluídos.</li>
                    <li><strong>Comissão pendente</strong> e <strong>recebida</strong>, com acesso ao detalhe.</li>
                    <li><strong>O teu contrato</strong> de angariação assinado, quando estiver carregado.</li>
                </ul>
            </div>
        </div>

        {{-- ── AS MINHAS LEADS ── --}}
        <div class="manual-section modern-card mb-4" id="leads">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-people"></i> As Minhas Leads</h4>
                <a href="{{ route('admin.angariador.leads') }}" class="btn btn-sm btn-primary-modern">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ir para o módulo
                </a>
            </div>
            <div class="manual-section__body">
                <p>Lista das pessoas que chegaram através do teu link. De cada uma vês apenas o <strong>nome</strong>, a data e uma indicação de se <strong>já foi enviada uma cotação</strong> (ou se já há processo iniciado).</p>
                <div class="alert alert-info py-2 small">
                    <i class="bi bi-shield-lock me-1"></i>
                    Não vês a cotação, o seu valor, nem contactos ou notas do cliente.
                </div>
            </div>
        </div>

        {{-- ── PROCESSOS ── --}}
        <div class="manual-section modern-card mb-4" id="processos">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-check2-circle"></i> Processos</h4>
                <a href="{{ route('admin.angariador.convertidas') }}" class="btn btn-sm btn-primary-modern">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ir para o módulo
                </a>
            </div>
            <div class="manual-section__body">
                <p>Um processo só aparece quando o <strong>cliente aceita a cotação</strong>. Até lá, essa pessoa aparece apenas em <strong>As Minhas Leads</strong>.</p>
                <p>Em cada processo vês o <strong>nome do cliente</strong>, o <strong>veículo</strong>, a <strong>data de início</strong> e o <strong>estado</strong>, com a data em que cada etapa foi atingida: Iniciada, Negociação Carro, Pagamento do Carro, Transporte, IPO, DAV, ISV, Matriculação, IMT, Entrega, Registo automóvel e Concluído. Se o processo for <strong>cancelado</strong>, aparece como Cancelada, com o <strong>motivo</strong> indicado pela Izzycar, e a comissão desse processo deixa de existir.</p>
                <div class="alert alert-info py-2 small">
                    <i class="bi bi-shield-lock me-1"></i>
                    Não vês valores (nem o da cotação), custos, nem os contactos do cliente. Só aparecem os processos dos clientes que vieram pelo teu link.
                </div>
            </div>
        </div>

        {{-- ── COMISSÕES ── --}}
        <div class="manual-section modern-card mb-4" id="comissoes">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-cash-coin"></i> Comissões</h4>
                <a href="{{ route('admin.angariador.comissoes') }}" class="btn btn-sm btn-primary-modern">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ir para o módulo
                </a>
            </div>
            <div class="manual-section__body">
                <p>A tua comissão tem um <strong>valor fixo</strong>, definido individualmente pela administração — não depende do preço do carro. O valor de referência é <strong>100 €</strong> por cada processo, mas pode ser ajustado caso a caso. É gerada automaticamente quando o cliente aceita a cotação.</p>

                <h6 class="manual-topic">Quando é paga</h6>
                <ul>
                    <li>A comissão fica <strong>pendente</strong> desde que o processo começa.</li>
                    <li>É paga quando o processo chega ao estado <strong>"Entrega"</strong> (o carro é entregue ao cliente).</li>
                    <li>A administração compromete-se a efetuar o pagamento até <strong>48 horas</strong> após esse momento.</li>
                    <li>Se o processo for <strong>cancelado</strong>, a comissão deixa de existir. O motivo fica visível no processo e na lista de comissões.</li>
                </ul>

                <h6 class="manual-topic">Comprovativo</h6>
                <p>Quando a comissão é marcada como paga, a administração pode anexar um comprovativo de transferência. Se existir, verás um ícone de clip junto à data de pagamento.</p>

            </div>
        </div>

        {{-- ── O QUE PODES VER ── --}}
        <div class="manual-section modern-card mb-4" id="visibilidade">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-eye"></i> O Que Podes e Não Podes Ver</h4>
            </div>
            <div class="manual-section__body">
                <h6 class="manual-topic">Podes ver</h6>
                <ul>
                    <li>O teu link de angariador e o número de pedidos que chegaram por ele.</li>
                    <li>As tuas leads (só o nome) e se já foi enviada uma cotação.</li>
                    <li>Os processos dos teus clientes: nome, veículo, estado e datas das etapas.</li>
                    <li>As tuas comissões — valor, estado (pendente/paga) e comprovativo, quando existir.</li>
                    <li>O teu contrato de angariação.</li>
                </ul>

                <h6 class="manual-topic">Não podes ver</h6>
                <ul>
                    <li>Contactos (email, telefone), notas ou histórico dos clientes — nem dos que vieram pelo teu link.</li>
                    <li>As cotações, o seu valor ou o seu link, antes ou depois de o cliente aceitar.</li>
                    <li>Margens, custos, a divisão dos custos (transporte, ISV, IPO…) ou qualquer valor interno da Izzycar.</li>
                    <li>Processos ou comissões de outros angariadores.</li>
                    <li>Qualquer outro módulo do backoffice.</li>
                </ul>
                <p class="small text-muted mb-0">A Izzycar limita o acesso ao mínimo necessário para proteger os dados dos clientes e o próprio negócio.</p>
            </div>
        </div>

        {{-- ── OS TEUS DEVERES ── --}}
        <div class="manual-section modern-card mb-4" id="deveres">
            <div class="modern-card-header manual-section__header">
                <h4 class="manual-section__title"><i class="bi bi-clipboard-check"></i> Os Teus Deveres como Angariador Izzycar</h4>
            </div>
            <div class="manual-section__body">
                <ol>
                    <li><strong>Usar sempre o teu link pessoal</strong> ao partilhar o formulário de importação — nunca o link genérico do site.</li>
                    <li><strong>Apresentar a Izzycar</strong> com as tuas palavras, sem indicar valores, prazos ou condições que não sejam confirmados pela Izzycar.</li>
                    <li><strong>Não tratar comercialmente</strong> o cliente por conta própria (negociação, valores, promessas) — esse trabalho é sempre da equipa Izzycar.</li>
                    <li><strong>Respeitar a confidencialidade</strong> dos dados dos clientes e das informações a que tens acesso.</li>
                    <li><strong>Comunicar com a administração</strong> sempre que surgir uma dúvida ou uma situação fora do previsto neste manual.</li>
                </ol>
            </div>
        </div>

        <div class="text-center text-muted small py-3">
            <a href="#manualTop" class="text-muted"><i class="bi bi-arrow-up-circle me-1"></i>Voltar ao topo</a>
        </div>

    </div>{{-- /col-lg-9 --}}
</div>

@push('styles')
<style>
.manual-sidebar { border: none; }
.manual-nav { display: flex; flex-direction: column; gap: .15rem; }
.manual-nav__group-title {
    font-size: .7rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .06em; color: #bbb;
    padding: .75rem .75rem .25rem;
}
.manual-nav__group-title:first-child { padding-top: .25rem; }
.manual-nav__item {
    display: flex; align-items: center; gap: .6rem;
    padding: .45rem .75rem; border-radius: 6px;
    font-size: .83rem; color: #555; text-decoration: none;
    transition: background .15s, color .15s;
}
.manual-nav__item:hover,
.manual-nav__item.active { background: #f3f3f3; color: var(--admin-primary, #c00); }
.manual-nav__item i { font-size: .9rem; flex-shrink: 0; color: #aaa; }
.manual-nav__item:hover i,
.manual-nav__item.active i { color: var(--admin-primary, #c00); }

.manual-section__header {
    display: flex; align-items: center;
    justify-content: space-between; flex-wrap: wrap; gap: .5rem;
}
.manual-section__title {
    font-size: 1.1rem; font-weight: 700; margin: 0;
    display: flex; align-items: center; gap: .5rem;
    color: #222;
}
.manual-section__title i { color: var(--admin-primary, #c00); }
.manual-section__body { padding: 1.25rem; font-size: .88rem; line-height: 1.7; }
.manual-section__body p { margin-bottom: .75rem; color: #444; }
.manual-section__body ul,
.manual-section__body ol { padding-left: 1.4rem; color: #444; margin-bottom: .75rem; }
.manual-section__body li { margin-bottom: .3rem; }

.manual-topic {
    font-size: .78rem; text-transform: uppercase; letter-spacing: .06em;
    color: #aaa; font-weight: 700; margin: 1.1rem 0 .5rem;
    padding-bottom: .3rem; border-bottom: 1px solid #f0f0f0;
}

.manual-quote {
    background: #fafafa; border-left: 3px solid var(--admin-primary, #c00);
    padding: 1rem 1.25rem; margin: .5rem 0 1rem; font-size: .85rem;
    color: #333; border-radius: 0 8px 8px 0;
}

.manual-screenshot {
    margin: 1rem 0 1.25rem;
}
.manual-screenshot img {
    max-width: 100%; border: 1px solid #e5e5e5; border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,.06); display: block;
}
.manual-screenshot figcaption {
    font-size: .78rem; color: #999; margin-top: .4rem; text-align: center;
}

.manual-nav__item.is-active {
    background: rgba(var(--admin-primary-rgb, 180,0,0), .08);
    color: var(--admin-primary, #c00);
    font-weight: 600;
}
.manual-nav__item.is-active i { color: var(--admin-primary, #c00); }
</style>
@endpush

@push('scripts')
<script>
(function() {
    const navItems = document.querySelectorAll('.manual-nav__item');
    const sections = document.querySelectorAll('.manual-section');

    function onScroll() {
        let current = '';
        sections.forEach(sec => {
            if (window.scrollY >= sec.offsetTop - 120) current = sec.id;
        });
        navItems.forEach(a => {
            const href = a.getAttribute('href').replace('#', '');
            a.classList.toggle('is-active', href === current);
        });
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();
</script>
@endpush