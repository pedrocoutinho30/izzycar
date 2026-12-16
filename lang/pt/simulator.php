<?php

// Simulador de custos de importação (frontend.cost-simulator e página de resultado). Os textos, os avisos e as
// estimativas são os da página anterior; só a estrutura mudou. Frases novas ou alteradas em pedro-review.md (T11).
// Nada aqui altera o cálculo (CostSimulatorController e ImportSimulatorController não mudam).
return [
    'seo' => [
        'title' => 'Simulador de Custos de Importação Automóvel',
        'description' => 'Simule os custos de importar o seu carro para Portugal. Estimativa detalhada e transparente, incluindo ISV, transporte e todos os encargos. Sem surpresas.',
        'og_title' => 'Simulador de Custos de Importação | Izzycar',
        'og_description' => 'Calcule gratuitamente o ISV, transporte, IPO e todos os encargos de importar o seu carro. Resultado imediato, sem registo e sem compromisso.',
        'app_description' => 'Calcule gratuitamente os custos de importar o seu carro para Portugal: ISV, transporte, IPO, IMT, matrícula e todos os encargos.',
        'offer_description' => 'Simulação gratuita e sem registo',
        'result_title' => 'Resultado da simulação de custos',
        'result_description' => 'Estimativa de custos de importação do seu veículo para Portugal.',
    ],

    'breadcrumb' => 'Simulador de Custos',

    'form' => [
        'eyebrow' => 'Simulador de Custos',
        'title' => 'Quanto custa importar o seu carro?',
        'subtitle' => 'Preencha os dados do veículo e veja de imediato uma estimativa completa — ISV, transporte e todos os custos incluídos. Sem dar o seu email.',
        'pills' => ['Cálculo ISV automático', 'Resultado imediato', 'Sem registo nem compromisso'],
        'pills_label' => 'Vantagens do simulador',
        'label' => 'Simulador de custos de importação',


        'vehicle' => ['title' => 'Detalhes do Veículo', 'text' => 'Informação técnica necessária para o cálculo do ISV'],

        'fields' => [
            'pais_matricula' => 'País da matrícula',
            'estado_viatura' => 'Estado da viatura',
            'brand' => 'Marca',
            'model' => 'Modelo',
            'data_matricula' => 'Data da matrícula',
            'combustivel' => 'Combustível',
            'cilindrada' => 'Cilindrada (cc)',
            'tipo_medicao' => 'Método de homolog. CO₂',
            'co2' => 'CO₂ (g/km)',
            'emissao_particulas' => 'Emissão de partículas (g/km)',
            'tipo_veiculo' => 'Tipo de veículo',
            'autonomia' => 'Autonomia da bateria',
            'valor_carro' => 'Valor do carro (€)',
        ],

        'placeholders' => [
            'brand' => 'Selecione a marca',
            'model' => 'Selecione o modelo',
            'cilindrada' => 'ex: 1998',
            'co2' => 'ex: 120',
            'valor_carro' => '30 000',
        ],

        // Textos dos antigos balões de ajuda, agora visíveis por baixo do campo.
        'hints' => [
            'cilindrada' => 'Volume total dos cilindros do motor em centímetros cúbicos (cc). Encontra este valor no livro de serviço, título de registo ou ficha técnica do veículo.',
            'tipo_medicao' => 'WLTP é o ciclo de ensaio mais recente (obrigatório desde set. 2018). NEDC é o método antigo. Verifique na ficha técnica ou documento de homologação do veículo.',
            'co2' => 'Emissões de dióxido de carbono em gramas por quilómetro. Este valor afeta diretamente o ISV. Encontra-o na ficha técnica, certificado de conformidade (COC) ou no registo do veículo.',
            'emissao_particulas' => 'Emissão de partículas sólidas do motor (aplicável a motores Diesel). Motores Euro 6 emitem tipicamente ≤ 0.0001 g/km. Consulte a ficha técnica ou o certificado de conformidade (COC).',
            'autonomia' => 'Só para híbridos plug-in.',
            'valor_carro' => 'Entre :min € e :max €.',
        ],

        'options' => [
            'pais_matricula' => ['uniao-europeia' => 'Estado-Membro da União Europeia', 'outro' => 'Outro país'],
            'estado_viatura' => ['usado' => 'Usado', 'novo' => 'Novo'],
            'combustivel' => ['gasolina' => 'Gasolina', 'diesel' => 'Diesel', 'eletrico' => 'Elétrico'],
            'tipo_medicao' => ['WLTP' => 'WLTP (após 2018)', 'NEDC' => 'NEDC (antes de 2018)'],
            'emissao_particulas' => ['+0.0001' => 'Alto — > 0.0001 g/km (Euro 5 ou anterior)', '-0.0001' => 'Baixo — ≤ 0.0001 g/km (Euro 6)'],
            'tipo_veiculo' => ['passageiros' => 'Ligeiro de passageiros', 'hibrido' => 'Ligeiro Híbrido', 'hibrido_plug_in' => 'Ligeiro Híbrido Plug-in'],
            'autonomia' => ['igual_superior' => '≥ 50 km', 'inferior' => '< 50 km'],
        ],


        'no_data_note' => 'Não precisa de indicar nome, email nem telefone para ver o resultado.',
        'submit' => 'Ver resultado',
        'calculating' => 'A calcular…',

        // Mensagens do JS (valor do carro), em PT-PT.
        'js' => [
            'invalid' => 'Insira um valor válido (ex: 30 000)',
            'min' => 'Valor mínimo: :value €',
            'max' => 'Valor máximo: :value €',
            'ok' => 'Valor: :value €',
        ],
    ],

    'result' => [
        'eyebrow' => 'Simulação concluída',
        'title' => 'O resultado da sua simulação',
        'title_named' => 'Olá, :name!',
        'subtitle' => 'Aqui está a estimativa de custos para importar o seu veículo para Portugal.',
        'total_hero' => 'Custo total estimado (chave na mão)',

        'vehicle' => ['title' => 'Viatura simulada', 'text' => 'Dados usados no cálculo'],
        'breakdown' => ['title' => 'Discriminação de custos', 'text' => 'Valores estimados com base nos dados fornecidos'],
        'car' => ['name' => 'Valor de aquisição', 'hint' => 'Preço de compra da viatura no país de origem'],
        'isv' => ['name' => 'ISV estimado', 'hint' => 'Imposto sobre veículos — calculado automaticamente'],
        'services' => ['name' => 'Serviços e encargos', 'hint' => 'Importação, transporte, legalização e restantes encargos'],
        'total' => 'Custo total estimado',
        'disclaimer' => 'Os valores são estimativas e podem variar em função das características e da documentação efetiva da viatura. Para uma cotação vinculativa e personalizada, contacte-nos.',

        'new' => 'Nova simulação',

        'pdf' => ['title' => 'Guardar esta simulação', 'text' => 'Sem registo e sem dar o seu email.', 'button' => 'Descarregar PDF'],
        'email' => [
            'title' => 'Receber por email',
            'text' => 'Opcional: enviamos o resumo e o PDF para o endereço que indicar. Não o usamos para mais nada.',
            'label' => 'O seu email',
            'button' => 'Enviar simulação',
            'sent' => 'Simulação enviada para :email. Verifique também a pasta de spam.',
        ],

        'cta' => [
            'title' => 'Quer avançar com esta importação?',
            'text' => 'A IzzyCar pode ajudá-lo a encontrar o veículo, validar o negócio, tratar do transporte e assegurar todo o processo de legalização até à entrega em Portugal.',
            'button' => 'Quero ajuda com esta importação',
            'done_title' => 'Pedido recebido',
            'done_text' => 'Obrigado! Recebemos o seu pedido de acompanhamento e vamos contactá-lo em breve.',
        ],

        'isv_detail' => ['title' => 'Detalhe do Cálculo ISV', 'text' => 'Decomposição das componentes do Imposto sobre Veículos'],
    ],

    'contact' => [
        'title' => 'Pedido de acompanhamento',
        'intro' => 'Está a pedir à IzzyCar que o contacte para acompanhar esta importação. Não é apenas o envio da simulação.',
        'fields' => [
            'name' => 'Nome completo',
            'email' => 'Email',
            'phone' => 'Telemóvel',
            'situacao' => 'Situação atual',
            'prazo' => 'Prazo previsto',
            'observacoes' => 'Observações',
        ],
        'optional' => 'opcional',
        'select' => 'Selecione',
        'situacoes' => [
            'encontrei' => 'Já encontrei o veículo',
            'a_procura' => 'Ainda estou à procura de veículo',
            'a_avaliar' => 'Estou apenas a avaliar possibilidades',
        ],
        'prazos' => [
            'imediato' => 'Imediatamente',
            '1_mes' => 'Dentro de 1 mês',
            '3_meses' => 'Dentro de 3 meses',
            '6_meses' => 'Dentro de 6 meses',
            'sem_prazo' => 'Sem prazo definido',
        ],
        'consent' => 'Autorizo a IzzyCar a contactar-me (por telefone, email ou mensagem) para responder a este pedido, de acordo com a',
        'privacy_link' => 'Política de Privacidade',
        'new_tab' => '(abre num novo separador)',
        'newsletter' => 'Quero também receber novidades e oportunidades por email (opcional)',
        'submit' => 'Pedir acompanhamento',
    ],
];
