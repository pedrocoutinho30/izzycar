@extends('layouts.iz')

{{-- Política de Privacidade (/politica-privacidade).
     O texto jurídico (introdução e secções dentro de [data-legal-body]) é o da página anterior, palavra por palavra e com a
     mesma pontuação: só mudou o invólucro (classes iz-legal-*, ícones decorativos retirados, tabela de conservação em <table>, com cabeçalhos de linha e o
     título da secção como nome acessível — sem <caption>, para o texto jurídico ficar igual).
     Só o microtexto de interface (eyebrow, subtítulo, rótulos do índice) está em lang/pt/legal.php.
     O teste IzLegalPagesTest compara o texto desta zona com tests/Fixtures/legal/privacy.txt. --}}
@php
$settings = \App\Models\Setting::cached();
$email    = $settings->where('label', 'email')->first()->value ?? 'geral@izzycar.pt';
$phone    = $settings->where('label', 'phone')->first()->value ?? '';
$address  = $settings->where('label', 'address')->first()->value != 0 ? $settings->where('label', 'address')->first()->value :  'Rua Bento Landureza, 245 3720-261 Oliveira de Azeméis, Portugal';
$vat      = $settings->where('label', 'vat_number')->first()->value ?? '';

$sections = __('legal.privacy.sections');
$updated = __('legal.privacy.updated');

// Trilho visível e o mesmo trilho em JSON-LD (BreadcrumbList).
$crumbs = [
    ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
    ['label' => __('legal.privacy.title')],
];
@endphp

@section('seo')
<x-iz.seo :title="__('legal.privacy.title')" :canonical="route('frontend.privacy')" />
@endsection

@section('robots', 'index, follow')

@push('head')
<x-iz.jsonld :data="App\Support\StructuredData::breadcrumb($crumbs, route('frontend.privacy'))" />
@endpush

@section('content')
<x-iz.section tone="soft" class="iz-legal-hero">
    <x-iz.breadcrumb :items="$crumbs" />
    <header class="iz-legal-head">
        <p class="iz-eyebrow">{{ __('legal.privacy.eyebrow') }}</p>
        <h1 class="iz-h1">{{ __('legal.privacy.title') }}</h1>
        <p class="iz-lead">{{ __('legal.privacy.subtitle') }}</p>
        <p class="iz-legal-meta">{{ __('legal.updated_label') }} {{ $updated }} · {{ __('legal.sections_count', ['count' => count($sections)]) }}</p>
    </header>
</x-iz.section>

<x-iz.section class="iz-legal-page">
    <div class="iz-legal-layout">
        <aside class="iz-legal-toc">
            <details open>
                <summary>{{ __('legal.toc_title') }}</summary>
                <nav aria-label="{{ __('legal.toc_title') }}">
                    <ol>
                        @foreach($sections as $id => $title)
                        <li><a href="#{{ $id }}"><span class="iz-legal-toc__num">{{ sprintf('%02d', $loop->iteration) }}</span> {{ $title }}</a></li>
                        @endforeach
                    </ol>
                </nav>
                <a class="iz-legal-toc__other" href="{{ route('frontend.terms') }}">{{ __('legal.privacy.other_link') }}</a>
            </details>
        </aside>

        <div class="iz-legal-body iz-prose" data-legal-body>
<div class="iz-legal-intro">
    <p>Na <strong>Izzycar</strong> respeitamos a sua privacidade e estamos empenhados em proteger os seus dados pessoais em plena conformidade com o <strong>Regulamento Geral sobre a Proteção de Dados (RGPD — Regulamento UE 2016/679)</strong> e a legislação portuguesa aplicável.</p>
</div>

{{-- 01 --}}
                <section class="iz-legal-sec" id="responsavel">
                    <h2>Responsável pelo tratamento</h2>
                    <div class="iz-legal-sec__body">
                        <p>A entidade responsável pelo tratamento dos seus dados pessoais é:</p>
                        <div class="iz-legal-box">
                            <div><strong>Izzycar</strong></div>
                            <div>NIF: <strong>{{ $vat }}</strong></div>
                            <div>{{ $address }}</div>
                        </div>
                        <div class="iz-legal-chips">
                            <a href="mailto:{{ $email }}" class="iz-legal-chip">
                                {{ $email }}
                            </a>
                            @if($phone)
                            <a href="tel:{{ $phone }}" class="iz-legal-chip">
                                {{ $phone }}
                            </a>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- 02 --}}
                <section class="iz-legal-sec" id="dados">
                    <h2>Dados recolhidos</h2>
                    <div class="iz-legal-sec__body">
                        <p>Podemos recolher as seguintes categorias de dados pessoais:</p>
                        <div class="iz-legal-cards">
                            <div class="iz-legal-card">
                                <strong>Dados de identificação</strong>
                                <span>Nome completo, endereço de e-mail, número de telefone/telemóvel</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Dados de contacto e pedidos</strong>
                                <span>Informações fornecidas através dos formulários de cotação, importação ou consignação</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Dados de navegação</strong>
                                <span>Endereço IP, tipo de browser, páginas visitadas, duração da sessão (via cookies)</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Dados sobre veículos</strong>
                                <span>Informações sobre o veículo a importar ou a consignar, quando fornecidas voluntariamente</span>
                            </div>
                        </div>
                        <p class="iz-legal-note">Não recolhemos dados de categorias especiais (dados sensíveis) como origem racial, opiniões políticas, dados de saúde ou dados biométricos.</p>
                    </div>
                </section>

                {{-- 03 --}}
                <section class="iz-legal-sec" id="base-juridica">
                    <h2>Base jurídica do tratamento</h2>
                    <div class="iz-legal-sec__body">
                        <p>O tratamento dos seus dados assenta nas seguintes bases jurídicas previstas no RGPD:</p>
                        <ul>
                            <li><strong>Execução de contrato ou pré-contrato</strong> — para responder a pedidos de cotação, gerir processos de importação ou consignação.</li>
                            <li><strong>Consentimento</strong> — para o envio de comunicações comerciais e newsletter, que pode retirar a qualquer momento.</li>
                            <li><strong>Interesse legítimo</strong> — para fins estatísticos e de melhoria do website, garantindo que os seus interesses e direitos não são prejudicados.</li>
                            <li><strong>Cumprimento de obrigação legal</strong> — quando exigido por lei portuguesa ou comunitária.</li>
                        </ul>
                    </div>
                </section>

                {{-- 04 --}}
                <section class="iz-legal-sec" id="finalidade">
                    <h2>Finalidade do tratamento</h2>
                    <div class="iz-legal-sec__body">
                        <p>Os dados recolhidos são utilizados exclusivamente para:</p>
                        <ul>
                            <li>Responder a pedidos de contacto e enviar cotações personalizadas</li>
                            <li>Gerir processos de importação, consignação e serviços contratados</li>
                            <li>Enviar comunicações comerciais ou informativas (apenas com consentimento)</li>
                            <li>Analisar estatísticas de utilização do website para melhorar a experiência</li>
                            <li>Cumprir obrigações legais e fiscais</li>
                        </ul>
                        <p>Os seus dados <strong>nunca são utilizados para tomadas de decisão automatizadas</strong> com efeitos jurídicos ou que o afetem de forma significativa.</p>
                    </div>
                </section>

                {{-- 05 --}}
                <section class="iz-legal-sec" id="conservacao">
                    <h2 id="conservacao-titulo">Conservação dos dados</h2>
                    <div class="iz-legal-sec__body">
                        <p>Os dados pessoais são conservados pelo período estritamente necessário à finalidade para que foram recolhidos:</p>
                        <div class="iz-legal-table-wrap"><table class="iz-legal-table" aria-labelledby="conservacao-titulo">
                                <thead><tr><th scope="col">Tipo de dados</th><th scope="col">Prazo de conservação</th></tr></thead>
                                <tbody>
                                    <tr><th scope="row">Pedidos de cotação / contacto</th><td>2 anos após o último contacto</td></tr>
                                    <tr><th scope="row">Contratos e documentação de serviços</th><td>10 anos (obrigação legal fiscal)</td></tr>
                                    <tr><th scope="row">Dados de newsletter</th><td>Até cancelar a subscrição</td></tr>
                                    <tr><th scope="row">Dados de navegação / cookies analíticos</th><td>13 meses</td></tr>
                                </tbody>
                            </table></div>
                        <p>Findo o prazo, os dados são eliminados ou anonimizados de forma irreversível.</p>
                    </div>
                </section>

                {{-- 06 --}}
                <section class="iz-legal-sec" id="partilha">
                    <h2>Partilha de dados</h2>
                    <div class="iz-legal-sec__body">
                        <p>Os seus dados podem ser partilhados com prestadores de serviços que atuam como subcontratantes, nomeadamente:</p>
                        <ul>
                            <li>Fornecedores de alojamento web e infraestrutura tecnológica</li>
                            <li>Ferramentas de análise de tráfego (ex.: Google Analytics)</li>
                            <li>Plataformas de email marketing (quando subscreveu a newsletter)</li>
                            <li>Autoridades públicas, quando exigido por lei</li>
                        </ul>
                        <div class="iz-legal-note">
                            <span><strong>Nunca vendemos os seus dados pessoais a terceiros</strong> nem os partilhamos para fins comerciais não relacionados com os nossos serviços.</span>
                        </div>
                    </div>
                </section>

                {{-- 07 --}}
                <section class="iz-legal-sec" id="direitos">
                    <h2>Os seus direitos</h2>
                    <div class="iz-legal-sec__body">
                        <p>Ao abrigo do RGPD, tem os seguintes direitos relativamente aos seus dados pessoais:</p>
                        <div class="iz-legal-cards">
                            <div class="iz-legal-card">
                                <strong>Acesso</strong>
                                <span>Saber quais os dados que tratamos sobre si</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Retificação</strong>
                                <span>Corrigir dados incorretos ou incompletos</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Eliminação</strong>
                                <span>Pedir a eliminação dos seus dados ("direito ao esquecimento")</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Oposição</strong>
                                <span>Opor-se ao tratamento para fins de marketing direto</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Limitação</strong>
                                <span>Solicitar a limitação do tratamento em determinadas circunstâncias</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Portabilidade</strong>
                                <span>Receber os seus dados num formato estruturado e legível</span>
                            </div>
                        </div>
                        <p>Para exercer qualquer destes direitos, contacte-nos por <a href="mailto:{{ $email }}">{{ $email }}</a>. Tem ainda o direito de apresentar reclamação à <strong>CNPD</strong> (Comissão Nacional de Proteção de Dados) em <a href="https://www.cnpd.pt" target="_blank" rel="noopener">www.cnpd.pt</a>.</p>
                    </div>
                </section>

                {{-- 08 --}}
                <section class="iz-legal-sec" id="cookies">
                    <h2>Cookies</h2>
                    <div class="iz-legal-sec__body">
                        <p>Utilizamos cookies e tecnologias semelhantes para melhorar a sua experiência de navegação:</p>
                        <ul>
                            <li><strong>Cookies essenciais</strong> — necessários para o funcionamento do site (sessão, segurança CSRF). Não podem ser desativados.</li>
                            <li><strong>Cookies analíticos</strong> — permitem-nos perceber como os visitantes utilizam o site (Google Analytics). São ativados apenas com o seu consentimento.</li>
                            <li><strong>Cookies de marketing</strong> — utilizados para personalizar anúncios em plataformas como Google ou Meta. Apenas com consentimento explícito.</li>
                        </ul>
                        <p>Pode gerir ou revogar o consentimento relativo a cookies a qualquer momento através das definições do seu browser ou do painel de gestão de cookies do site.</p>
                    </div>
                </section>

                {{-- 09 --}}
                <section class="iz-legal-sec" id="transferencias">
                    <h2>Transferências internacionais</h2>
                    <div class="iz-legal-sec__body">
                        <p>Alguns dos nossos prestadores de serviços (ex.: Google, Meta) podem processar dados fora do Espaço Económico Europeu (EEE). Nestes casos, garantimos que as transferências se realizam ao abrigo de mecanismos legais adequados, nomeadamente:</p>
                        <ul>
                            <li>Decisões de adequação da Comissão Europeia</li>
                            <li>Cláusulas contratuais-tipo aprovadas pela Comissão Europeia</li>
                            <li>Certificação pelo EU-U.S. Data Privacy Framework (quando aplicável)</li>
                        </ul>
                    </div>
                </section>

                {{-- 10 --}}
                <section class="iz-legal-sec" id="alteracoes">
                    <h2>Alterações a esta Política</h2>
                    <div class="iz-legal-sec__body">
                        <p>Esta Política de Privacidade pode ser atualizada periodicamente para refletir alterações legais, regulatórias ou operacionais. Em caso de alterações significativas, será publicado um aviso visível no site.</p>
                        <p>Recomendamos que consulte esta página regularmente. A versão em vigor é sempre identificada pela data de atualização no topo da página.</p>
                        <div class="iz-legal-updated">
                            <strong>Última atualização:</strong> Junho de 2026
                        </div>
                    </div>
                </section>
        </div>
    </div>
</x-iz.section>
@endsection

@push('scripts')
<script>
// Em ecrãs pequenos o índice começa fechado, para o texto aparecer logo; sem JS fica aberto.
(function () {
    var toc = document.querySelector('.iz-legal-toc details');
    if (toc && window.matchMedia('(max-width: 1023px)').matches) toc.removeAttribute('open');
})();
</script>
@endpush
