<?php
/** Configurações, textos e dados dos certificados. */
if (!defined('CERT_OK')) { http_response_code(403); exit('Acesso direto não permitido.'); }

define('CERT_CFG_ARQ', __DIR__ . '/config.json');

function cert_cfg_padrao()
{
    return array(
        'igreja_nome'      => '@@IGREJA_NOME_MAI@@',
        'igreja_completo'  => '@@IGREJA_NOME_MAI@@',
        'endereco'         => '@@ENDERECO@@ · @@CIDADE_UF@@ · CEP @@CEP@@ · CNPJ @@CNPJ@@',
        'cidade'           => '@@CIDADE_UF@@',
        'presidente_nome'  => '',
        'presidente_cargo' => 'Pastor Presidente',
        'presidente_assin' => 'sig-pr-presidente.png',
        'secretario_nome'  => '',
        'secretario_cargo' => 'Secretário(a)',
        'secretario_assin' => '',
        'modelo_apresentacao' => 'dourado',
        'modelo_batismo'      => 'dourado',
        'vers_apresentacao'   => '“Deixai vir a mim os pequeninos, porque dos tais é o reino de Deus.” Marcos 10:14',
        'vers_batismo'        => '“Ide, portanto, fazei discípulos de todas as nações, batizando-os em nome do Pai, e do Filho, e do Espírito Santo.” Mateus 28:19',
        'qr_ativo'            => 1,
        'registro_ativo'      => 1,
        'livro'               => 1,
        'url_validacao'       => '@@URL_SISTEMA@@/validacao-certificado?key=',
    );
}

function cert_cfg()
{
    $p = cert_cfg_padrao();
    if (is_file(CERT_CFG_ARQ)) {
        $j = json_decode(@file_get_contents(CERT_CFG_ARQ), true);
        if (is_array($j)) $p = array_merge($p, $j);
    }
    return $p;
}

function cert_cfg_grava($novo)
{
    $atual = cert_cfg();
    $dados = array_merge($atual, $novo);
    return @file_put_contents(CERT_CFG_ARQ, json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/* ---------- datas por extenso ---------- */

function cert_mes($m)
{
    $a = array(1=>'Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro');
    $m = (int)$m;
    return isset($a[$m]) ? $a[$m] : '';
}

function cert_extenso($data)
{
    if (!$data) return '';
    $t = strtotime($data);
    if (!$t) return '';
    return date('d', $t) . ' de ' . cert_mes(date('m', $t)) . ' de ' . date('Y', $t);
}

function cert_data_br($data)
{
    $t = strtotime($data);
    return $t ? date('d/m/Y', $t) : '';
}

/* ---------- caminhos de imagem ---------- */

function cert_arquivos($cfg)
{
    $i = CERT_IMG . '/';
    return array(
        'logo'        => is_file($i . 'logo.png') ? $i . 'logo.png' : null,
        'logo_branco' => is_file($i . 'logo_white.png') ? $i . 'logo_white.png' : null,
        'logo_wm'     => is_file($i . 'logo-wm.png') ? $i . 'logo-wm.png' : null,
        'sig_pres'    => ($cfg['presidente_assin'] && is_file($i . $cfg['presidente_assin'])) ? $i . $cfg['presidente_assin'] : null,
        'sig_sec'     => ($cfg['secretario_assin'] && is_file($i . $cfg['secretario_assin'])) ? $i . $cfg['secretario_assin'] : null,
    );
}

/**
 * Monta tudo o que os modelos precisam.
 * $r: nome, sexo (1 M / 2 F), pai, mae, nascimento, congregacao, data_evento,
 *     ministrante, registro, qrurl, cong_id
 */
function cert_monta($tipo, $r, $cfg = null)
{
    if ($cfg === null) $cfg = cert_cfg();
    $arq = cert_arquivos($cfg);
    $f   = ((string)@$r['sexo'] === '2');
    $nome = trim(preg_replace('/\s+/u', ' ', (string)@$r['nome']));
    $dataEvento = @$r['data_evento'] ? $r['data_evento'] : date('Y-m-d');
    $dtExt = cert_extenso($dataEvento);
    $cong  = trim((string)@$r['congregacao']);
    $ondeC = ($cong && mb_stripos($cong, 'sede', 0, 'UTF-8') === false) ? ', congregação ' . $cong : '';

    $d = array(
        'tipo'            => $tipo,
        'sexo'            => @$r['sexo'],
        'nome'            => mb_strtoupper($nome, 'UTF-8'),
        'igreja_nome'     => $cfg['igreja_nome'],
        'igreja_endereco' => $cfg['endereco'],
        'local_data'      => $cfg['cidade'] . ', ' . $dtExt,
        'registro'        => @$r['registro'],
        'qrurl'           => @$r['qrurl'],
        'logo'            => $arq['logo'],
        'logo_branco'     => $arq['logo_branco'],
        'logo_wm'         => $arq['logo_wm'],
    );

    $assin = array(array('nome' => $cfg['presidente_nome'], 'cargo' => $cfg['presidente_cargo'], 'img' => $arq['sig_pres']));
    if (trim((string)$cfg['secretario_nome']) !== '' || $tipo === 'batismo') {
        $assin[] = array('nome' => $cfg['secretario_nome'], 'cargo' => $cfg['secretario_cargo'], 'img' => $arq['sig_sec']);
    }
    $d['assinaturas'] = $assin;

    if ($tipo === 'apresentacao') {
        $nasc = cert_extenso(@$r['nascimento']);
        $pai  = trim((string)@$r['pai']);
        $mae  = trim((string)@$r['mae']);
        $filho = $f ? 'filha' : 'filho';
        $pais = ($pai && $mae) ? ", $filho de $pai e $mae" : ($pai ? ", $filho de $pai" : ($mae ? ", $filho de $mae" : ''));
        $nascTxt = $nasc ? ($f ? 'nascida em ' . $nasc : 'nascido em ' . $nasc) : '';

        $d['titulo']    = 'Certificado de Dedicação';
        $d['subtitulo'] = 'Apresentação de Criança';
        $d['intro']     = 'Pelo presente certificamos que';
        $d['destaque']  = $f ? 'FOI OFERECIDA AO SENHOR EM DEDICAÇÃO' : 'FOI OFERECIDO AO SENHOR EM DEDICAÇÃO';
        $corpo = ($nascTxt ? $nascTxt : '') . $pais;
        $corpo = trim($corpo, ', ');
        $d['corpo'] = ($corpo ? $corpo . ', ' : '')
            . ($f ? 'foi apresentada e dedicada ao Senhor' : 'foi apresentado e dedicado ao Senhor')
            . ' na ' . $cfg['igreja_completo'] . $ondeC . ', no dia ' . $dtExt . '.';
        $d['versiculo'] = $cfg['vers_apresentacao'];
        // textos no formato antigo, para o modelo Clássico
        $d['classico_linha1'] = 'Pelo presente se faz constar que ' . $d['nome'] . ($nascTxt ? ', ' . $nascTxt : '') . $pais;
        $d['classico_linha2'] = 'Na ' . $cfg['igreja_completo'] . ', no dia ' . $dtExt . '.';
        $d['fundo'] = cert_fundo_classico('apresentacao', @$r['cong_id']);
    } else {
        $bat = $f ? 'batizada' : 'batizado';
        $d['titulo']    = 'Certificado de Batismo';
        $d['subtitulo'] = 'Batismo nas Águas';
        $d['intro']     = 'Certificamos que';
        $d['destaque']  = '';
        $d['corpo'] = 'Foi ' . $bat . ' em nome do Pai, do Filho e do Espírito Santo, no dia ' . $dtExt
            . ', na ' . $cfg['igreja_completo'] . $ondeC . '.';
        $d['versiculo'] = $cfg['vers_batismo'];
        $d['fundo'] = cert_fundo_classico('batismo', @$r['cong_id']);
    }

    if (!empty($r['ministrante'])) {
        $d['corpo'] = rtrim($d['corpo'], '.') . ', pelo ministério de ' . trim($r['ministrante']) . '.';
    }
    return $d;
}

// arte de fundo do modelo Clássico (corrige o caso da congregação, que usa .png)
function cert_fundo_classico($tipo, $congId)
{
    $i = CERT_IMG . '/';
    if ($tipo === 'batismo') {
        return is_file($i . 'bg-batismo.jpg') ? $i . 'bg-batismo.jpg' : null;
    }
    if ((int)$congId !== 1) {
        foreach (array('bg-infantil-cong.png', 'bg-infantil-cong.jpg', 'bg-infantil.jpg') as $f) {
            if (is_file($i . $f)) return $i . $f;
        }
        return null;
    }
    return is_file($i . 'bg-infantil.jpg') ? $i . 'bg-infantil.jpg' : null;
}

/* ---------- registro e validação ---------- */

function cert_hash($tipo, $nome, $data)
{
    return substr(hash('sha256', $tipo . '|' . $nome . '|' . $data . '|' . bin2hex(random_bytes(8))), 0, 20);
}

function cert_texto_registro($cfg, $livro, $folha, $num)
{
    if (empty($cfg['registro_ativo'])) return '';
    return 'Livro ' . str_pad($livro, 2, '0', STR_PAD_LEFT)
         . '  ·  Folha ' . str_pad($folha, 3, '0', STR_PAD_LEFT)
         . '  ·  Nº ' . str_pad($num, 4, '0', STR_PAD_LEFT);
}
