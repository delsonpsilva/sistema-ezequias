<?php
// =====================================================================
//  PORTAO DA LIBERACAO — chamado pelo _guarda.php em toda tela
//  Leve de proposito: nao carrega o modulo inteiro, so olha a tabela
//  de liberacoes. Se a tabela nem existir, nao atrapalha nada.
// =====================================================================
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (function_exists('tr_portao')) return;

// de que modulo e cada tela, pelo nome do arquivo
function tr_portao_modulo($arquivo) {
  $a = strtolower($arquivo);
  $mapa = array(
    'transferencias'                              => 'transferencias',
    'entrada|saida|caixa|fundo|conciliacao'       => 'caixa',
    'membro|ficha|carteirinha|cargo|batismo|carta'=> 'membros',
    'relatorio|grafico|demonstrativo|estatistic'  => 'relatorios',
    'cupom|recibo|comprovante'                    => 'cupons',
    'calendario|agenda|evento'                    => 'calendario',
    'codigo|categoria'                            => 'codigos',
  );
  foreach ($mapa as $re => $mod) if (preg_match('/(' . $re . ')/', $a)) return $mod;
  return '';
}

// devolve true quando a tela esta fechada para esta congregacao
function tr_portao($pasta, $arquivo, $nivel, $cong) {
  // so vale para quem entra pela congregacao; sede e pastor passam direto
  if (!in_array($pasta, array('tesouro', 'secretaria', 'missoes'), true)) return false;
  if ((int)$nivel === 1 || !(int)$cong) return false;
  $mod = tr_portao_modulo($arquivo);
  if ($mod === '') return false;
  try {
    $db = function_exists('tema_db') ? tema_db() : null;
    if (!$db) {
      $f = dirname(__DIR__) . '/bd/PDOConn.php';
      if (!is_file($f)) return false;
      include $f;
      foreach (get_defined_vars() as $v) if ($v instanceof PDO) { $db = $v; break; }
    }
    if (!$db) return false;
    // quem e da sede nunca e limitado, seja qual for o setor
    $sede = (int)$db->query("SELECT MIN(idCongregacao) FROM tb_congregacao")->fetchColumn();
    if ($sede && (int)$cong === $sede) return false;
    $st = $db->prepare("SELECT cp_liberado FROM tb_cong_permissao WHERE cp_idCongregacao = ? AND cp_modulo = ?");
    $st->execute(array((int)$cong, $mod));
    $r = $st->fetchColumn();
    if ($r === false || $r === null) return false;     // nunca foi mexido: nasce liberado
    return (int)$r !== 1;
  } catch (Throwable $e) { return false; }              // tabela ausente ou banco fora: nao trava a igreja
}

// tela de "fechado", sem depender do tema da area
function tr_portao_parar($arquivo) {
  $m = tr_portao_modulo($arquivo);
  $nomes = array('caixa' => 'O caixa', 'membros' => 'Os membros', 'relatorios' => 'Os relatórios',
                 'cupons' => 'Os cupons e recibos', 'calendario' => 'O calendário',
                 'codigos' => 'Os códigos de operação', 'transferencias' => 'As transferências');
  $nome = $nomes[$m] ?? 'Esta parte do sistema';
  http_response_code(403);
  echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8">'
     . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>Acesso fechado</title>'
     . '<style>body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f8fafc;color:#1f2937;'
     . 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}'
     . '.c{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:28px;max-width:460px;box-shadow:0 1px 3px rgba(0,0,0,.06)}'
     . 'h1{font-size:19px;margin:0 0 10px}p{margin:0 0 10px;line-height:1.55;color:#4b5563}'
     . 'a{display:inline-block;margin-top:8px;color:#4f46e5;text-decoration:none;font-weight:600}</style>'
     . '</head><body><div class="c"><h1>' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . ' não está liberado</h1>'
     . '<p>A sede ainda não liberou esta parte do sistema para a sua congregação.</p>'
     . '<p>Fale com o pastor presidente — ele libera isso na Central do Pastor.</p>'
     . '<a href="index">Voltar ao início</a></div></body></html>';
  exit;
}
