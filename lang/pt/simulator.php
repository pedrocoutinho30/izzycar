<?php

// Simulador de custos de importação (frontend.cost-simulator e página de resultado). Os textos, os avisos e as
// estimativas são os da página anterior; só a estrutura mudou. Frases novas ou alteradas em pedro-review.md (T11).
// Nada aqui altera o cálculo (CostSimulatorController e ImportSimulatorController não mudam).
return [
    'seo' => [
        'title' => 'Simulador de Custos de Importação Automóvel',
        'description' => 'Simule os custos de importar o seu carro para Portugal. Estimativa detalhada e transparente, incluindo ISV, transporte e todos os encargos. Sem surpresas.',
        'og_title' => 'Simulador de Custos de Importação | Izzycar',
        'og_description' => 'Calcule gratuitamente o ISV, transporte, IPO e todos os encargos de importar o seu carro. Resultado enviado por email, sem compromisso.',
        'app_description' => 'Calcule gratuitamente os custos de importar o seu carro para Portugal: ISV, transporte, IPO, IMT, matrícula e todos os encargos.',
        'offer_description' => 'Simulação gratuita e sem registo',
        'result_title' => 'Resultado da simulação de custos',
        'result_description' => 'Estimativa de custos de importação do seu veículo para Portugal.',
    ],

    'breadcrumb' => 'Simulador de Custos',

    'form' => [
        'eyebrow' => 'Simulador de Custos',
        'title' => 'Quanto custa importar o seu carro?',
        'subtitle' => 'Preencha os dados do veículo e receba uma estimativa completa no seu email — ISV, transporte e todos os custos incluídos.',
        'pills' => ['Cálculo ISV automático', 'Enviado por email', 'Sem compromisso'],
        'pills_label' => 'Vantagens do simulador',
        'label' => 'Simulador de custos de importação',

        'sent_title' => 'Email enviado!',
        'sent_text' => 'Enviámos o resultado para :email. Verifique também a pasta de spam se não receber em breve.',

        'vehicle' => ['title' => 'Detalhes do Veículo', 'text' => 'Informação técnica necessária para o cálculo do ISV'],
        'personal' => ['title' => 'Os seus dados', 'text' => 'Enviamos o resultado detalhado para o seu email'],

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
            'name' => 'Nome completo',
            'email' => 'Email',
            'phone' => 'Telefone',
        ],

        'placeholders' => [
            'brand' => 'Selecione a marca',
            'model' => 'Selecione o modelo',
            'cilindrada' => 'ex: 1998',
            'co2' => 'ex: 120',
            'valor_carro' => '30 000',
            'name' => 'O seu nome',
            'email' => 'email@exemplo.pt',
            'phone' => '+351 9XX XXX XXX',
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

        'consent_privacy' => 'Li e aceito o tratamento dos meus dados pessoais conforme a',
        'privacy_link' => 'Política de Privacidade',
        'new_tab' => '(abre num novo separador)',
        'consent_newsletter' => 'Quero receber novidades e oportunidades por email',

        'submit' => 'Simular Custos',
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
        'title' => 'Olá, :name!',
        'subtitle' => 'Aqui está a estimativa de custos para importar o seu veículo para Portugal.',
        'total_hero' => 'Total Chave na Mão (estimativa)',

        'breakdown' => ['title' => 'Decomposição de Custos', 'text' => 'Valores estimados com base nos dados fornecidos'],
        'car' => ['name' => 'Valor do Carro', 'hint' => 'Preço de aquisição no país de origem'],
        'isv' => ['name' => 'ISV', 'hint' => 'Imposto sobre veículos — calculado automaticamente'],
        'services' => ['name' => 'Serviços Izzycar', 'hint' => 'Transporte · IPO · IMT · Matrícula · Gestão do processo'],
        'total' => 'Total Chave na Mão',
        'disclaimer' => 'Valores estimados. Para uma cotação vinculativa e personalizada, contacte-nos.',

        'new' => 'Nova Simulação',
        'import' => 'Quero Importar',

        'isv_detail' => ['title' => 'Detalhe do Cálculo ISV', 'text' => 'Decomposição das componentes do Imposto sobre Veículos'],
    ],
];
