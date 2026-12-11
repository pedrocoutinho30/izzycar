<?php

/**
 * Condições padrão do programa de angariadores e parceiros. Alimentam o
 * contrato (modelo e valores por omissão de um novo angariador) — não ficam
 * escritas no template do PDF.
 */
return [
    // Versão do template do contrato. Subir sempre que o texto mudar:
    // os contratos já gerados guardam a versão com que foram emitidos.
    'contrato_versao' => '2.1',

    // Comissão por importação concretizada (€), quando não há valor configurado no perfil.
    'comissao_padrao' => 100.00,

    // Durante quantos meses um cliente fica atribuído ao parceiro que o referenciou.
    'atribuicao_meses' => 12,

    // Pré-aviso mínimo para denunciar o contrato (dias).
    'pre_aviso_dias' => 15,
];
