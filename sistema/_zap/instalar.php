<?php
// VOX ZAP — etapa 2: instala a tela de avisos e corrige as telas de aniversariantes. Roda só pelo terminal.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$R = dirname(__DIR__); chdir($R); $res = array(); $ts = date('Ymd-His'); $bk = "$R/_zap/backup-$ts";
$diz = function ($k, $v) use (&$res) { $res[] = array($k, $v); };
foreach (array('bd/PDOConn.php', '_tema/dados.php', '_tema/componentes.php', 'admin/telao-config.php', 'admin/Menu.php') as $f) if (!is_file($f)) { echo "ERRO: não achei $f — este não parece ser o terminal do sistema da igreja. Nada foi alterado.\n"; exit(1); }
$sintaxe = function ($codigo) { try { token_get_all($codigo, TOKEN_PARSE); return true; } catch (Throwable $e) { return false; } };
$grava = function ($f, $novo) use ($bk, $sintaxe) {
  if (!$sintaxe($novo)) return 'NÃO alterado (a versão corrigida não passou no teste de sintaxe)';
  if (!is_dir($bk)) @mkdir($bk, 0750, true);
  if (!@copy($f, $bk . '/' . str_replace('/', '__', $f))) return 'NÃO alterado (não consegui fazer a cópia de segurança)';
  return file_put_contents($f, $novo) !== false ? 'corrigido' : 'NÃO alterado (sem permissão para gravar)';
};
$troca = function ($f, $de, $para) use ($grava) {
  if (!is_file($f)) return 'arquivo não existe (ignorado)';
  $t = file_get_contents($f);
  if (strpos($t, $para) !== false) return 'já estava corrigido';
  if (strpos($t, $de) === false) return 'NÃO alterado (o trecho esperado não foi encontrado)';
  return $grava($f, str_replace($de, $para, $t));
};
// 1) aniversariantes: só membros ativos
$diz('Aniversariantes do tesoureiro de congregação', $troca('tesouro/aniversariantes.php', '"WHERE comp_congregacao = $idCong AND ', '"WHERE mem_status = 1 AND comp_congregacao = $idCong AND '));
$diz('Aniversariantes do departamento', $troca('departamento/aniversariantes.php', 'AND MONTH(m.mem_nascimento) = ? GROUP BY m.idMembro', 'AND MONTH(m.mem_nascimento) = ? AND m.mem_status = 1 GROUP BY m.idMembro'));
$diz('Painel do departamento', $troca('departamento/index.php', 'AND MONTH(m.mem_nascimento) = MONTH(CURDATE()) GROUP BY m.idMembro', 'AND MONTH(m.mem_nascimento) = MONTH(CURDATE()) AND m.mem_status = 1 GROUP BY m.idMembro'));
// 2) atalho no menu (copia a linha do "Telão" e troca o destino)
$menu = 'não alterado (abra pelo endereço admin/whatsapp)';
if (is_file('_tema/menu.php')) {
  $t = file_get_contents('_tema/menu.php');
  if (strpos($t, "whatsapp") !== false) $menu = 'já tinha o atalho';
  else { $ls = explode("\n", $t); $idx = array(); foreach ($ls as $i => $l) if (strpos($l, 'telao-config') !== false) $idx[] = $i;
    if (count($idx) === 1) { $n = $ls[$idx[0]];
      $n = str_replace('telao-config', 'whatsapp', $n); $n = preg_replace('/fa-(television|tv|birthday-cake|desktop)/', 'fa-whatsapp', $n);
      $n2 = preg_replace('/Tel(ã|a|&atilde;)o[^\'"<]*/u', 'Avisos pelo WhatsApp', $n, 1);
      if ($n2 !== null && $n2 !== $n && substr_count($n2, 'whatsapp') >= 1) { array_splice($ls, $idx[0] + 1, 0, array($n2)); $r = $grava('_tema/menu.php', implode("\n", $ls)); $menu = $r === 'corrigido' ? 'atalho "Avisos pelo WhatsApp" criado no menu do administrador' : $r; }
    } }
}
$diz('Menu', $menu);
// 3) banco e API
require __DIR__ . '/lib.php';
$diz('Chave da API (etapa 1)', zap_cfg() ? 'encontrada' : 'NÃO encontrada — rode de novo a etapa 1 no servidor');
$diz('Tabelas do WhatsApp no banco', zap_tabelas() && zap_valor("SELECT COUNT(*) FROM tb_zap_config") !== null ? 'prontas' : 'NÃO foram criadas');
$e = zap_cfg() ? zap_estado() : 'fora'; $rot = array('open' => 'conectado', 'connecting' => 'aguardando o QR Code', 'close' => 'responde (falta ler o QR Code com o celular da igreja)', 'fora' => 'NÃO respondeu');
$diz('API do WhatsApp vista pelo sistema', $rot[$e]);
$m = zap_membros(); $c = 0; foreach ($m as $x) if ($x['zap'] !== '') $c++;
$diz('Membros ativos / com celular válido', count($m) . ' / ' . $c);
// 4) permissões e limpeza
$ref = @stat('telao.php');
foreach (array('_zap', '_zap/lib.php', '_zap/.htaccess', '_zap/instalar.php', 'admin/whatsapp.php', 'zap-cron.php', '_zap_chave.php') as $f) { if (!file_exists($f)) continue; if ($ref) { @chown($f, $ref['uid']); @chgrp($f, $ref['gid']); } @chmod($f, is_dir($f) ? 0755 : ($f === '_zap_chave.php' ? 0640 : 0644)); }
$lixo = 0; foreach (glob('diag-*') as $d) { if (is_dir($d)) { foreach (glob("$d/*") as $a) @unlink($a); if (@rmdir($d)) $lixo++; } elseif (@unlink($d)) $lixo++; }
$diz('Arquivos de diagnóstico apagados', $lixo);
echo "\n================ RESULTADO DA ETAPA 2 ================\n";
$ruim = false; foreach ($res as $r) { printf("%-46s %s\n", $r[0] . ':', $r[1]); if (strpos((string)$r[1], 'NÃO') !== false) $ruim = true; }
echo "Tela: @@URL_SISTEMA@@/admin/whatsapp\n";
echo is_dir($bk) ? "Cópias de segurança: _zap/" . basename($bk) . "\n" : '';
echo $ruim ? "ATENÇÃO - me mande este quadro RESULTADO.\n" : "TUDO CERTO - falta só o comando do agendador no servidor.\n";
