<?php
// =====================================================================
//  LIBERAR O QUE CADA CONGREGACAO USA — tela do pastor presidente
// =====================================================================
require_once __DIR__ . '/_nucleo.php';
require_once __DIR__ . '/_permissao.php';
require_once __DIR__ . '/_visual.php';
tr_instalar();

if (!tr_admin()) { http_response_code(403); exit('Liberações: só o pastor presidente.'); }

$sede  = tr_cong_sede();
$congs = tr_congregacoes();
unset($congs[$sede]);                       // a sede nao e limitada
$aviso = ''; $tipoAviso = 'ok';
$alvo  = (int)($_POST['congregacao'] ?? $_GET['cong'] ?? 0);
if (!$alvo || !isset($congs[$alvo])) $alvo = $congs ? (int)array_key_first($congs) : 0;

if (tr_post_ok() && ($_POST['acao'] ?? '') === 'salvar') {
  $erro = tr_salvar_permissoes($alvo, (array)($_POST['mod'] ?? array()));
  if ($erro) { $aviso = $erro; $tipoAviso = 'erro'; }
  else { $aviso = 'Liberações gravadas para ' . tr_cong_nome($alvo) . '.'; }
}

$mods = tr_modulos();
$atual = $alvo ? tr_permissoes($alvo) : array();
tr_topo('O que cada congregação usa', 'fa-key',
  'Desligue aqui o que a congregação não deve abrir. O que você não mexer nasce liberado.');
?>
  <?php if ($aviso): ?><div class="aviso <?= h($tipoAviso) ?>"><?= h($aviso) ?></div><?php endif; ?>

  <?php if (!$congs): ?>
    <div class="cartao"><div class="vazio">
      <i class="fa fa-home" style="font-size:30px;opacity:.35"></i>
      <p>Ainda não há congregação cadastrada além da sede.<br>Cadastre as congregações para liberar o acesso de cada uma.</p>
    </div></div>
  <?php else: ?>

  <div class="cartao">
    <form method="get">
      <div class="linha">
        <div class="campo"><label>Congregação</label>
          <select name="cong" onchange="this.form.submit()">
            <?php foreach ($congs as $ci => $cn): ?>
              <option value="<?= (int)$ci ?>"<?= $alvo === (int)$ci ? ' selected' : '' ?>><?= h($cn) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="dica">A sede não entra nesta lista: ela enxerga tudo, sempre.</div>
        </div>
      </div>
    </form>
  </div>

  <form method="post">
    <?= tr_token_campo() ?>
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="congregacao" value="<?= (int)$alvo ?>">
    <div class="cartao">
      <h2><i class="fa fa-toggle-on"></i> <?= h(tr_cong_nome($alvo)) ?></h2>
      <div class="chaves">
        <?php foreach ($mods as $k => $m):
          $lig = array_key_exists($k, $atual) ? $atual[$k] : true; ?>
          <label class="chave">
            <input type="checkbox" name="mod[]" value="<?= h($k) ?>"<?= $lig ? ' checked' : '' ?>>
            <div><b><?= h($m[0]) ?></b><span><?= h($m[1]) ?></span></div>
          </label>
        <?php endforeach; ?>
      </div>
      <p style="margin:16px 0 0">
        <button type="submit"><i class="fa fa-save"></i> Gravar liberações</button>
        <span class="dica" style="margin-left:10px">Vale só para quem entra pela congregação. A tesouraria geral e a secretaria geral não são afetadas.</span>
      </p>
    </div>
  </form>

  <div class="cartao">
    <h2><i class="fa fa-info-circle"></i> Como está cada congregação</h2>
    <table class="t">
      <thead><tr><th>Congregação</th><th>Fechado para ela</th></tr></thead>
      <tbody>
      <?php foreach ($congs as $ci => $cn):
        $p = tr_permissoes($ci);
        $off = array();
        foreach ($mods as $k => $m) if (array_key_exists($k, $p) && !$p[$k]) $off[] = $m[0]; ?>
        <tr>
          <td><b><?= h($cn) ?></b></td>
          <td><?= $off ? h(implode(', ', $off)) : '<span class="cam">nada — usa tudo</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php endif; ?>
<?php tr_rodape();
