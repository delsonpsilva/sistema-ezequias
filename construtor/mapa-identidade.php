<?php
/**
 * Mapa de identidade do Sistema Ezequias
 * -------------------------------------------------------------
 * Tudo o que esta preso ao nome da igreja de origem e que precisa
 * virar configuracao. A ordem importa: do mais especifico para o
 * mais generico, senao uma troca curta estraga uma longa.
 */
return array(

    // --- enderecos de internet (antes do resto, por conterem a sigla) ---
    'https://sistema.ieadescpi.com.br' => '@@URL_SISTEMA@@',
    'sistema.ieadescpi.com.br'         => '@@HOST_SISTEMA@@',
    'https://ebd.ieadescpi.com.br'     => '@@URL_EBD@@',
    'ebd.ieadescpi.com.br'             => '@@HOST_EBD@@',
    'nao-responda@ieadescpi.com.br'    => '@@EMAIL_SISTEMA@@',
    'arquivos-ieadescpi'               => 'arquivos-@@SLUG@@',

    // --- nome completo, em caixa alta ---
    'IGREJA EVANGÉLICA ASSEMBLEIA DE DEUS DE SANTA CRUZ DO PIAUÍ'    => '@@IGREJA_NOME_MAI@@',
    'IGREJA EVANGÉLICA ASSEMBLEIA DE DEUS EM SANTA CRUZ DO PIAUÍ'    => '@@IGREJA_NOME_MAI@@',
    'IGREJA EVANGÉLICA ASSEMBLEIA DE DEUS - SANTA CRUZ DO PIAUÍ/PI'  => '@@IGREJA_NOME_MAI@@',
    'IGREJA EVANGELICA ASSEMBLEIA DE DEUS DE SANTA CRUZ DO PIAUI'    => '@@IGREJA_NOME_MAI@@',

    // --- nome completo, em caixa mista ---
    'Igreja Evangélica Assembleia de Deus em Santa Cruz do Piauí' => '@@IGREJA_NOME@@',
    'Igreja Evangélica Assembleia de Deus de Santa Cruz do Piauí' => '@@IGREJA_NOME@@',
    'Igreja Evangélica Assembleia de Deus — Santa Cruz do Piauí'  => '@@IGREJA_NOME@@',
    'Igreja Evangélica Assembleia de Deus – Santa Cruz do Piauí'  => '@@IGREJA_NOME@@',

    // --- nome curto ---
    'SECRETARIA DE MISSÕES DA ASSEMBLEIA DE DEUS — SANTA CRUZ DO PIAUÍ' => 'SECRETARIA DE MISSÕES — @@IGREJA_NOME_MAI@@',
    'ESCOLA BÍBLICA DOMINICAL — ASSEMBLEIA DE DEUS EM SANTA CRUZ DO PIAUÍ' => 'ESCOLA BÍBLICA DOMINICAL — @@IGREJA_NOME_MAI@@',
    'Assembleia de Deus em Santa Cruz do Piauí' => '@@IGREJA_NOME_CURTO@@',
    'Assembleia de Deus de Santa Cruz do Piauí' => '@@IGREJA_NOME_CURTO@@',
    'AD de Santa Cruz do Piauí'                 => '@@IGREJA_NOME_CURTO@@',
    'IEAD Santa Cruz do Piauí'                  => '@@IGREJA_NOME_CURTO@@',

    // --- cidade e estado ---
    'SANTA CRUZ DO PIAUÍ - PI' => '@@CIDADE_UF_MAI@@',
    'SANTA CRUZ DO PIAUÍ – PI' => '@@CIDADE_UF_MAI@@',
    'Santa Cruz do Piauí - PI' => '@@CIDADE_UF@@',
    'Santa Cruz do Piauí – PI' => '@@CIDADE_UF@@',
    'Santa Cruz do Piaui'      => '@@CIDADE@@',
    'Santa Cruz do Piauí'      => '@@CIDADE@@',
    'SANTA CRUZ DO PIAUÍ'      => '@@CIDADE_MAI@@',

    // --- documentos e endereco fisico ---
    '08.201.510/0001-39'                   => '@@CNPJ@@',
    'Rua Marechal Deodoro, nº 345, Centro' => '@@ENDERECO@@',
    'R. Mal. Deodoro, 345'                 => '@@ENDERECO@@',
    // os dois CEPs: o correto e o que estava divergente nos recibos
    '64.545-000' => '@@CEP@@',
    '63.545-000' => '@@CEP@@',

    // --- sigla (por ultimo: e a troca mais curta) ---
    'IEADESCPI'  => '@@SIGLA@@',
    'ieadescpi'  => '@@SLUG@@',
);
