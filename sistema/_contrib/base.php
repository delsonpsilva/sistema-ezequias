<?php
// Contribuições por pessoa: alerta de "já contribuiu este mês" e relatório unificado (09/11/2026).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/../_fundos/base.php';
if (!function_exists('ct_caixas')) {
  // caixas que cada nível pode ver (fundos patrimoniais ficam de fora: não têm contribuintes)
  function ct_caixas($uid, $niv) {
    $db = fp_db(); $todos = array();
    $fund = array(); foreach (fp_fundos() as $f) $fund[(int)$f['fu_idCaixa']] = 1;
    foreach ($db->query("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa ORDER BY idCaixa") as $r) if (!isset($fund[(int)$r['idCaixa']]) && stripos($r['caixa_nome'], 'fundo') === false) $todos[(int)$r['idCaixa']] = $r['caixa_nome'];
    $so = function ($ids) use ($todos) { $r = array(); foreach ((array)$ids as $i) if (isset($todos[(int)$i])) $r[(int)$i] = $todos[(int)$i]; return $r; };
    if ($niv === 1) return $todos;
    if ($niv === 2 || $niv === 4) return $so(array(1));
    if ($niv === 6) return $so(array(fp_cx_missoes()));
    if ($niv === 7) return $so(array(fp_cx_departamento($uid)));
    return array();
  }
  function ct_norm($s) {
    $s = mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string)$s)), 'UTF-8');
    return strtr($s, array('Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'É' => 'E', 'Ê' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ç' => 'C'));
  }
  // chave do nome para comparar: sem acento, maiúsculo, Z=S, sem "de/da/do/dos/das/e", espaços únicos
  function ct_chave($s) {
    $s = preg_replace('/[^A-Z ]/', ' ', ct_norm($s)); $s = str_replace('Z', 'S', $s);
    $p = array_values(array_filter(explode(' ', $s), function ($w) { return $w !== '' && !in_array($w, array('DE', 'DA', 'DO', 'DOS', 'DAS', 'E', 'D'), true); }));
    return implode(' ', $p);
  }
  // 'igual' (mesma chave), 'parecido' (mesmo primeiro e último nome, ou um nome é o começo do outro) ou ''
  function ct_compara($a, $b) {
    $a = ct_chave($a); $b = ct_chave($b); if ($a === '' || $b === '') return '';
    if ($a === $b) return 'igual';
    $x = explode(' ', $a); $y = explode(' ', $b);
    if (count($x) >= 2 && count($y) >= 2 && $x[0] === $y[0] && end($x) === end($y)) return 'parecido';
    $menor = count($x) <= count($y) ? $x : $y; $maior = count($x) <= count($y) ? $y : $x;
    if (count($menor) >= 2 && array_slice($maior, 0, count($menor)) === $menor) return 'parecido';
    return '';
  }
  // códigos que não são contribuição de pessoa (saldo, fundo, transporte)
  function ct_codigos_fora() { return array(90, 91, 98, 99); }
}
