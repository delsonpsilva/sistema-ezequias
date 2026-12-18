<?php
// =====================================================================
//  LIBERACAO POR CONGREGACAO
//  O pastor presidente liga e desliga, por congregacao, o que cada uma
//  pode usar. Enquanto nada for mexido, tudo nasce liberado, para nao
//  mudar o que a igreja ja vinha usando.
// =====================================================================
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/_base.php';

function tr_modulos() {
  return array(
    'membros'        => array('Membros',               'Cadastrar e alterar os membros da congregação'),
    'caixa'          => array('Caixa',                 'Lançar entradas e saídas da tesouraria da congregação'),
    'transferencias' => array('Transferências',        'Enviar repasse para a sede e confirmar o que a sede manda'),
    'relatorios'     => array('Relatórios',            'Relatórios e gráficos da congregação'),
    'cupons'         => array('Cupons e recibos',      'Imprimir cupom de contribuição e recibos'),
    'calendario'     => array('Calendário',            'Agenda e calendário anual'),
    'codigos'        => array('Códigos de operação',   'Mexer nos códigos de entrada e saída'),
    'escola'         => array('Escola Dominical',      'Chamada e secretaria da Escola Dominical'),
  );
}

// tudo que o pastor desligou, por congregacao
function tr_permissoes($cong, $recarregar = false) {
  static $cache = array();
  $cong = (int)$cong;
  if ($recarregar) unset($cache[$cong]);
  if (isset($cache[$cong])) return $cache[$cong];
  $r = array();
  try {
    foreach (tr_linhas("SELECT cp_modulo, cp_liberado FROM tb_cong_permissao WHERE cp_idCongregacao = ?", array($cong)) as $l)
      $r[$l['cp_modulo']] = (int)$l['cp_liberado'] === 1;
  } catch (Throwable $e) {}
  return $cache[$cong] = $r;
}

// a sede nunca e limitada; o que nao foi mexido nasce liberado
function tr_liberado($modulo, $cong = null) {
  if (tr_sede()) return true;
  $cong = $cong === null ? tr_cong() : (int)$cong;
  if (!$cong || $cong === tr_cong_sede()) return true;
  $p = tr_permissoes($cong);
  return array_key_exists($modulo, $p) ? $p[$modulo] : true;
}

// trava uma tela inteira
function tr_exigir($modulo) {
  if (tr_liberado($modulo)) return;
  $m = tr_modulos();
  $nome = isset($m[$modulo]) ? $m[$modulo][0] : $modulo;
  http_response_code(403);
  $titulo = 'Acesso fechado';
  echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8">'
     . '<meta name="viewport" content="width=device-width, initial-scale=1">'
     . '<title>' . h($titulo) . '</title>'
     . '<style>body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f8fafc;color:#1f2937;'
     . 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}'
     . '.c{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:28px;max-width:460px;box-shadow:0 1px 3px rgba(0,0,0,.06)}'
     . 'h1{font-size:19px;margin:0 0 10px}p{margin:0 0 10px;line-height:1.55;color:#4b5563}'
     . 'a{display:inline-block;margin-top:8px;color:#4f46e5;text-decoration:none;font-weight:600}</style>'
     . '</head><body><div class="c"><h1>' . h($nome) . ' não está liberado</h1>'
     . '<p>A sede ainda não liberou esta parte do sistema para a sua congregação.</p>'
     . '<p>Fale com o pastor presidente, que libera isso na Central do Pastor.</p>'
     . '<a href="index.php">Voltar</a></div></body></html>';
  exit;
}

function tr_salvar_permissoes($cong, array $ligados) {
  $cong = (int)$cong;
  if (!$cong) return 'Escolha a congregação.';
  if ($cong === tr_cong_sede()) return 'A sede não é limitada por aqui.';
  if (!tr_admin()) return 'Só o pastor presidente mexe nas liberações.';
  try {
    foreach (array_keys(tr_modulos()) as $m) {
      $v = in_array($m, $ligados, true) ? 1 : 0;
      tr_q("INSERT INTO tb_cong_permissao (cp_idCongregacao, cp_modulo, cp_liberado) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE cp_liberado = VALUES(cp_liberado)", array($cong, $m, $v));
    }
    tr_permissoes($cong, true);   // o que acabou de ser gravado vale ja nesta tela
    return '';
  } catch (Throwable $e) {
    error_log('Permissao congregacao: ' . $e->getMessage());
    return 'Não consegui gravar as liberações: ' . $e->getMessage();
  }
}
