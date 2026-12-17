<?php
/** Carregador comum das telas e geradores de certificado. */
if (!isset($CERT_PASTA)) { http_response_code(403); exit('Acesso direto não permitido.'); }
if (!defined('CERT_OK')) define('CERT_OK', 1);

$CERT_RAIZ_DIR = dirname(dirname(__DIR__));
@include_once $CERT_RAIZ_DIR . '/verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) @verifica();
@include_once $CERT_RAIZ_DIR . '/bd/ManipulaDados.php';
if (class_exists('ManipulaDados')) { $CERT_CONN = new ManipulaDados(); }
$conn = isset($CERT_CONN) ? $CERT_CONN : null;   // o Menu.php do sistema conta com $conn

require_once __DIR__ . '/cert_motor.php';
require_once __DIR__ . '/cert_dados.php';
require_once __DIR__ . '/cert_bd.php';
require_once __DIR__ . '/cert_modelos.php';

$CERT_NIVEIS_PASTA = array('admin' => 1, 'tesouraria' => 2, 'secretario' => 3, 'tesouro' => 4,
                           'secretaria' => 5, 'missoes' => 6, 'departamento' => 7);
$CERT_PASTA_NOME = basename($CERT_PASTA);
if (function_exists('testeNivel') && isset($CERT_NIVEIS_PASTA[$CERT_PASTA_NOME])) {
    @testeNivel($CERT_NIVEIS_PASTA[$CERT_PASTA_NOME]);
}

$CERT_USUARIO = isset($_SESSION['idUsuario']) ? (int)$_SESSION['idUsuario'] : 0;
$CERT_NIVEL   = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
$CERT_CFG     = cert_cfg();

function cert_post($c, $p = '') { return isset($_POST[$c]) ? trim((string)$_POST[$c]) : $p; }
function cert_get($c, $p = '')  { return isset($_GET[$c])  ? trim((string)$_GET[$c])  : $p; }
function cert_h($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }

/** dd/mm/aaaa ou aaaa-mm-dd  ->  aaaa-mm-dd */
function cert_data_iso($v)
{
    $v = trim((string)$v);
    if ($v === '') return '';
    if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $v, $m)) return $m[3] . '-' . $m[2] . '-' . $m[1];
    if (preg_match('#^\d{4}-\d{2}-\d{2}$#', $v)) return $v;
    $t = strtotime($v);
    return $t ? date('Y-m-d', $t) : '';
}

/** Cabeçalho das telas (mesmo visual do sistema).
 *  Vem em duas partes porque o Menu.php do sistema tem de ser incluído
 *  no escopo global da página, e não de dentro de uma função. */
function cert_topo($titulo)
{
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge">'
       . '<title>' . cert_h($titulo) . ' - @@IGREJA_NOME_CURTO@@</title>'
       . '<meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">'
       . '<link rel="stylesheet" href="../css/bootstrap.min.css"><link rel="stylesheet" href="../fa/css/font-awesome.min.css">'
       . '<link rel="stylesheet" href="../css/AdminLTE.min.css"><link rel="stylesheet" href="../css/skin-red.css">'
       . '<link rel="stylesheet" href="../css/style.css"><link rel="shortcut icon" href="../img/favicon.png">'
       . '<script src="../js/jquery.min.js"></script><script src="../js/bootstrap.min.js"></script>'
       . '<script src="../js/jquery.mask.js"></script>'
       . '<style>
            .cert-op{border:2px solid #e3e3e3;border-radius:6px;padding:10px 12px;margin-bottom:10px;cursor:pointer;transition:all .15s;background:#fff}
            .cert-op:hover{border-color:#b9c7d4}
            .cert-op.sel{border-color:#dd4b39;box-shadow:0 0 0 1px #dd4b39 inset}
            .cert-op input{margin-right:7px}
            .cert-op b{font-size:14px}
            .cert-op small{display:block;color:#888;margin-top:3px;line-height:1.35}
            .cert-barra{margin-bottom:12px}
            .cert-barra .btn{margin-right:6px}
          </style></head>'
       . '<body class="hold-transition skin-red sidebar-mini"><div class="wrapper">';
}

function cert_titulo($titulo)
{
    echo '<div class="content-wrapper"><section class="content-header" style="padding-top:0"><div class="row"><div class="col-lg-12">'
       . '<h3>' . $titulo . '</h3></div></div></section><section class="content">';
}

function cert_fim_conteudo()
{
    echo '</section></div>';
}

function cert_fim_pagina()
{
    echo '</div><script src="../js/adminlte.min.js"></script>
          <script>
            $(function(){
              $(".date").mask("00/00/0000");
              $(document).on("change", ".cert-op input[type=radio]", function(){
                var g = $(this).attr("name");
                $(".cert-op input[name=\'"+g+"\']").each(function(){
                  $(this).closest(".cert-op").toggleClass("sel", this.checked);
                });
              });
              $(".cert-op input[type=radio]:checked").each(function(){ $(this).closest(".cert-op").addClass("sel"); });
            });
          </script></body></html>';
}

/** Caixa de escolha do modelo. */
function cert_caixa_modelos($tipo, $atual)
{
    $ms = cert_modelos_disponiveis($tipo);
    echo '<div class="row">';
    foreach ($ms as $id => $m) {
        $sel = ($id === $atual) ? ' checked' : '';
        echo '<div class="col-md-6"><label class="cert-op' . ($sel ? ' sel' : '') . '">'
           . '<input type="radio" name="modelo" value="' . cert_h($id) . '"' . $sel . '>'
           . '<b>' . cert_h($m['nome']) . '</b><small>' . cert_h($m['desc']) . '</small></label></div>';
    }
    echo '</div>';
}
