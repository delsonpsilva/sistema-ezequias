<?php
// Painel da Central: troca os 4 quadros de números por BOTÕES GRANDES das ferramentas mais usadas (06/11/2026).
// Os botões usam os mesmos links do menu lateral. Se algo não for encontrado, a página fica exatamente como era.
if (defined('PAINEL_BOTOES_OK')) return; define('PAINEL_BOTOES_OK', 1);
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
$GLOBALS['__pbArea'] = basename(dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? '')));
ob_start(function ($html) {
  try {
    $area = $GLOBALS['__pbArea'] ?? '';
    if (!empty($GLOBALS['__pbSaida'])) return pb_botao_comprovante($html);
    if ($area !== 'admin') return pb_outras_areas($html, $area);
    if (strpos($html, 'Setores da igreja') === false || strpos($html, 'Membros ativos') === false || stripos($html, '</body>') === false) return $html;
    $menu = $GLOBALS['TEMA_AREAS']['admin']['menu'] ?? null;
    if (!is_array($menu)) { @include __DIR__ . '/_tema/areas.php'; $menu = $TEMA_AREAS['admin']['menu'] ?? null; }
    if (!is_array($menu)) return $html;
    $sem = function ($s) { $s = mb_strtolower(trim(preg_replace('/\s*\(.*$/', '', (string)$s))); return strtr($s, array('á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c')); };
    $itens = array(); foreach ($menu as $g => $lista) if (is_array($lista)) foreach ($lista as $it) if (is_array($it) && isset($it[0], $it[2])) $itens[$sem($it[2])] = $it;
    // [rótulo no menu, texto do botão, ícone, cor]
    $quero = array(
      array('nova entrada', 'Nova entrada', 'fa-plus-circle', '#059669'), array('nova saida', 'Nova saída', 'fa-minus-circle', '#dc2626'),
      array('entradas', 'Entradas', 'fa-arrow-circle-down', '#10b981'), array('saidas', 'Saídas', 'fa-arrow-circle-up', '#ef4444'),
      array('fluxo de caixa', 'Fluxo de caixa', 'fa-exchange', '#0891b2'), array('fundo patrimonial', 'Fundo patrimonial', 'fa-bank', '#0f766e'),
      array('relatorio do conselho', 'Relatório do Conselho', 'fa-book', '#1d4ed8'), array('auditoria financeira', 'Auditoria financeira', 'fa-shield', '#334155'),
      array('pedidos de correcao', 'Pedidos de correção', 'fa-check-square-o', '#b45309'), array('lancamentos das congregacoes', 'Lançamentos das congregações', 'fa-inbox', '#7c3aed'),
      array('membros', 'Membros', 'fa-users', '#2563eb'), array('cadastrar membro', 'Cadastrar membro', 'fa-user-plus', '#3b82f6'),
      array('aniversariantes', 'Aniversariantes', 'fa-birthday-cake', '#db2777'), array('cartas', 'Cartas', 'fa-envelope-o', '#0ea5e9'),
      array('carteirinhas', 'Carteirinhas', 'fa-id-card-o', '#6366f1'), array('auditoria do membro', 'Auditoria do membro', 'fa-search', '#475569'),
      array('demonstrativo', 'Demonstrativo (contadora)', 'fa-file-text-o', '#64748b'), array('comprovantes das saidas', 'Comprovantes', 'fa-paperclip', '#8b5cf6'));
    $bt = '';
    foreach ($quero as $q) {
      $it = null; foreach ($itens as $k => $v) if ($k === $q[0] || strpos($k, $q[0]) === 0) { $it = $v; break; }
      if (!$it) continue;
      if (!preg_match('#^(https?:|/|\.\./)#', (string)$it[0]) && !is_file(dirname((string)$_SERVER['SCRIPT_FILENAME']) . '/' . $it[0] . '.php') && !is_file(dirname((string)$_SERVER['SCRIPT_FILENAME']) . '/' . $it[0])) continue;
      $num = preg_match('/\((\d+)/', (string)$it[2], $m) ? (int)$m[1] : 0;
      $bt .= '<a class="pbx-b" href="' . htmlspecialchars($it[0], ENT_QUOTES) . '"' . (!empty($it[3]) ? ' target="' . htmlspecialchars($it[3], ENT_QUOTES) . '"' : '') . ' style="--c:' . $q[3] . '"><span class="pbx-i"><i class="fa ' . $q[2] . '"></i></span><span class="pbx-t">' . htmlspecialchars($q[1]) . '</span>' . ($num ? '<span class="pbx-n">' . $num . '</span>' : '') . '</a>';
    }
    if (substr_count($bt, 'pbx-b') < 4) return $html;   // menu muito diferente do esperado: não mexe
    $bloco = '<style>.pbx{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin:0 0 18px}.pbx-b{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:10px;padding:16px 14px;border-radius:16px;background:#fff;border:1px solid #e8ebf3;box-shadow:0 1px 3px rgba(15,23,42,.06);color:#0f172a;text-decoration:none;transition:transform .12s,box-shadow .12s;min-height:104px}'
      . '.pbx-b:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,23,42,.10);text-decoration:none;color:#0f172a}.pbx-i{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#fff;background:var(--c)}'
      . '.pbx-t{font-weight:700;font-size:14.5px;line-height:1.2}.pbx-n{position:absolute;top:10px;right:10px;min-width:24px;height:24px;padding:0 7px;border-radius:999px;background:#ef4444;color:#fff;font-size:12.5px;font-weight:800;display:flex;align-items:center;justify-content:center}'
      . '.pbx-tit{font-weight:800;font-size:15px;margin:2px 0 10px;display:flex;align-items:center;gap:8px}@media(max-width:600px){.pbx{grid-template-columns:repeat(2,1fr)}.pbx-b{min-height:92px}}</style>'
      . '<template id="pbxT"><div class="pbx-tit"><i class="fa fa-th-large"></i> Ferramentas principais</div><div class="pbx">' . $bt . '</div></template>'
      . '<script>(function(){try{var t=document.getElementById("pbxT");if(!t)return;'
      . 'function achar(txt){var r=null;document.querySelectorAll("body *").forEach(function(e){if(!r&&e.children.length===0&&e.textContent.trim()===txt)r=e;});return r;}'
      . 'var a=achar("Membros ativos"),lin=null;if(a){var e=a;while(e&&e!==document.body){var tx=e.textContent;if(tx.indexOf("Membros ativos")>=0&&tx.indexOf("Saldo do m")>=0&&tx.indexOf("Entradas de")>=0){lin=e;break;}e=e.parentElement;}}'
      . 'var box=document.createElement("div");box.appendChild(t.content.cloneNode(true));'
      . 'if(lin&&lin.textContent.indexOf("Setores da igreja")<0){lin.parentNode.insertBefore(box,lin);lin.style.display="none";}'
      . 'else{var s=achar("Setores da igreja");if(s){var p=s;while(p.parentElement&&p.parentElement.children.length<2)p=p.parentElement;p.parentNode.insertBefore(box,p);}}'
      . '}catch(x){}})();</script>';
    $pos = strripos($html, '</body>');
    return substr($html, 0, $pos) . $bloco . substr($html, $pos);
  } catch (Throwable $e) { return $html; }
});

// Painéis das demais áreas (tesouraria, tesouro, missões, departamento, secretaria...): botões com TODAS as ferramentas do menu daquela área
function pb_outras_areas($html, $area) {
  try {
    if (stripos($html, '</body>') === false || stripos($html, 'pbxT') !== false) return $html;
    $menu = $GLOBALS['TEMA_AREAS'][$area]['menu'] ?? null;
    if (!is_array($menu)) { @include __DIR__ . '/_tema/areas.php'; $menu = $TEMA_AREAS[$area]['menu'] ?? null; }
    if (!is_array($menu)) return $html;
    $cores = array('#059669', '#dc2626', '#2563eb', '#7c3aed', '#0891b2', '#b45309', '#db2777', '#0f766e', '#4f46e5', '#ea580c', '#334155', '#16a34a');
    $bt = ''; $n = 0; $vistos = array();
    foreach ($menu as $g => $lista) { if (!is_array($lista)) continue;
      foreach ($lista as $it) { if (!is_array($it) || !isset($it[0], $it[2]) || isset($vistos[$it[0]])) continue; $vistos[$it[0]] = 1;
        if (preg_match('#^(index|painel|inicio)$#i', (string)$it[0])) continue;
        if (!preg_match('#^(https?:|/|\.\./)#', (string)$it[0]) && !is_file(dirname((string)$_SERVER['SCRIPT_FILENAME']) . '/' . $it[0] . '.php') && !is_file(dirname((string)$_SERVER['SCRIPT_FILENAME']) . '/' . $it[0])) continue;   // só links que existem
        $num = preg_match('/\((\d+)/', (string)$it[2], $m) ? (int)$m[1] : 0; $rot = trim(preg_replace('/\s*\(\d+[^)]*\)\s*$/', '', (string)$it[2]));
        $ic = preg_match('/^fa-[\w-]+$/', (string)($it[1] ?? '')) ? $it[1] : 'fa-circle';
        $bt .= '<a class="pbx-b" href="' . htmlspecialchars($it[0], ENT_QUOTES) . '"' . (!empty($it[3]) ? ' target="' . htmlspecialchars($it[3], ENT_QUOTES) . '"' : '') . ' style="--c:' . $cores[$n % count($cores)] . '"><span class="pbx-i"><i class="fa ' . $ic . '"></i></span><span class="pbx-t">' . htmlspecialchars($rot) . '</span>' . ($num ? '<span class="pbx-n">' . $num . '</span>' : '') . '</a>';
        if (++$n >= 18) break 2; } }
    if ($n < 3) return $html;
    $bloco = pb_css() . '<template id="pbxT"><div class="pbx-tit"><i class="fa fa-th-large"></i> Ferramentas</div><div class="pbx">' . $bt . '</div></template>'
      . '<script>(function(){try{var t=document.getElementById("pbxT");if(!t)return;var alvo=document.querySelector(".content-wrapper section.content")||document.querySelector(".content-wrapper .content")||document.querySelector("main")||document.querySelector(".content-wrapper");if(!alvo)return;'
      . 'var box=document.createElement("div");box.style.margin="10px 0 6px";box.appendChild(t.content.cloneNode(true));var h=alvo.querySelector(":scope > .content-header, :scope > h1, :scope > h2");'
      . 'if(h&&h.nextSibling)alvo.insertBefore(box,h.nextSibling);else alvo.insertBefore(box,alvo.firstChild);}catch(x){}})();</script>';
    $pos = strripos($html, '</body>');
    return substr($html, 0, $pos) . $bloco . substr($html, $pos);
  } catch (Throwable $e) { return $html; }
}
function pb_css() {
  return '<style>.pbx{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin:0 0 18px}.pbx-b{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:10px;padding:16px 14px;border-radius:16px;background:#fff;border:1px solid #e8ebf3;box-shadow:0 1px 3px rgba(15,23,42,.06);color:#0f172a;text-decoration:none;transition:transform .12s,box-shadow .12s;min-height:104px}'
    . '.pbx-b:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,23,42,.10);text-decoration:none;color:#0f172a}.pbx-i{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#fff;background:var(--c)}'
    . '.pbx-t{font-weight:700;font-size:14.5px;line-height:1.2}.pbx-n{position:absolute;top:10px;right:10px;min-width:24px;height:24px;padding:0 7px;border-radius:999px;background:#ef4444;color:#fff;font-size:12.5px;font-weight:800;display:flex;align-items:center;justify-content:center}'
    . '.pbx-tit{font-weight:800;font-size:15px;margin:2px 0 10px;display:flex;align-items:center;gap:8px}@media(max-width:600px){.pbx{grid-template-columns:repeat(2,1fr)}.pbx-b{min-height:92px}}</style>';
}

// Tela de cadastro de saída: botão "Anexar comprovante" ao lado do "Voltar" (leva à tela dos comprovantes)
function pb_botao_comprovante($html) {
  try {
    if (stripos($html, '</body>') === false || stripos($html, 'pbxComp') !== false) return $html;
    $dir = dirname((string)$_SERVER['SCRIPT_FILENAME']); if (!is_file($dir . '/comprovantes-saidas.php')) return $html;
    $js = '<script id="pbxComp">(function(){try{var a=document.createElement("a");a.href="comprovantes-saidas?so=sem";a.className="btn btn-default";'
      . 'a.innerHTML="<i class=\"fa fa-camera\"></i> Anexar comprovante";a.style.cssText="margin-right:6px;font-weight:700;border-color:#7c3aed;color:#7c3aed";'
      . 'var v=null;document.querySelectorAll("a,button").forEach(function(e){if(!v&&e.textContent.trim()==="Voltar")v=e;});'
      . 'if(v&&v.parentNode){v.parentNode.insertBefore(a,v);}else{a.style.cssText+=";position:fixed;right:16px;bottom:16px;z-index:9999;background:#7c3aed;color:#fff;border-radius:999px;padding:12px 18px;box-shadow:0 6px 18px rgba(0,0,0,.2)";document.body.appendChild(a);}'
      . '}catch(x){}})();</script>';
    $pos = strripos($html, '</body>');
    return substr($html, 0, $pos) . $js . substr($html, $pos);
  } catch (Throwable $e) { return $html; }
}
