<?php
// =====================================================================
//  TRANSFERENCIAS ENTRE TESOURARIAS — tela
//  Servida pelos atalhos de admin/, tesouraria/ e tesouro/.
// =====================================================================
require_once __DIR__ . '/_nucleo.php';
require_once __DIR__ . '/_permissao.php';
tr_instalar();

if (!tr_pode()) { http_response_code(403); exit('Transferências: só o pastor presidente, a tesouraria geral e o tesoureiro da congregação.'); }
tr_exigir('transferencias');

$hoje  = date('Y-m-d');
$sede  = tr_cong_sede();
$aviso = ''; $tipoAviso = 'ok';

if (tr_post_ok()) {
  $acao = $_POST['acao'] ?? '';
  $id   = (int)($_POST['id'] ?? 0);
  if ($acao === 'nova') {
    $erro = tr_criar($_POST);
    if ($erro) { $aviso = $erro; $tipoAviso = 'erro'; }
    else { $aviso = 'Transferência enviada. Ela só entra no caixa quando o outro lado confirmar que recebeu.'; }
  } elseif ($acao === 'confirmar') {
    $erro = tr_confirmar($id);
    if ($erro) { $aviso = $erro; $tipoAviso = 'erro'; }
    else { $aviso = 'Confirmada. A saída e a entrada já foram lançadas nos dois caixas.'; }
  } elseif ($acao === 'recusar') {
    $erro = tr_recusar($id, $_POST['motivo'] ?? '');
    if ($erro) { $aviso = $erro; $tipoAviso = 'erro'; }
    else { $aviso = 'Transferência recusada. Nada foi lançado no caixa.'; }
  } elseif ($acao === 'estornar') {
    $erro = tr_estornar($id, $_POST['motivo'] ?? '');
    if ($erro) { $aviso = $erro; $tipoAviso = 'erro'; }
    else { $aviso = 'Estornada. Os dois lançamentos saíram do caixa.'; }
  }
}

$filtro = array(
  'status' => isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : '',
  'cong'   => (int)($_GET['cong'] ?? 0),
  'de'     => tr_data_ok($_GET['de'] ?? '')  ? $_GET['de']  : '',
  'ate'    => tr_data_ok($_GET['ate'] ?? '') ? $_GET['ate'] : '',
);
$lista = tr_listar($filtro);
$congs = tr_congregacoes();
$caixas = tr_caixas();
$pend = tr_pendentes();
require_once __DIR__ . '/_visual.php';
tr_topo('Transferências entre tesourarias', 'fa-exchange',
  tr_sede() ? 'Você vê e confirma as transferências de todas as congregações.' : 'Você vê as transferências da sua congregação.',
  $pend ? $pend . ' esperando a sua confirmação' : '');
?>
  <?php if ($aviso): ?><div class="aviso <?= h($tipoAviso) ?>"><?= h($aviso) ?></div><?php endif; ?>

  <?php if (count($congs) < 2): ?>
  <div class="cartao">
    <div class="vazio">
      <i class="fa fa-home" style="font-size:30px;opacity:.35"></i>
      <p><b>Ainda não dá para transferir.</b><br>
      <?= count($congs) ? 'Só existe uma congregação cadastrada: a sede.' : 'Nenhuma congregação foi cadastrada ainda.' ?><br>
      A transferência é sempre entre a sede e uma congregação, então cadastre as congregações primeiro.</p>
      <?php if (tr_admin()): ?><p><a href="listar-congregacoes" style="color:var(--ind);font-weight:600">Cadastrar congregações &rarr;</a></p><?php endif; ?>
    </div>
  </div>
  <?php else: ?>

  <!-- ------------------------------------------------ nova -->
  <div class="cartao naoimprime">
    <h2><i class="fa fa-paper-plane-o"></i> Nova transferência</h2>
    <form method="post">
      <?= tr_token_campo() ?>
      <input type="hidden" name="acao" value="nova">
      <div class="linha">
        <?php if (tr_local()): ?>
          <input type="hidden" name="origem_cong" value="<?= (int)tr_cong() ?>">
          <div class="campo"><label>De</label>
            <input type="text" value="<?= h(tr_cong_nome(tr_cong())) ?>" disabled>
            <div class="dica">Sai sempre da sua congregação.</div>
          </div>
          <div class="campo"><label>Para</label>
            <select name="destino_cong" required>
              <option value="<?= (int)$sede ?>"><?= h(tr_cong_nome($sede)) ?> (sede)</option>
              <option value="<?= (int)tr_cong() ?>">Outro caixa da <?= h(tr_cong_nome(tr_cong())) ?></option>
            </select>
            <div class="dica">Prestar contas à sede, ou passar de um caixa para outro aqui dentro.</div>
          </div>
        <?php else: ?>
          <div class="campo"><label>De qual congregação sai</label>
            <select name="origem_cong" required>
              <?php foreach ($congs as $ci => $cn): ?><option value="<?= (int)$ci ?>"<?= $ci === $sede ? ' selected' : '' ?>><?= h($cn) ?><?= $ci === $sede ? ' (sede)' : '' ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="campo"><label>Para qual congregação vai</label>
            <select name="destino_cong" required>
              <?php foreach ($congs as $ci => $cn): ?><option value="<?= (int)$ci ?>"><?= h($cn) ?><?= $ci === $sede ? ' (sede)' : '' ?></option><?php endforeach; ?>
            </select>
            <div class="dica">Entre duas congregações diferentes, a transferência passa pela sede.</div>
          </div>
        <?php endif; ?>
      </div>
      <div class="linha">
        <div class="campo"><label>Sai do caixa</label>
          <select name="origem_caixa" required><?php foreach ($caixas as $ki => $kn): ?><option value="<?= (int)$ki ?>"><?= h($kn) ?></option><?php endforeach; ?></select>
        </div>
        <div class="campo"><label>Entra no caixa</label>
          <select name="destino_caixa" required><?php foreach ($caixas as $ki => $kn): ?><option value="<?= (int)$ki ?>"><?= h($kn) ?></option><?php endforeach; ?></select>
        </div>
        <div class="campo"><label>Valor (R$)</label><input type="text" name="valor" inputmode="decimal" placeholder="0,00" required></div>
        <div class="campo"><label>Data</label><input type="date" name="data" value="<?= h($hoje) ?>" max="<?= h($hoje) ?>" required></div>
        <div class="campo"><label>Como foi</label>
          <select name="forma"><?php foreach (tr_formas() as $f): ?><option value="<?= h($f) ?>"><?= h($f) ?></option><?php endforeach; ?></select>
        </div>
      </div>
      <div class="campo"><label>Motivo (opcional)</label>
        <input type="text" name="motivo" maxlength="600" placeholder="Ex.: prestação de contas de novembro">
      </div>
      <p style="margin:4px 0 0"><button type="submit"><i class="fa fa-paper-plane"></i> Enviar transferência</button>
        <span class="dica" style="margin-left:10px">Nada entra no caixa agora. O outro lado precisa confirmar que recebeu.</span></p>
    </form>
  </div>

  <!-- ------------------------------------------------ filtros -->
  <div class="cartao naoimprime">
    <form method="get">
      <div class="linha">
        <div class="campo"><label>Situação</label>
          <select name="status" onchange="this.form.submit()">
            <option value="">Todas</option>
            <?php foreach (array(TR_ENVIADA, TR_CONFIRMADA, TR_RECUSADA, TR_ESTORNADA) as $s): ?>
              <option value="<?= $s ?>"<?= $filtro['status'] === $s ? ' selected' : '' ?>><?= h(tr_status_nome($s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if (tr_sede()): ?>
        <div class="campo"><label>Congregação</label>
          <select name="cong" onchange="this.form.submit()">
            <option value="0">Todas</option>
            <?php foreach ($congs as $ci => $cn): ?><option value="<?= (int)$ci ?>"<?= $filtro['cong'] === (int)$ci ? ' selected' : '' ?>><?= h($cn) ?></option><?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="campo"><label>De</label><input type="date" name="de" value="<?= h($filtro['de']) ?>"></div>
        <div class="campo"><label>Até</label><input type="date" name="ate" value="<?= h($filtro['ate']) ?>"></div>
        <div class="campo" style="flex:0 0 auto"><label>&nbsp;</label><button class="fraco" type="submit">Filtrar</button></div>
      </div>
    </form>
  </div>

  <?php endif; ?>

  <!-- ------------------------------------------------ lista -->
  <div class="cartao">
    <h2 style="display:flex;align-items:center;gap:10px"><i class="fa fa-list"></i> Transferências<button type="button" class="fraco naoimprime" style="margin-left:auto;font-weight:600" onclick="window.print()"><i class="fa fa-print"></i> Imprimir</button></h2>
    <?php if (!$lista): ?>
      <div class="vazio"><i class="fa fa-inbox" style="font-size:30px;opacity:.35"></i><p>Nenhuma transferência por aqui ainda.</p></div>
    <?php else: ?>
    <table class="t">
      <thead><tr><th>Data</th><th>Caminho</th><th>Valor</th><th>Situação</th><th>O que fazer</th></tr></thead>
      <tbody>
      <?php foreach ($lista as $t): if (!tr_ve($t)) continue; ?>
        <tr>
          <td>
            <?= h(tr_data_br($t['tr_data'])) ?>
            <div class="cam">nº <?= (int)$t['idTransferencia'] ?><?= $t['tr_forma'] ? ' · ' . h($t['tr_forma']) : '' ?></div>
          </td>
          <td>
            <div class="cam"><b><?= h(tr_cong_nome($t['tr_origem_cong'])) ?></b> · <?= h(tr_caixa_nome($t['tr_origem_caixa'])) ?></div>
            <div class="cam" style="margin:1px 0"><i class="fa fa-long-arrow-down"></i></div>
            <div class="cam"><b><?= h(tr_cong_nome($t['tr_destino_cong'])) ?></b> · <?= h(tr_caixa_nome($t['tr_destino_caixa'])) ?></div>
            <?php if (trim((string)$t['tr_motivo']) !== ''): ?><div class="cam" style="margin-top:4px">&ldquo;<?= h($t['tr_motivo']) ?>&rdquo;</div><?php endif; ?>
          </td>
          <td class="val"><?= h(tr_moeda($t['tr_valor'])) ?></td>
          <td>
            <span class="tag" style="background:<?= h(tr_status_cor($t['tr_status'])) ?>"><?= h(tr_status_nome($t['tr_status'])) ?></span>
            <?php if ($t['tr_confirmado_por']): ?><div class="cam" style="margin-top:4px">por <?= h(tr_usuario_nome($t['tr_confirmado_por'])) ?></div><?php endif; ?>
            <?php if ((int)$t['tr_status'] === TR_CONFIRMADA && $t['tr_idSaida']): ?>
              <div class="cam">saída nº <?= (int)$t['tr_idSaida'] ?> · entrada nº <?= (int)$t['tr_idEntrada'] ?></div>
            <?php endif; ?>
            <?php if (trim((string)$t['tr_obs']) !== ''): ?><div class="cam" style="margin-top:4px"><?= h($t['tr_obs']) ?></div><?php endif; ?>
          </td>
          <td>
            <div class="acoes">
              <?php if (tr_pode_confirmar($t)): ?>
                <form method="post" onsubmit="return confirm('Confirmar que este valor foi recebido? O sistema vai lançar a saída e a entrada nos dois caixas.')">
                  <?= tr_token_campo() ?><input type="hidden" name="acao" value="confirmar"><input type="hidden" name="id" value="<?= (int)$t['idTransferencia'] ?>">
                  <button class="bom" type="submit"><i class="fa fa-check"></i> Recebi</button>
                </form>
              <?php endif; ?>
              <?php if (tr_pode_recusar($t)): ?>
                <form method="post" onsubmit="return confirm('Recusar esta transferência? Nada será lançado no caixa.')">
                  <?= tr_token_campo() ?><input type="hidden" name="acao" value="recusar"><input type="hidden" name="id" value="<?= (int)$t['idTransferencia'] ?>">
                  <button class="fraco" type="submit">Recusar</button>
                </form>
              <?php endif; ?>
              <?php if (tr_pode_estornar($t)): ?>
                <form method="post" onsubmit="return confirm('Estornar? Os dois lançamentos serão apagados do caixa.')">
                  <?= tr_token_campo() ?><input type="hidden" name="acao" value="estornar"><input type="hidden" name="id" value="<?= (int)$t['idTransferencia'] ?>">
                  <button class="ruim" type="submit">Estornar</button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

<?php tr_rodape();
