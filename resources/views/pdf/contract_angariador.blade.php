<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <title>{{ $modelo ? 'Modelo de contrato — Para análise' : 'Contrato de Angariação e Parceria Comercial' }} — Izzycar</title>
    @include('pdf._contract-styles')
    <style>
        .banner-modelo { border: 1px solid #b08d3c; background: #fbf6e9; color: #7a5c14; text-align: center; font-weight: bold; padding: 5px 8px; margin: 0 0 12px 0; }
        .nota-revisao { color: #8a1f1f; font-size: 9px; font-style: italic; }
        .sub-titulo { font-weight: bold; font-size: 9px; color: #555; margin: 6px 0 2px 0; }
    </style>
</head>

@php
    // Estrutura do contrato: a numeração e as referências internas saem daqui,
    // por isso acrescentar, remover ou reordenar uma secção renumera tudo sozinho.
    $secoes = ['partes', 'objeto', 'natureza', 'obrig_parceiro', 'obrig_izzycar', 'comissoes', 'atribuicao',
        'dados', 'duracao', 'marca', 'prospecao', 'responsabilidade', 'despesas', 'editorial', 'integracoes',
        'lei', 'assinaturas'];
    $n = array_combine($secoes, range(1, count($secoes)));

    // Dados em falta ficam em linha para preencher à mão.
    $linha = fn ($valor) => filled($valor) ? e($valor) : '____________________';
    $coletiva = $tipoEntidade === 'coletiva';

    // Linhas da identificação da parte, conforme o tipo de entidade (só os campos relevantes).
    $linhasSingular = [
        'Nome completo' => $parte['nome'], 'NIF' => $parte['nif'], 'Morada' => $parte['morada'],
        'Telefone' => $parte['telefone'], 'Email' => $parte['email'], 'IBAN' => $parte['iban'],
    ];
    $linhasColetiva = ['Designação social' => $parte['nome']];
    if ($modelo || filled($parte['nome_comercial'])) {
        $linhasColetiva['Nome comercial (se aplicável)'] = $parte['nome_comercial'];
    }
    $linhasColetiva += ['NIPC' => $parte['nif'], 'Sede social' => $parte['morada'], 'Representante legal' => $parte['representante'],
        'Telefone' => $parte['telefone'], 'Email' => $parte['email']];
    if ($modelo || filled($parte['website'])) {
        $linhasColetiva['Website (se aplicável)'] = $parte['website'];
    }
    $linhasColetiva['IBAN'] = $parte['iban'];
@endphp

<body>

    <header>
        @if($logo)
        <img src="{{ $logo }}" alt="Izzycar">
        @endif
        <div class="ref">
            @if($modelo)
            <b>Modelo de contrato — Para análise</b><br>
            Versão {{ $versao }}
            @else
            Contrato de Angariação e Parceria Comercial<br>
            Emitido em {{ $dataEmissao }} · Versão {{ $versao }}
            @endif
        </div>
    </header>

    <footer>
        Izzycar · NIF {{ $prestador['nif'] }}
        @if(!empty($prestador['telefone'])) · Tel. {{ $prestador['telefone'] }}@endif
        @if(!empty($prestador['email'])) · {{ $prestador['email'] }}@endif
        — Página <span class="pagenum"></span>
    </footer>

    <h1>CONTRATO DE ANGARIAÇÃO E PARCERIA COMERCIAL</h1>
    <div class="subtitulo">Programa de Angariadores e Parceiros Izzycar</div>

    @if($modelo)
    <div class="banner-modelo">Modelo de contrato — Para análise. Documento sem valor contratual até ser preenchido e assinado pelas duas partes.</div>
    @endif

    <h2>{{ $n['partes'] }}. Identificação das Partes</h2>
    <table class="partes" width="100%" cellspacing="6">
        <tr>
            <td>
                <div class="titulo">Izzycar (Prestador)</div>
                <b>{{ $prestador['nome'] }}</b><br>
                NIF: {{ $prestador['nif'] }}<br>
                @if(!empty($prestador['morada']))Morada: {{ $prestador['morada'] }}<br>@endif
                @if(!empty($prestador['telefone']))Telefone: {{ $prestador['telefone'] }}<br>@endif
                @if(!empty($prestador['email']))Email: {{ $prestador['email'] }}@endif
            </td>
            <td>
                <div class="titulo">{{ $tipoColaboracao === 'parceiro' ? 'Parceiro' : ($tipoColaboracao === 'angariador' ? 'Angariador' : 'Angariador/Parceiro') }}</div>
                @if($modelo)
                <div class="sub-titulo">Pessoa singular</div>
                @foreach($linhasSingular as $etiqueta => $valor){{ $etiqueta }}: {!! $linha($valor) !!}<br>@endforeach
                <div class="sub-titulo">Pessoa coletiva</div>
                @foreach($linhasColetiva as $etiqueta => $valor){{ $etiqueta }}: {!! $linha($valor) !!}<br>@endforeach
                @else
                @foreach($coletiva ? $linhasColetiva : $linhasSingular as $etiqueta => $valor)
                {{ $etiqueta }}: {!! $linha($valor) !!}<br>
                @endforeach
                @endif
            </td>
        </tr>
    </table>

    <h2>{{ $n['objeto'] }}. Objeto do Contrato</h2>
    <p>
        O presente contrato tem por objeto a colaboração comercial entre a Izzycar e o Angariador/Parceiro, destinada à
        angariação e ao encaminhamento de potenciais clientes interessados nos serviços prestados pela Izzycar.
    </p>
    <p>
        A angariação poderá ser realizada através de ligações personalizadas, códigos de referência, formulários,
        botões, ferramentas digitais ou outros mecanismos previamente autorizados pela Izzycar.
    </p>
    <p>
        A colaboração poderá decorrer através de contactos individuais, websites, aplicações, plataformas digitais,
        redes sociais ou outros canais de comunicação autorizados.
    </p>
    <p>
        A remuneração será atribuída exclusivamente nos termos definidos na cláusula {{ $n['comissoes'] }} (Remuneração e Comissões) do presente contrato.
    </p>

    <h2>{{ $n['natureza'] }}. Natureza da Relação</h2>
    <ul>
        <li>O Angariador/Parceiro, pessoa singular ou coletiva, atua de forma autónoma e independente.</li>
        <li>Não existe qualquer vínculo laboral, societário ou de representação.</li>
        <li>Não existe obrigação de cumprimento de horários nem de obtenção de resultados mínimos.</li>
        <li>A parceria não implica exclusividade para nenhuma das partes, podendo ambas estabelecer relações comerciais com outras entidades, nem estabelece um volume mínimo de referências.</li>
        <li>O Angariador/Parceiro não pode representar a Izzycar, celebrar contratos em seu nome, assumir compromissos, definir preços nem receber pagamentos de clientes.</li>
        <li>A relação comercial deve ser apresentada de forma transparente, identificando o Angariador/Parceiro como <b>entidade independente da Izzycar</b>, nunca como seu colaborador, funcionário ou representante.</li>
    </ul>

    <h2>{{ $n['obrig_parceiro'] }}. Obrigações do Angariador/Parceiro</h2>
    <ul>
        <li>Utilizar os mecanismos de encaminhamento previamente acordados com a Izzycar, único meio de associar os pedidos ao Angariador/Parceiro.</li>
        <li>Prestar aos potenciais clientes informação verdadeira sobre o serviço, sem prometer preços, prazos ou condições diferentes dos que constam da cotação emitida pela Izzycar.</li>
        <li>Identificar claramente a natureza comercial da parceria, quando aplicável.</li>
        <li>Não apresentar informações falsas ou enganosas sobre os serviços da Izzycar.</li>
        <li>Não garantir preços, poupanças, prazos ou condições comerciais que não tenham sido confirmados pela Izzycar.</li>
        <li>Garantir que os mecanismos de encaminhamento utilizados não induzem os utilizadores em erro.</li>
        <li>Não praticar atos que prejudiquem a imagem ou o bom nome da Izzycar.</li>
        <li>Cumprir a legislação aplicável à publicidade, às comunicações comerciais, à proteção de dados e às obrigações fiscais, incluindo as associadas à comissão que recebe.</li>
        <li>Respeitar as regras sobre o uso da marca, a prospeção e as comunicações comerciais, e a responsabilidade, previstas nas cláusulas {{ $n['marca'] }}, {{ $n['prospecao'] }} e {{ $n['responsabilidade'] }}.</li>
    </ul>

    <h2>{{ $n['obrig_izzycar'] }}. Obrigações da Izzycar</h2>
    <p>A Izzycar compromete-se a:</p>
    <ul>
        <li>Disponibilizar uma ligação personalizada e/ou um código de referência.</li>
        <li>Disponibilizar mecanismos de acompanhamento dos pedidos encaminhados.</li>
        <li>Informar o Angariador/Parceiro sobre a evolução dos processos que lhe estão associados.</li>
        <li>Disponibilizar informação sobre as comissões pendentes e pagas.</li>
        <li>Assegurar o tratamento dos pedidos recebidos.</li>
        <li>Pagar as comissões nos termos da cláusula {{ $n['comissoes'] }}.</li>
        <li>Respeitar a independência editorial e comercial do Angariador/Parceiro, nos termos da cláusula {{ $n['editorial'] }}.</li>
    </ul>

    <h2>{{ $n['comissoes'] }}. Remuneração e Comissões</h2>
    <div class="pagamento">
        <b>Comissão por importação concretizada</b>
        <ul>
            <li>Valor: <b>{!! $comissao ? e($comissao) : '____________' !!}</b> por cada processo de importação completa concluído e atribuído ao Angariador/Parceiro, independentemente do valor da viatura.</li>
            <li>Tratamento do IVA: {!! $ivaClausula ? e($ivaClausula) : '<b>____________________</b> (a definir por escrito entre as partes)' !!}</li>
        </ul>
    </div>
    <p>A remuneração é atribuída exclusivamente por serviços de importação automóvel efetivamente concretizados. O valor da comissão corresponde às condições comerciais configuradas para cada Angariador/Parceiro.</p>
    <p>Considera-se uma importação concretizada quando se verifiquem cumulativamente as seguintes condições:</p>
    <ul>
        <li>o pedido tenha sido validamente atribuído ao Angariador/Parceiro;</li>
        <li>o cliente tenha contratado o serviço de importação automóvel da Izzycar;</li>
        <li>o processo de importação tenha sido concluído;</li>
        <li>a viatura tenha sido entregue ao cliente;</li>
        <li>os valores devidos à Izzycar tenham sido integralmente liquidados.</li>
    </ul>
    <p>
        A comissão é devida após a conclusão do processo de importação e a entrega da viatura ao cliente. O pagamento é
        efetuado <b>mensalmente</b>, por transferência bancária para o IBAN indicado na cláusula {{ $n['partes'] }},
        relativamente aos processos concluídos no mês anterior, e depende da receção da documentação fiscal legalmente exigível.
    </p>
    <p>Não conferem direito a comissão:</p>
    <ul>
        <li>pedidos de informação;</li>
        <li>simulações;</li>
        <li>pedidos de cotação não concretizados;</li>
        <li>processos cancelados;</li>
        <li>desistências;</li>
        <li>serviços exclusivamente de legalização automóvel;</li>
        <li>outros serviços não expressamente abrangidos pelas condições comerciais acordadas;</li>
        <li>pedidos obtidos através de práticas que violem o presente contrato.</li>
    </ul>
    <p>O valor da comissão fica fixado no momento da associação do Angariador/Parceiro à cotação. As condições comerciais podem ser revistas por acordo escrito, nomeadamente em função do volume de processos de importação gerados pela parceria. Qualquer alteração posterior das condições comerciais deve ser acordada por escrito e aplica-se exclusivamente aos novos pedidos, salvo acordo expresso entre as partes.</p>
    <p>Quando legalmente aplicável, o Angariador/Parceiro emite a respetiva fatura, recibo ou documento fiscal equivalente.</p>

    <h2>{{ $n['atribuicao'] }}. Atribuição e Acompanhamento dos Pedidos</h2>
    <p>
        A atribuição dos pedidos é efetuada através da ligação personalizada, do código de referência ou de outro
        mecanismo previamente acordado entre as partes.
    </p>
    <p>
        Cada referência fica associada ao Angariador/Parceiro durante <b>{{ $atribuicaoMeses }} meses</b>, contados da data em que é
        registada no sistema da Izzycar. Uma nova referência do mesmo Angariador/Parceiro, dentro desse prazo, reinicia a contagem.
    </p>
    <p>
        Caso um potencial cliente já se encontre associado a outro Angariador/Parceiro, prevalece a primeira associação
        válida registada no sistema da Izzycar, enquanto durar o prazo referido. Terminado o prazo sem nova referência, o cliente
        deixa de estar associado e pode ser associado a quem o referenciar a seguir; só dá direito a comissão o processo que se
        inicie enquanto a associação estiver em vigor.
    </p>
    <p>
        O facto de o cliente já existir na base de dados da Izzycar não impede, por si só, a atribuição de comissão, desde que esteja em causa
        um novo processo de importação; cada situação é analisada individualmente. Um pedido referente a um processo que já se encontre
        em andamento é identificado pela plataforma como duplicado e ignorado.
    </p>
    <p>
        Em caso de falha técnica na identificação automática, a atribuição pode ser efetuada manualmente pela Izzycar,
        mediante apresentação de elementos suficientes que comprovem a origem do pedido.
    </p>
    <p>A Izzycar disponibiliza uma área reservada que permite ao Angariador/Parceiro acompanhar:</p>
    <ul>
        <li>o número de leads geradas através da sua plataforma;</li>
        <li>os pedidos que lhe foram atribuídos e as respetivas propostas;</li>
        <li>o número de leads convertidas em processos de importação;</li>
        <li>o estado dos respetivos processos;</li>
        <li>as importações concretizadas;</li>
        <li>as comissões pendentes;</li>
        <li>as comissões pagas.</li>
    </ul>
    <p>
        A informação disponibilizada é limitada à estritamente necessária para o acompanhamento da parceria, respeitando
        a confidencialidade e a proteção dos dados pessoais dos clientes.
    </p>

    <h2>{{ $n['dados'] }}. Confidencialidade e Proteção de Dados</h2>
    <p>
        As partes comprometem-se a respeitar a confidencialidade das informações comerciais e dos dados pessoais a que
        tenham acesso no âmbito da presente colaboração, usando-os exclusivamente para os fins nela previstos.
    </p>
    <p>
        Sempre que a angariação seja realizada através de uma ligação para os formulários da Izzycar, a recolha dos
        dados pessoais necessários à prestação do serviço é efetuada diretamente pela Izzycar. Neste modelo, o
        Angariador/Parceiro não tem obrigação de recolher ou transmitir dados pessoais dos potenciais clientes.
    </p>
    <p>
        Sempre que a angariação seja realizada através de integração por API, com formulário disponibilizado pelo
        Angariador/Parceiro, os dados do interessado só podem ser encaminhados para a Izzycar mediante a sua autorização
        expressa, que o Angariador/Parceiro deve recolher e poder comprovar.
    </p>
    <p>
        Cada parte é responsável pelo tratamento de dados pessoais que efetivamente realizar, de acordo com as suas
        finalidades, responsabilidades e obrigações legais. Qualquer integração que implique a transmissão de dados
        pessoais entre as partes deve ser previamente acordada por escrito e cumprir o Regulamento Geral sobre a
        Proteção de Dados (RGPD) e a demais legislação aplicável.
    </p>
    <p>
        Os dados pessoais do Angariador/Parceiro (e, no caso de pessoa coletiva, do seu representante) são tratados pela
        Izzycar para a execução do contrato e o cumprimento de obrigações legais, podendo o Angariador/Parceiro exercer
        os seus direitos através do contacto da Izzycar indicado neste contrato.
    </p>
    <p>As obrigações de confidencialidade mantêm-se após a cessação do contrato.</p>

    <h2>{{ $n['duracao'] }}. Duração e Cessação</h2>
    <ul>
        <li>O contrato é celebrado por tempo indeterminado.</li>
        <li>Qualquer das partes pode fazê-lo cessar, por comunicação escrita à outra com a antecedência mínima de {{ $preAvisoDias }} dias.</li>
        <li>Qualquer das partes pode resolvê-lo em caso de incumprimento grave da outra, após aviso por escrito e prazo razoável para o corrigir.</li>
        <li>O incumprimento das cláusulas {{ $n['marca'] }}, {{ $n['prospecao'] }} ou {{ $n['responsabilidade'] }} constitui incumprimento grave e permite à Izzycar resolver o contrato de imediato, por comunicação escrita, sem necessidade do aviso prévio nem do prazo de correção previstos nesta cláusula.</li>
        <li>Cessando o contrato por qualquer motivo, o Angariador/Parceiro deixa de imediato de usar o nome Izzycar e elimina as contas, materiais e campanhas que lhe façam referência, nos termos das cláusulas {{ $n['marca'] }} e {{ $n['integracoes'] }}.</li>
        <li>A cessação do contrato não prejudica o direito às comissões já vencidas, nem às relativas a serviços de importação contratados pelos clientes antes da data efetiva de cessação, desde que os pedidos tenham sido validamente atribuídos ao Angariador/Parceiro e sejam posteriormente cumpridas as condições previstas na cláusula {{ $n['comissoes'] }}.</li>
        <li>Após a cessação do contrato, não são atribuídas novas angariações ao Angariador/Parceiro.</li>
        <li>Os mecanismos de encaminhamento são desativados e os materiais promocionais removidos nos termos da cláusula {{ $n['integracoes'] }}.</li>
    </ul>

    <h2>{{ $n['marca'] }}. Uso do Nome, Marca e Domínio Izzycar</h2>
    <ul>
        <li>O Angariador/Parceiro não pode usar o nome Izzycar, o logótipo, a imagem gráfica ou o domínio izzycar.pt sem autorização prévia e escrita da Izzycar.</li>
        <li>Sem essa autorização, não pode criar contas, perfis, páginas, endereços de email, nomes de remetente ou campanhas que contenham o nome ou o domínio Izzycar, em qualquer plataforma, nem campanhas publicitárias que a representem.</li>
        <li>Nos contactos com potenciais clientes, aplica-se o disposto na cláusula {{ $n['natureza'] }}: o Angariador/Parceiro apresenta-se sempre como entidade independente da Izzycar, sem a representar indevidamente.</li>
        <li>Os parceiros comerciais podem utilizar os materiais, logótipos, botões e ligações expressamente autorizados pela Izzycar para efeitos de divulgação da parceria. Esta autorização está limitada à finalidade e à duração da parceria.</li>
        <li>As contas, perfis e configurações já existentes à data da assinatura que contrariem esta cláusula são removidos ou alterados no prazo de 3 dias, salvo autorização escrita da Izzycar, e o Angariador/Parceiro confirma-o por escrito.</li>
    </ul>

    <h2>{{ $n['prospecao'] }}. Prospeção e Comunicações Comerciais</h2>
    <ul>
        <li>É proibido o envio de comunicações em massa ou automatizadas que mencionem a Izzycar ou os seus serviços, por qualquer meio (email, SMS, LinkedIn ou outras redes sociais, mensagens de voz ou sequências automáticas), sem aprovação prévia e escrita da Izzycar quanto ao conteúdo, ao canal e ao público-alvo.</li>
        <li>Os materiais promocionais da parceria e a utilização da marca Izzycar estão sujeitos a aprovação prévia da Izzycar. Esta aprovação <b>não se aplica aos conteúdos editoriais independentes</b> do Angariador/Parceiro, que se regem pela cláusula {{ $n['editorial'] }}.</li>
        <li>O Angariador/Parceiro não envia comunicações comerciais não solicitadas a pessoas singulares sem o seu consentimento prévio e expresso, nos termos do RGPD e da Lei n.º 41/2004, de 18 de agosto.</li>
        <li>Nunca envia comunicações a partir do domínio izzycar.pt nem de endereços que se façam passar pela Izzycar, nem utiliza indevidamente a identidade da Izzycar.</li>
        <li>Cumpre a legislação aplicável à publicidade e às comunicações comerciais.</li>
        <li>Não conferem direito a comissão os pedidos obtidos através de comunicações ou meios que violem as cláusulas {{ $n['marca'] }} e {{ $n['prospecao'] }}.</li>
    </ul>

    <h2>{{ $n['responsabilidade'] }}. Responsabilidade</h2>
    <p>
        Cada parte é responsável pelos seus próprios atos, omissões e obrigações legais, incluindo, no caso do
        Angariador/Parceiro, os dados pessoais que recolha e as comunicações que envie no âmbito da sua atividade, e o
        cumprimento do RGPD e da legislação sobre comunicações eletrónicas.
    </p>
    <p>
        A parte responsável responde perante a outra pelas coimas, indemnizações, custos ou danos, incluindo danos à
        imagem e reputação, que resultem de incumprimentos que lhe sejam imputáveis, nos termos legalmente aplicáveis, nomeadamente
        incumprimentos contratuais, comunicações indevidas, utilização abusiva da marca e violações da legislação aplicável.
    </p>

    <h2>{{ $n['despesas'] }}. Despesas</h2>
    <div class="pagamento">
        <b>Despesas da atividade de angariação</b>
        <ul>
            <li>Cada parte suporta as despesas associadas à sua própria atividade. As despesas do Angariador/Parceiro (ferramentas, subscrições, campanhas, publicidade, deslocações ou outras) <b>não são reembolsadas</b> pela Izzycar.</li>
            <li>Não há direito a adiantamentos, ajudas de custo, reembolso de despesas ou outros pagamentos, salvo acordo escrito entre as partes.</li>
            <li>A <b>única remuneração</b> do Angariador/Parceiro são as comissões previstas na cláusula {{ $n['comissoes'] }}.</li>
        </ul>
    </div>

    <h2>{{ $n['editorial'] }}. Independência Editorial e Transparência Comercial</h2>
    <p>
        O presente contrato não confere à Izzycar qualquer direito de interferência nos conteúdos editoriais, avaliações,
        comparações, recomendações, algoritmos, simuladores ou resultados apresentados pelo Angariador/Parceiro.
    </p>
    <p>O Angariador/Parceiro mantém plena autonomia na gestão dos seus conteúdos, ferramentas e plataformas.</p>
    <p>
        A remuneração prevista no presente contrato não depende da apresentação de resultados favoráveis à importação
        automóvel, nem da alteração de cálculos, avaliações ou recomendações.
    </p>
    <p>
        Sempre que a parceria seja divulgada através de websites, aplicações, plataformas digitais ou outros meios de
        comunicação, a sua natureza comercial deve ser identificada de forma clara e transparente.
    </p>
    <p>
        A disponibilização de ligações ou formulários da Izzycar constitui uma opção complementar para o utilizador, sem
        condicionar os resultados das ferramentas disponibilizadas pelo Angariador/Parceiro.
    </p>

    <h2>{{ $n['integracoes'] }}. Integrações Digitais</h2>
    <p>
        A colaboração pode incluir a disponibilização de ligações personalizadas, botões de encaminhamento, banners,
        formulários, widgets, interfaces de programação (API) ou outras soluções técnicas acordadas entre as partes.
    </p>
    <p>A implementação destas soluções deve ser previamente aprovada por ambas as partes.</p>
    <p>
        Cada parte mantém a titularidade dos seus websites, plataformas, sistemas, conteúdos e tecnologias. Salvo acordo
        escrito em contrário, cada parte suporta os custos associados à implementação e manutenção dos seus próprios
        sistemas.
    </p>
    <p>
        Nenhuma integração pode alterar as condições comerciais da Izzycar, comprometer a independência do Parceiro ou
        induzir os utilizadores em erro relativamente à identidade do prestador do serviço.
    </p>
    <p>
        Em caso de cessação do contrato, a atribuição de novos pedidos é desativada imediatamente e os materiais e
        integrações comerciais são removidos no prazo máximo de cinco dias úteis, sem prejuízo da adoção imediata de
        medidas de segurança quando necessário.
    </p>

    <h2>{{ $n['lei'] }}. Lei Aplicável e Resolução de Litígios</h2>
    {{-- REVISÃO JURÍDICA PENDENTE: texto mantido do contrato anterior; confirmar o tribunal territorialmente competente. --}}
    <p>
        O contrato rege-se pela lei portuguesa. Para a resolução de litígios é competente o tribunal da comarca do
        domicílio do Angariador/Parceiro, sem prejuízo do recurso a entidades de resolução alternativa de litígios.
    </p>
    @if($modelo)
    <p class="nota-revisao">Nota para análise: esta cláusula está assinalada para revisão jurídica, nomeadamente quanto ao tribunal territorialmente competente.</p>
    @endif

    <h2>{{ $n['assinaturas'] }}. Assinaturas</h2>
    <table class="assinaturas" width="100%">
        <tr>
            <td>
                <div style="height: 55px;"></div>
                _________________________________ <br>
                Assinatura do Angariador/Parceiro <br>
                @if($modelo)
                Nome ou designação legal: ____________________ <br>
                Representante legal (se aplicável): ____________________ <br>
                @else
                {!! $linha($parte['nome']) !!} <br>
                @if($coletiva)Representante legal: {!! $linha($parte['representante']) !!} <br>@endif
                @endif
                Data: ____ / ____ / ______
            </td>
            <td>
                <div style="height: 55px; text-align: center;">
                    @if($signaturePath)
                    <img src="{{ $signaturePath }}" alt="Assinatura" style="height: 50px;">
                    @endif
                </div>
                _________________________________ <br>
                Assinatura da Izzycar <br>
                @if($modelo)
                Data: ____ / ____ / ______
                @else
                Data: {{ $dataEmissao }}
                @endif
            </td>
        </tr>
    </table>

</body>

</html>
