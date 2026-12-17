<?php
/** Registro dos certificados emitidos (histórico, 2ª via e validação). */
if (!defined('CERT_OK')) { http_response_code(403); exit('Acesso direto não permitido.'); }

function cert_esc($v)
{
    $v = (string)$v;
    if (function_exists('mysql_real_escape_string')) { $e = @mysql_real_escape_string($v); if ($e !== false && $e !== null) return $e; }
    return addslashes($v);
}

function cert_q($sql) { return @mysql_query($sql); }

/** Cria a tabela do histórico na primeira vez. */
function cert_bd_prepara()
{
    static $feito = false;
    if ($feito) return;
    $feito = true;
    cert_q("CREATE TABLE IF NOT EXISTS tb_certificado (
        idCertificado INT(11) NOT NULL AUTO_INCREMENT,
        cert_tipo VARCHAR(20) NOT NULL,
        cert_nome VARCHAR(200) NOT NULL,
        cert_sexo VARCHAR(2) DEFAULT NULL,
        cert_pai VARCHAR(200) DEFAULT NULL,
        cert_mae VARCHAR(200) DEFAULT NULL,
        cert_nascimento DATE DEFAULT NULL,
        cert_data DATE DEFAULT NULL,
        cert_cong INT(11) DEFAULT NULL,
        cert_ministrante VARCHAR(200) DEFAULT NULL,
        cert_modelo VARCHAR(30) DEFAULT NULL,
        cert_livro INT(11) DEFAULT 1,
        cert_folha INT(11) DEFAULT 1,
        cert_numero INT(11) DEFAULT 1,
        cert_hash VARCHAR(40) DEFAULT NULL,
        cert_idUsuario INT(11) DEFAULT NULL,
        cert_criado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idCertificado),
        KEY k_hash (cert_hash),
        KEY k_tipo (cert_tipo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

/** Próximo número do livro (sequencial por livro). */
function cert_proximo_numero($livro)
{
    cert_bd_prepara();
    $r = cert_q("SELECT MAX(cert_numero) m FROM tb_certificado WHERE cert_livro = " . (int)$livro);
    $n = 0;
    if ($r && ($l = @mysql_fetch_assoc($r))) $n = (int)$l['m'];
    return $n + 1;
}

/**
 * Grava a emissão e devolve array com hash, livro, folha, numero.
 * 25 certificados por folha do livro de registro.
 */
function cert_registra($tipo, $r, $modelo, $cfg, $idUsuario)
{
    cert_bd_prepara();
    $livro = (int)$cfg['livro']; if ($livro < 1) $livro = 1;
    $num   = cert_proximo_numero($livro);
    $folha = (int)ceil($num / 25);
    $hash  = cert_hash($tipo, (string)@$r['nome'], (string)@$r['data_evento']);
    $sql = "INSERT INTO tb_certificado
        (cert_tipo, cert_nome, cert_sexo, cert_pai, cert_mae, cert_nascimento, cert_data, cert_cong,
         cert_ministrante, cert_modelo, cert_livro, cert_folha, cert_numero, cert_hash, cert_idUsuario)
        VALUES ('" . cert_esc($tipo) . "', '" . cert_esc(@$r['nome']) . "', '" . cert_esc(@$r['sexo']) . "',
         '" . cert_esc(@$r['pai']) . "', '" . cert_esc(@$r['mae']) . "',
         " . (@$r['nascimento'] ? "'" . cert_esc($r['nascimento']) . "'" : "NULL") . ",
         " . (@$r['data_evento'] ? "'" . cert_esc($r['data_evento']) . "'" : "NULL") . ",
         " . (int)@$r['cong_id'] . ", '" . cert_esc(@$r['ministrante']) . "', '" . cert_esc($modelo) . "',
         $livro, $folha, $num, '" . cert_esc($hash) . "', " . (int)$idUsuario . ")";
    cert_q($sql);
    return array('hash' => $hash, 'livro' => $livro, 'folha' => $folha, 'numero' => $num);
}

/** Lista o histórico (com filtro opcional). */
function cert_historico($tipo = '', $busca = '', $limite = 300)
{
    cert_bd_prepara();
    $w = array();
    if ($tipo !== '')  $w[] = "cert_tipo = '" . cert_esc($tipo) . "'";
    if ($busca !== '') $w[] = "cert_nome LIKE '%" . cert_esc($busca) . "%'";
    $sql = "SELECT * FROM tb_certificado" . ($w ? " WHERE " . implode(' AND ', $w) : '')
         . " ORDER BY idCertificado DESC LIMIT " . (int)$limite;
    $q = cert_q($sql);
    $lista = array();
    if ($q) { while ($l = @mysql_fetch_assoc($q)) $lista[] = $l; }
    return $lista;
}

function cert_por_id($id)
{
    cert_bd_prepara();
    $q = cert_q("SELECT * FROM tb_certificado WHERE idCertificado = " . (int)$id);
    return ($q && ($l = @mysql_fetch_assoc($q))) ? $l : null;
}

function cert_por_hash($hash)
{
    cert_bd_prepara();
    $q = cert_q("SELECT * FROM tb_certificado WHERE cert_hash = '" . cert_esc($hash) . "'");
    return ($q && ($l = @mysql_fetch_assoc($q))) ? $l : null;
}

/** Nome das congregações: id => nome */
function cert_congregacoes()
{
    $q = cert_q("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY cong_nome ASC");
    $a = array();
    if ($q) { while ($l = @mysql_fetch_assoc($q)) $a[(int)$l['idCongregacao']] = $l['cong_nome']; }
    return $a;
}
