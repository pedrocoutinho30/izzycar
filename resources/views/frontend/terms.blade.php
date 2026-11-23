@extends('layouts.iz')

{{-- Termos e Condições (/termos-condicoes).
     O texto jurídico (introdução e secções dentro de [data-legal-body]) é o da página anterior, palavra por palavra e com a
     mesma pontuação: só mudou o invólucro (classes iz-legal-*, ícones decorativos retirados, tabela de conservação em <table>).
     Só o microtexto de interface (eyebrow, subtítulo, rótulos do índice) está em lang/pt/legal.php.
     O teste IzLegalPagesTest compara o texto desta zona com tests/Fixtures/legal/terms.txt. --}}
@php
$settings = \App\Models\Setting::cached();
$email    = $settings->where('label', 'email')->first()->value ?? 'geral@izzycar.pt';
$phone    = $settings->where('label', 'phone')->first()->value ?? '';
$address  = $settings->where('label', 'address')->first()->value != 0 ? $settings->where('label', 'address')->first()->value :  'Rua Bento Landureza, 245 3720-261 Oliveira de Azeméis, Portugal';
$vat      = $settings->where('label', 'vat_number')->first()->value ?? '';


$sections = __('legal.terms.sections');
$updated = __('legal.terms.updated');
@endphp

@section('seo')
<x-iz.seo :title="__('legal.terms.title')" :description="__('legal.seo_description')" :canonical="route('frontend.terms')" />
@endsection

@section('robots', 'index, follow')

@section('content')
<x-iz.section tone="soft" class="iz-legal-hero">
    <x-iz.breadcrumb :items="[
        ['label' => __('site.breadcrumb_home'), 'url' => route('frontend.home')],
        ['label' => __('legal.terms.title')],
    ]" />
    <header class="iz-legal-head">
        <p class="iz-eyebrow">{{ __('legal.terms.eyebrow') }}</p>
        <h1 class="iz-h1">{{ __('legal.terms.title') }}</h1>
        <p class="iz-lead">{{ __('legal.terms.subtitle') }}</p>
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
                <a class="iz-legal-toc__other" href="{{ route('frontend.privacy') }}">{{ __('legal.terms.other_link') }}</a>
            </details>
        </aside>

        <div class="iz-legal-body iz-prose" data-legal-body>
<div class="iz-legal-intro">
    <p>O website <strong>www.izzycar.pt</strong> é propriedade da <strong>Izzycar</strong> (NIF {{ $vat }}), com sede em {{ $address }}. A utilização deste website e dos nossos serviços implica a leitura e aceitação integral dos presentes Termos e Condições.</p>
</div>

{{-- 01 --}}
                <section class="iz-legal-sec" id="ambito">
                    <h2>Âmbito e identificação</h2>
                    <div class="iz-legal-sec__body">
                        <p>Os presentes Termos e Condições regulam a utilização do website <strong>www.izzycar.pt</strong> e a contratação de serviços prestados pela Izzycar.</p>
                        <div class="iz-legal-box">
                            <div class="iz-legal-box__row"><strong>Izzycar</strong></div>
                            <div class="iz-legal-box__row">NIF: <strong>{{ $vat }}</strong></div>
                            <div class="iz-legal-box__row">{{ $address }}</div>
                            <div class="iz-legal-box__row"><a href="mailto:{{ $email }}">{{ $email }}</a></div>
                        </div>
                        <p>A Izzycar reserva o direito de alterar estes Termos a qualquer momento. As alterações entram em vigor a partir da data de publicação no website.</p>
                    </div>
                </section>

                {{-- 02 --}}
                <section class="iz-legal-sec" id="servicos">
                    <h2>Serviços prestados</h2>
                    <div class="iz-legal-sec__body">
                        <p>A Izzycar presta os seguintes serviços no âmbito automóvel:</p>
                        <div class="iz-legal-cards">
                            <div class="iz-legal-card">
                                <strong>Importação automóvel</strong>
                                <span>Aconselhamento, pesquisa, aquisição e legalização de veículos provenientes do estrangeiro</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Consignação</strong>
                                <span>Venda do seu veículo em regime de consignação, com avaliação e divulgação incluídas</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Simulação de custos</strong>
                                <span>Cálculo indicativo de ISV, IVA e custos de legalização para veículos importados</span>
                            </div>
                            <div class="iz-legal-card">
                                <strong>Cotações personalizadas</strong>
                                <span>Elaboração de cotações detalhadas para projetos de importação específicos</span>
                            </div>
                        </div>
                        <p>A prestação de cada serviço fica sujeita aos termos específicos acordados entre as partes no momento da contratação.</p>
                    </div>
                </section>

                {{-- 03 --}}
                <section class="iz-legal-sec" id="utilizacao">
                    <h2>Utilização do website</h2>
                    <div class="iz-legal-sec__body">
                        <p>O utilizador compromete-se a utilizar este website de forma lícita e de acordo com os presentes Termos. Em particular, compromete-se a:</p>
                        <ul>
                            <li>Fornecer informações verdadeiras, precisas e completas ao preencher formulários</li>
                            <li>Não utilizar o website para fins ilícitos, fraudulentos ou que prejudiquem terceiros</li>
                            <li>Não introduzir vírus, malware ou qualquer código informático malicioso</li>
                            <li>Não realizar atividades que possam sobrecarregar ou danificar a infraestrutura do site</li>
                            <li>Não tentar aceder a áreas restritas sem autorização</li>
                        </ul>
                        <p>O incumprimento destas regras poderá resultar no bloqueio do acesso ao website e, se aplicável, na participação às autoridades competentes.</p>
                    </div>
                </section>

                {{-- 04 --}}
                <section class="iz-legal-sec" id="precos">
                    <h2>Informação e preços</h2>
                    <div class="iz-legal-sec__body">
                        <p>A Izzycar procura manter toda a informação publicada no website atualizada e correta. No entanto:</p>
                        <ul>
                            <li>Os valores apresentados para veículos, taxas, ISV e custos de legalização são <strong>meramente indicativos</strong> e podem variar sem aviso prévio</li>
                            <li>As simulações de custos disponibilizadas no website têm carácter informativo e não constituem proposta contratual vinculativa</li>
                            <li>Os preços definitivos são os constantes nas cotações formais emitidas pela Izzycar</li>
                            <li>Variações cambiais, alterações fiscais ou alfandegárias podem afetar os valores apresentados</li>
                        </ul>
                        <div class="iz-legal-note">
                            Para obter valores precisos e atualizados, solicite sempre uma cotação personalizada através dos nossos canais de contacto.
                        </div>
                    </div>
                </section>

                {{-- 05 --}}
                <section class="iz-legal-sec" id="propriedade">
                    <h2>Propriedade intelectual</h2>
                    <div class="iz-legal-sec__body">
                        <p>Todos os conteúdos do website — incluindo, mas não se limitando a, textos, imagens, fotografias, logótipos, marcas, design, código-fonte e bases de dados — são propriedade exclusiva da Izzycar ou de terceiros que autorizaram a sua utilização.</p>
                        <p>É expressamente proibido:</p>
                        <ul>
                            <li>Copiar, reproduzir, distribuir ou modificar qualquer conteúdo sem autorização prévia e escrita</li>
                            <li>Utilizar a marca "Izzycar" ou qualquer elemento gráfico identificativo sem autorização</li>
                            <li>Criar obras derivadas baseadas nos conteúdos do website</li>
                        </ul>
                        <p>Para pedidos de autorização de uso de conteúdos, contacte-nos em <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
                    </div>
                </section>

                {{-- 06 --}}
                <section class="iz-legal-sec" id="responsabilidade">
                    <h2>Responsabilidade</h2>
                    <div class="iz-legal-sec__body">
                        <p>A Izzycar não se responsabiliza por:</p>
                        <ul>
                            <li>Interrupções, erros técnicos ou indisponibilidade temporária do website</li>
                            <li>Danos resultantes do uso ou impossibilidade de uso do website</li>
                            <li>Conteúdos, produtos ou serviços disponibilizados por websites de terceiros acessíveis através de links</li>
                            <li>Informações incorretas fornecidas pelo utilizador nos formulários</li>
                            <li>Alterações inesperadas em legislação fiscal, aduaneira ou automóvel que afetem os serviços contratados</li>
                        </ul>
                        <p>A responsabilidade máxima da Izzycar perante o cliente, em qualquer circunstância, não excederá o valor pago pelo serviço em causa.</p>
                    </div>
                </section>

                {{-- 07 --}}
                <section class="iz-legal-sec" id="privacidade">
                    <h2>Privacidade e dados pessoais</h2>
                    <div class="iz-legal-sec__body">
                        <p>O tratamento de dados pessoais dos utilizadores deste website rege-se pela nossa <a href="{{ route('frontend.privacy') }}">Política de Privacidade</a>, em conformidade com o RGPD (Regulamento UE 2016/679).</p>
                        <p>Ao submeter qualquer formulário neste website, o utilizador declara ter lido e aceite a Política de Privacidade e consente no tratamento dos seus dados para as finalidades indicadas.</p>
                    </div>
                </section>

                {{-- 08 --}}
                <section class="iz-legal-sec" id="cookies">
                    <h2>Cookies</h2>
                    <div class="iz-legal-sec__body">
                        <p>Este website utiliza cookies para melhorar a experiência de navegação e analisar o tráfego. Para mais informações sobre os tipos de cookies utilizados e como geri-los, consulte a nossa <a href="{{ route('frontend.privacy') }}#cookies">Política de Privacidade — secção Cookies</a>.</p>
                        <p>A continuação da navegação neste website implica o consentimento na utilização de cookies essenciais. Para cookies opcionais (analíticos e de marketing), será solicitado consentimento explícito.</p>
                    </div>
                </section>

                {{-- 09 --}}
                <section class="iz-legal-sec" id="links">
                    <h2>Links externos</h2>
                    <div class="iz-legal-sec__body">
                        <p>O website pode conter hiperligações para websites de terceiros (ex.: portal IMT, Autoridade Tributária, institutos de inspeção). Estas hiperligações são disponibilizadas apenas por conveniência do utilizador.</p>
                        <p>A Izzycar não tem controlo sobre esses websites externos e não se responsabiliza pelo seu conteúdo, disponibilidade ou políticas de privacidade. A visita a websites externos é da inteira responsabilidade do utilizador.</p>
                    </div>
                </section>

                {{-- 10 --}}
                <section class="iz-legal-sec" id="lei">
                    <h2>Lei aplicável e resolução de litígios</h2>
                    <div class="iz-legal-sec__body">
                        <p>Estes Termos e Condições são regidos e interpretados de acordo com a <strong>lei portuguesa</strong>.</p>
                        <p>Em caso de litígio decorrente da utilização do website ou dos serviços prestados, as partes deverão procurar, em primeiro lugar, uma resolução amigável. Caso não seja possível, será competente o tribunal da comarca da sede da Izzycar, salvo disposição legal imperativa em contrário.</p>
                        <div class="iz-legal-note iz-legal-note--ok">
                            <span>Para resolução alternativa de litígios de consumo, o utilizador pode recorrer ao <strong>Centro de Arbitragem de Conflitos de Consumo</strong> ou a outras entidades de RAL registadas em Portugal.</span>
                        </div>
                    </div>
                </section>

                {{-- 11 --}}
                <section class="iz-legal-sec" id="contacto">
                    <h2>Contactos</h2>
                    <div class="iz-legal-sec__body">
                        <p>Para qualquer questão relacionada com estes Termos e Condições, pedidos de informação ou reclamações, contacte-nos através dos seguintes meios:</p>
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
                        <div class="iz-legal-updated">
                            <strong>Última atualização:</strong> Janeiro de 2026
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
