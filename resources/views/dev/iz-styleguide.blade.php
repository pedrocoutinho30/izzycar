{{-- Folha de estilos do design system (só APP_ENV=local, rota /_iz). Remover na Task 15. --}}
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Design system · Izzycar</title>
    <link rel="preload" href="{{ asset('fonts/montserrat/montserrat-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/izzy.css') }}">
    <script src="{{ asset('js/izzy.js') }}" defer></script>
    <style>
        .sg-swatches { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 16px; }
        .sg-swatch { border: 1px solid var(--iz-line); border-radius: var(--iz-radius); overflow: hidden; font-size: var(--iz-fs-xs); }
        .sg-swatch span { display: block; height: 64px; }
        .sg-swatch p { padding: 8px 12px; }
        .sg-label { font-size: var(--iz-fs-xs); color: var(--iz-muted); margin-bottom: 12px; }
        .sg-row + .sg-row { margin-top: 48px; }
        .sg-icons { display: flex; flex-wrap: wrap; gap: 24px; color: var(--iz-text); }
        .sg-icons figure { margin: 0; display: grid; justify-items: center; gap: 8px; font-size: var(--iz-fs-xs); color: var(--iz-muted); }
        .sg-bar { display: flex; align-items: center; justify-content: space-between; min-height: 72px; }
        .sg-bar strong { font-family: var(--iz-font-title); letter-spacing: 0.08em; }
    </style>
</head>
<body>
<a class="iz-skip-link" href="#conteudo">{{ __('site.a11y.skip') }}</a>

<header class="iz-header" data-header>
    <div class="iz-container sg-bar">
        <strong>IZZYCAR</strong>
        <a href="#sg-menu" class="iz-icon-btn" data-menu-toggle aria-controls="sg-menu" aria-expanded="false" aria-label="{{ __('site.a11y.menu_open') }}"><x-iz.icon name="menu" /></a>
    </div>
</header>
<div id="sg-menu" class="iz-menu" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="sg-bar">
        <strong>IZZYCAR</strong>
        <a href="#" class="iz-icon-btn" data-menu-close aria-label="{{ __('site.a11y.menu_close') }}"><x-iz.icon name="close" /></a>
    </div>
    <nav class="iz-stack" style="margin-top: 32px; font-family: var(--iz-font-title); font-size: 1.75rem; font-weight: 600;">
        <div><a href="#tipografia" style="color: inherit; text-decoration: none;">Importação</a></div>
        <div><a href="#tipografia" style="color: inherit; text-decoration: none;">Legalização</a></div>
        <div><a href="#tipografia" style="color: inherit; text-decoration: none;">Viaturas</a></div>
    </nav>
</div>

<main id="conteudo">
    <x-iz.section>
        <x-iz.breadcrumb :items="[['label' => 'Início', 'url' => '/'], ['label' => 'Design system']]" />
        <x-iz.heading as="h1" eyebrow="Design system" title="Importamos o seu carro. Tratamos de tudo." subtitle="Folha de referência de tokens e componentes do novo site. Página só local." />
        <div class="iz-actions">
            <x-iz.button href="#formulario" icon="arrow-right">Pedir proposta</x-iz.button>
            <x-iz.button href="#faq" variant="secondary">Como funciona</x-iz.button>
            <x-iz.button variant="ghost">Botão fantasma</x-iz.button>
            <x-iz.button disabled>Desativado</x-iz.button>
        </div>
    </x-iz.section>

    <x-iz.section tone="soft" id="tokens">
        <x-iz.heading eyebrow="Tokens" title="Cor" />
        <div class="sg-swatches">
            @foreach(['--iz-bg' => '#fff', '--iz-bg-soft' => '#faf8f5', '--iz-text' => '#111', '--iz-muted' => '#5f5f5f', '--iz-line' => '#e8e4dd', '--iz-line-strong' => '#8c857b', '--iz-accent' => '#92642D', '--iz-accent-light' => '#B59151', '--iz-danger' => '#b42318'] as $token => $hex)
            <div class="sg-swatch"><span style="background: var({{ $token }})"></span><p><code>{{ $token }}</code><br>{{ $hex }}</p></div>
            @endforeach
        </div>
    </x-iz.section>

    <x-iz.section id="tipografia">
        <div class="sg-row">
            <p class="sg-label">h1 · Montserrat 700 · clamp()</p>
            <p class="iz-h1" style="font-family: var(--iz-font-title); font-weight: 700; line-height: var(--iz-lh-tight);">Simples do início ao fim</p>
        </div>
        <div class="sg-row">
            <p class="sg-label">h2</p>
            <p class="iz-h2" style="font-family: var(--iz-font-title); font-weight: 700; line-height: var(--iz-lh-tight);">Como funciona</p>
        </div>
        <div class="sg-row">
            <p class="sg-label">h3</p>
            <p class="iz-h3" style="font-family: var(--iz-font-title);">Legalização em Portugal</p>
        </div>
        <div class="sg-row">
            <p class="sg-label">Lead · corpo · link-arrow</p>
            <p class="iz-lead">Procuramos a viatura, verificamos o histórico, tratamos do transporte e da legalização. Explicamos os custos antes de avançar.</p>
            <p style="margin-top: 16px; max-width: var(--iz-measure);">Texto de corpo em Open Sans, 17–18 px, entrelinha 1.65, largura máxima de 65 caracteres. <a href="#tipografia">Um link no texto</a> usa o bronze, com contraste AA sobre branco.</p>
            <p style="margin-top: 16px;"><x-iz.link-arrow href="#faq">Ver perguntas frequentes</x-iz.link-arrow></p>
        </div>
        <div class="sg-row">
            <p class="sg-label">Ícones (conjunto linear único)</p>
            <div class="sg-icons">
                @foreach(['shield', 'route', 'file-check', 'car', 'phone', 'mail', 'arrow-right', 'arrow-left', 'chevron-down', 'check', 'menu', 'close', 'whatsapp', 'search'] as $icon)
                <figure><x-iz.icon :name="$icon" size="28" /><figcaption>{{ $icon }}</figcaption></figure>
                @endforeach
            </div>
        </div>
    </x-iz.section>

    <x-iz.section tone="soft" id="servicos">
        <x-iz.heading eyebrow="Serviços" title="O que fazemos" subtitle="Três serviços, um só interlocutor." />
        <div class="iz-grid iz-grid--3">
            <x-iz.feature class="iz-reveal" icon="route" title="Importação" text="Encontramos a viatura certa na Europa e tratamos da compra e do transporte.">
                <x-iz.link-arrow href="#">Saber mais</x-iz.link-arrow>
            </x-iz.feature>
            <x-iz.feature class="iz-reveal" icon="file-check" title="Legalização" text="Tratamos da documentação até à matrícula portuguesa." />
            <x-iz.feature class="iz-reveal" icon="car" title="Viaturas" text="Viaturas importadas e legalizadas, prontas a entregar." />
        </div>
    </x-iz.section>

    <x-iz.section id="passos">
        <x-iz.heading eyebrow="Processo" title="Como funciona" align="center" />
        <ol class="iz-step-list">
            <x-iz.step class="iz-reveal" n="1" title="Pedido" text="Diga-nos o que procura." />
            <x-iz.step class="iz-reveal" n="2" title="Pesquisa e proposta" text="Enviamos opções com custos explicados." />
            <x-iz.step class="iz-reveal" n="3" title="Compra e transporte" text="Tratamos da compra e trazemos a viatura." />
            <x-iz.step class="iz-reveal" n="4" title="Legalização e entrega" text="Matrícula portuguesa e entrega." />
        </ol>
    </x-iz.section>

    <x-iz.section tone="soft" id="faq" width="narrow">
        <x-iz.heading eyebrow="FAQ" title="Perguntas frequentes" />
        @php
            $faq = [
                ['q' => 'Quanto tempo demora uma importação?', 'a' => 'Depende da viatura e do país de origem. Indicamos uma estimativa na proposta.'],
                ['q' => 'Tratam da legalização de viaturas que eu já comprei?', 'a' => 'Sim. A legalização pode ser pedida como serviço independente.'],
                ['q' => 'Os custos são explicados antes?', 'a' => new \Illuminate\Support\HtmlString('Sim. Pode simular no <a href="#">simulador de custos</a>.')],
            ];
        @endphp
        <x-iz.faq :open="0" :items="$faq" />
    </x-iz.section>

    <x-iz.section id="formulario" width="narrow">
        <x-iz.heading eyebrow="Formulário" title="Pedir proposta" subtitle="Sem JS todos os passos ficam visíveis; com JS avança passo a passo." />
        <form action="#" method="get" novalidate>
            <x-iz.form-steps :steps="['Identificação', 'O que procura', 'Confirmação']">
                <fieldset class="iz-steps__panel" data-step="1">
                    <legend>Identificação</legend>
                    <x-iz.field name="name" label="Nome" required autocomplete="name" />
                    <x-iz.field name="phone" label="Telefone" type="tel" hint="Com indicativo, se não for português." required autocomplete="tel" />
                    <x-iz.field name="email" label="Email" type="email" error="Indique um email válido." autocomplete="email" />
                </fieldset>
                <fieldset class="iz-steps__panel" data-step="2">
                    <legend>O que procura</legend>
                    <x-iz.field name="buyer_type" label="Tipo de comprador">
                        <x-iz.select :placeholder="__('site.form.select')" :options="['particular' => 'Particular', 'empresa' => 'Empresa']" />
                    </x-iz.field>
                    <x-iz.field name="message" label="Mensagem" optional>
                        <x-iz.input type="textarea" rows="4" />
                    </x-iz.field>
                </fieldset>
                <fieldset class="iz-steps__panel" data-step="3">
                    <legend>Confirmação</legend>
                    <x-iz.checkbox name="data_processing_consent" required>Autorizo o tratamento dos meus dados para responder ao pedido.</x-iz.checkbox>
                    <x-iz.checkbox name="newsletter_consent" error="Exemplo de erro num checkbox.">Quero receber novidades.</x-iz.checkbox>
                </fieldset>
                <x-slot:submit><x-iz.button type="submit" icon="arrow-right">Enviar pedido</x-iz.button></x-slot:submit>
            </x-iz.form-steps>
        </form>
    </x-iz.section>

    <x-iz.section tone="dark" id="escuro">
        <x-iz.heading eyebrow="Secção escura" title="Porquê a Izzycar" subtitle="Componentes adaptam-se ao tom escuro." />
        <div class="iz-grid iz-grid--3">
            <x-iz.feature icon="shield" title="Transparência" text="Custos explicados antes de avançar." />
            <x-iz.feature icon="check" title="Um só contacto" text="Acompanhamos todo o processo." />
            <x-iz.feature icon="phone" title="Sempre contactável" text="Telefone, email e WhatsApp." />
        </div>
        <div class="iz-actions" style="margin-top: 48px;">
            <x-iz.button href="#">Primário</x-iz.button>
            <x-iz.button href="#" variant="secondary">Secundário</x-iz.button>
            <x-iz.link-arrow href="#">Link com seta</x-iz.link-arrow>
        </div>
    </x-iz.section>

    <x-iz.cta-band tone="soft" title="Pronto para importar?" text="Diga-nos o que procura e respondemos com uma proposta.">
        <x-iz.button href="#formulario" icon="arrow-right">Pedir proposta</x-iz.button>
    </x-iz.cta-band>

    <x-iz.cta-band title="Faixa de CTA escura" text="Variante por omissão (tone=dark).">
        <x-iz.button href="#formulario">Pedir proposta</x-iz.button>
        <x-iz.button href="#" variant="secondary">Contactar</x-iz.button>
    </x-iz.cta-band>
</main>

<x-iz.whatsapp-fab number="351000000000" message="Olá, gostaria de pedir uma proposta." />
</body>
</html>
