<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Avisos pelo WhatsApp — só o administrador geral
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
require_once __DIR__ . '/../_tema/componentes.php';
require_once __DIR__ . '/../_zap/lib.php';
zap_tabelas();
if (empty($_SESSION['zap_tk'])) $_SESSION['zap_tk'] = bin2hex(random_bytes(16));
$TK = $_SESSION['zap_tk']; $quem = (string)(isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '');
$abas = array('servico' => 'Serviço', 'conexao' => 'Conexão', 'grupos' => 'Grupos', 'auto' => 'Avisos automáticos', 'enviar' => 'Enviar aviso', 'fila' => 'Histórico');
$origem = zap_origem();
$aba = isset($_GET['aba']) && isset($abas[$_GET['aba']]) ? $_GET['aba'] : ($origem === 'nenhuma' ? 'servico' : 'conexao');
$dias = array(0 => 'Domingo', 1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado');
$hora = function ($v, $p) { return preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', (string)$v) ? sprintf('%05s', $v) : $p; };
$aviso = function ($m, $tipo = 'success') { $_SESSION['zap_msg'] = array($m, $tipo); };
$cfgOk = ($origem !== 'nenhuma');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($TK, (string)(isset($_POST['tk']) ? $_POST['tk'] : ''))) { $aviso('Sessão expirada. Tente de novo.', 'danger'); header('Location: whatsapp?aba=' . $aba); exit; }
  $ac = (string)(isset($_POST['acao']) ? $_POST['acao'] : '');
  if ($ac === 'liberar_servico') {
    $arqLic = __DIR__ . '/../_ezequias/licenca.php';
    if (is_file($arqLic)) require_once $arqLic;
    if (!function_exists('ez_lic_buscar')) {
      $aviso('Este sistema ainda não tem a parte que confere licenças (_ezequias/licenca.php). Atualize o sistema e tente de novo.', 'danger');
    } else {
      list($okL, $recadoL) = ez_lic_buscar((string)(isset($_POST['serial']) ? $_POST['serial'] : ''));
      $aviso($recadoL, $okL ? 'success' : 'danger');
    }
    $aba = 'servico';
  }
  elseif ($ac === 'api_propria') {
    $u = trim((string)(isset($_POST['api_url']) ? $_POST['api_url'] : ''));
    $k = trim((string)(isset($_POST['api_chave']) ? $_POST['api_chave'] : ''));
    $i = trim((string)(isset($_POST['api_instancia']) ? $_POST['api_instancia'] : ''));
    if ($i === '') $i = 'igreja';
    $arqNuc = __DIR__ . '/../_ezequias/nucleo.php';
    if (is_file($arqNuc)) require_once $arqNuc;
    if (!function_exists('ez_esquecer_cache')) { function ez_esquecer_cache($a) { if (function_exists('opcache_invalidate')) @opcache_invalidate($a, true); @clearstatcache(true, $a); } }
    $arq = __DIR__ . '/../_zap_chave.php';
    if ($u === '' && $k === '') {
      @file_put_contents($arq, "<?php\n// Chave da API de WhatsApp desta igreja.\n// Preencha pela tela Avisos pelo WhatsApp > Servico, nao aqui.\nreturn array('url' => '', 'chave' => '', 'instancia' => '" . addslashes($i) . "');\n");
      ez_esquecer_cache($arq);
      $aviso('Dados da API própria apagados.');
    } elseif (!preg_match('#^https?://#i', $u) || $k === '') {
      $aviso('Informe o endereço completo da API (começando com https://) e a chave.', 'danger');
    } else {
      $conteudo = "<?php\n// Chave da API de WhatsApp desta igreja. Nunca copie este arquivo para outro lugar.\nreturn array('url' => '" . addslashes($u) . "', 'chave' => '" . addslashes($k) . "', 'instancia' => '" . addslashes($i) . "');\n";
      if (@file_put_contents($arq, $conteudo) === false) $aviso('Não consegui gravar _zap_chave.php. Confira a permissão da pasta.', 'danger');
      else { @chmod($arq, 0640); ez_esquecer_cache($arq); $aviso('API própria guardada. Agora vá na aba Conexão e leia o QR Code.'); }
    }
    $aba = 'servico';
  }
  elseif ($ac === 'desconectar') { zap_api('DELETE', '/instance/logout/' . zap_inst(), null, 30); $aviso('WhatsApp desconectado deste sistema.'); }
  elseif ($ac === 'teste') {
    $n = zap_numero(isset($_POST['numero']) ? $_POST['numero'] : '');
    if ($n === '') $aviso('Número inválido. Use DDD + número, por exemplo 89 99999-0000.', 'danger');
    else { list($ok, $e) = zap_enviar($n, "✅ Teste do sistema da @@SIGLA@@.\nSe você recebeu esta mensagem, os avisos pelo WhatsApp estão funcionando."); $aviso($ok ? 'Mensagem de teste enviada.' : 'Não foi possível enviar: ' . $e, $ok ? 'success' : 'danger'); }
  }
  elseif ($ac === 'grupos') {
    zc_set('grupo_igreja', (string)(isset($_POST['grupo_igreja']) ? $_POST['grupo_igreja'] : ''));
    foreach (zap_congregacoes() as $idc => $nm) zc_set('grupo_cong_' . $idc, (string)(isset($_POST['grupo_cong'][$idc]) ? $_POST['grupo_cong'][$idc] : ''));
    $aviso('Grupos gravados.');
  }
  elseif ($ac === 'auto') {
    zc_set('aniv_dia_on', empty($_POST['aniv_dia_on']) ? '0' : '1'); zc_set('aniv_dia_hora', $hora(isset($_POST['aniv_dia_hora']) ? $_POST['aniv_dia_hora'] : '', '07:00'));
    if (trim((string)$_POST['aniv_dia_texto']) !== '') zc_set('aniv_dia_texto', str_replace("\r", '', $_POST['aniv_dia_texto']));
    zc_set('aniv_sem_on', empty($_POST['aniv_sem_on']) ? '0' : '1'); zc_set('aniv_sem_dia', (string)max(0, min(6, (int)$_POST['aniv_sem_dia']))); zc_set('aniv_sem_hora', $hora(isset($_POST['aniv_sem_hora']) ? $_POST['aniv_sem_hora'] : '', '07:30'));
    if (trim((string)$_POST['aniv_sem_texto']) !== '') zc_set('aniv_sem_texto', str_replace("\r", '', $_POST['aniv_sem_texto']));
    $novo = array();
    foreach ((array)(isset($_POST['c']) ? $_POST['c'] : array()) as $c) {
      if (!is_array($c) || !empty($c['apagar']) || trim((string)(isset($c['texto']) ? $c['texto'] : '')) === '') continue;
      $novo[] = array('id' => !empty($c['id']) ? preg_replace('/\W/', '', $c['id']) : bin2hex(random_bytes(4)), 'on' => empty($c['on']) ? 0 : 1, 'dia' => max(0, min(6, (int)$c['dia'])),
        'hora' => $hora(isset($c['hora']) ? $c['hora'] : '', '12:00'), 'texto' => str_replace("\r", '', $c['texto']), 'igreja' => empty($c['igreja']) ? 0 : 1, 'congs' => empty($c['congs']) ? 0 : 1);
    }
    zc_set('ebd_on', empty($_POST['ebd_on']) ? '0' : '1'); zc_set('ebd_dia', (string)max(0, min(6, (int)(isset($_POST['ebd_dia']) ? $_POST['ebd_dia'] : 0)))); zc_set('ebd_hora', $hora(isset($_POST['ebd_hora']) ? $_POST['ebd_hora'] : '', '12:00'));
    zc_set('cultos', json_encode($novo, JSON_UNESCAPED_UNICODE));
    zc_set('limite_hora', (string)max(10, min(200, (int)$_POST['limite_hora'])));
    $aviso('Avisos automáticos gravados.');
  }
  elseif ($ac === 'enviar') {
    $txt = trim(str_replace("\r", '', (string)(isset($_POST['texto']) ? $_POST['texto'] : ''))); $n = 0; $lote = date('YmdHis');
    if ($txt === '') $aviso('Escreva a mensagem.', 'danger');
    else {
      $gi = (string)zc('grupo_igreja');
      if (!empty($_POST['g_igreja']) && $gi !== '' && zap_enfileirar('grupo', $gi, 'Grupo da igreja', str_replace('{nome}', 'irmãos', $txt), null, $quem)) $n++;
      foreach ((array)(isset($_POST['g_cong']) ? $_POST['g_cong'] : array()) as $idc) { $g = (string)zc('grupo_cong_' . (int)$idc); $cg = zap_congregacoes();
        if ($g !== '' && isset($cg[(int)$idc]) && zap_enfileirar('grupo', $g, 'Grupo ' . $cg[(int)$idc], str_replace('{nome}', 'irmãos', $txt), null, $quem)) $n++; }
      $pub = (string)(isset($_POST['publico']) ? $_POST['publico'] : '');
      if ($pub !== '') { $ja = array();
        foreach (zap_membros() as $m) { if ($m['zap'] === '' || isset($ja[$m['zap']]) || ($pub !== 'todos' && (int)$pub !== $m['idc'])) continue; $ja[$m['zap']] = 1;
          $pn = explode(' ', $m['nome']); if (zap_enfileirar('pessoa', $m['zap'], $m['nome'], str_replace('{nome}', $pn[0], $txt), "av|$lote|" . $m['id'], $quem)) $n++; } }
      $aviso($n ? "$n mensagem(ns) colocada(s) na fila. O envio começa em até 1 minuto." : 'Nada foi colocado na fila: escolha um grupo ligado ou um público com celular cadastrado.', $n ? 'success' : 'danger');
      $aba = 'fila';
    }
  }
  elseif ($ac === 'ebd_agora') {
    list($tx, $e) = zap_ebd_texto(''); $gi = (string)zc('grupo_igreja');
    if ($tx === null) $aviso('Relatório da EBD não enviado: ' . $e . '.', 'danger');
    elseif ($gi === '') $aviso('Ligue primeiro o grupo da igreja, na aba Grupos.', 'danger');
    else { zap_enfileirar('grupo', $gi, 'Grupo da igreja', $tx, null, $quem); $aviso('Relatório da EBD colocado na fila. Sai em até 1 minuto.'); $aba = 'fila'; }
  }
  elseif ($ac === 'cancelar') { $st = zap_q("UPDATE tb_zap_fila SET status = 'cancelado' WHERE status = 'pendente'"); $aviso(($st ? $st->rowCount() : 0) . ' mensagem(ns) pendente(s) cancelada(s).'); }
  header('Location: whatsapp?aba=' . $aba); exit;
}

$estado = $cfgOk ? zap_estado() : 'fora';
$rotEstado = array('open' => array('Conectado', '#16a34a'), 'connecting' => array('Aguardando a leitura do QR Code', '#d97706'), 'close' => array('Desconectado', '#dc2626'), 'fora' => array('API sem resposta', '#dc2626'));
$membros = zap_membros(); $comZap = 0; foreach ($membros as $m) if ($m['zap'] !== '') $comZap++;
$congs = zap_congregacoes();
tema_inicio('Avisos pelo WhatsApp');
include __DIR__ . '/Menu.php';
$sel = function ($nome, $atual, $grupos) { $o = '<select name="' . tema_h($nome) . '" class="form-control"><option value="">— não ligado —</option>'; $achou = false;
  foreach ($grupos as $id => $s) { if ($id === $atual) $achou = true; $o .= '<option value="' . tema_h($id) . '"' . ($id === $atual ? ' selected' : '') . '>' . tema_h($s) . '</option>'; }
  if ($atual !== '' && !$achou) $o .= '<option value="' . tema_h($atual) . '" selected>(grupo já ligado — mantido)</option>';
  return $o . '</select>'; };
?>
<style>
.zp-abas{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.zp-abas a{padding:9px 16px;border-radius:10px;border:2px solid #e2e8f0;font-weight:700;color:#334155;background:#fff;text-decoration:none}.zp-abas a.on{border-color:#16a34a;color:#15803d;background:#f0fdf4}
.zp-st{display:inline-block;padding:6px 14px;border-radius:99px;color:#fff;font-weight:700}.zp-l{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;align-items:end;margin-bottom:12px}
.zp-c{border:1px solid #e2e8f0;border-radius:12px;padding:12px;margin-bottom:12px;background:#fafafa}.zp-t{width:100%;border-collapse:collapse;font-size:13px}.zp-t th,.zp-t td{padding:6px 8px;border-bottom:1px solid #f1f5f9;text-align:left;vertical-align:top}
.zp-d{color:#64748b;font-size:12.5px}.zp-qr{max-width:300px;width:100%;border:8px solid #fff;box-shadow:0 4px 18px rgba(0,0,0,.15);border-radius:12px}
</style>
    <div class="content-wrapper">
      <section class="content-header"><h1>Avisos pelo WhatsApp <small>grupos e mensagens individuais</small></h1></section>
      <section class="content tp">
        <?php if (!empty($_SESSION['zap_msg'])) { echo '<div class="alert alert-' . tema_h($_SESSION['zap_msg'][1]) . '">' . tema_h($_SESSION['zap_msg'][0]) . '</div>'; unset($_SESSION['zap_msg']); } ?>
        <?php if (!$cfgOk) echo '<div class="alert alert-warning">Os avisos pelo WhatsApp ainda não foram ligados para esta igreja. Veja a aba <b>Serviço</b>.</div>'; ?>
        <div class="zp-abas"><?php foreach ($abas as $k => $v) echo '<a class="' . ($k === $aba ? 'on' : '') . '" href="?aba=' . $k . '">' . tema_h($v) . '</a>'; ?></div>

<?php if ($aba === 'servico') {
  $cfgZ = zap_cfg();
  tema_card_ini('De onde vem o WhatsApp desta igreja', 'fa-plug'); ?>
  <?php if ($origem === 'servico') { ?>
    <p><span class="zp-st" style="background:#16a34a">Serviço contratado</span></p>
    <p>Os avisos desta igreja passam pelo servidor de quem entregou o sistema. Nada para instalar nem manter aqui.</p>
    <ul>
      <li>Licença de <b><?= tema_h($cfgZ['igreja_licenca']) ?></b></li>
      <?php if (!empty($cfgZ['vence_em'])) { ?><li>Vale até <b><?= tema_h(date('d/m/Y', strtotime($cfgZ['vence_em']))) ?></b></li><?php } ?>
      <li>Serial <b><?= tema_h($cfgZ['serial']) ?></b></li>
    </ul>
    <p class="zp-d">Perto de vencer, o sistema renova sozinho. Se a licença for cancelada, os avisos param e nada se perde:
      grupos, horários e histórico continuam guardados.</p>
  <?php } elseif ($origem === 'propria') { ?>
    <p><span class="zp-st" style="background:#2563eb">API própria da igreja</span></p>
    <p>Esta igreja usa a própria API de WhatsApp. Quem cuida dela é a igreja.</p>
    <ul><li>Endereço: <b><?= tema_h($cfgZ['url']) ?></b></li><li>Instância: <b><?= tema_h($cfgZ['instancia']) ?></b></li></ul>
  <?php } else { ?>
    <p><span class="zp-st" style="background:#64748b">Ainda não ligado</span></p>
    <p>Os avisos pelo WhatsApp mandam aniversário, convite de culto, aviso de escala e o relatório da Escola Dominical
      direto para os grupos e para o celular dos membros. Para funcionar, o sistema precisa de uma API de WhatsApp.
      Há dois caminhos — escolha um:</p>
  <?php } ?>

  <h4 style="margin-top:22px"><b>1. Contratar o serviço</b></h4>
  <p class="zp-d">Quem entregou o sistema cuida do servidor. Você recebe um serial e digita aqui. Vale um ano e renova sozinho.</p>
  <form method="post" class="zp-l"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="liberar_servico">
    <div class="form-group" style="margin:0"><label>Serial do serviço de WhatsApp</label>
      <input name="serial" class="form-control" placeholder="ZAP-AB12-CD34-EF56" autocomplete="off" spellcheck="false" style="text-transform:uppercase;font-weight:700;letter-spacing:.06em" required></div>
    <div><button class="btn btn-success"><i class="fa fa-key"></i> <?= $origem === 'servico' ? 'Trocar o serial' : 'Liberar' ?></button></div>
  </form>

  <h4 style="margin-top:26px"><b>2. Usar a API da própria igreja</b></h4>
  <p class="zp-d">Se a igreja já tem (ou quer contratar) uma API de WhatsApp própria — do tipo Evolution —, informe aqui.
    Nesse caminho não há mensalidade com quem entregou o sistema, e a manutenção fica com a igreja.</p>
  <form method="post"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="api_propria">
    <div class="form-group"><label>Endereço da API</label>
      <input name="api_url" class="form-control" placeholder="https://api.suaempresa.com" value="<?= $origem === 'propria' ? tema_h($cfgZ['url']) : '' ?>"></div>
    <div class="form-group"><label>Chave da API</label>
      <input name="api_chave" type="password" class="form-control" autocomplete="new-password" placeholder="<?= $origem === 'propria' ? '•••••••••• (guardada)' : 'cole aqui' ?>"></div>
    <div class="form-group"><label>Nome da instância</label>
      <input name="api_instancia" class="form-control" placeholder="igreja" value="<?= $origem === 'propria' ? tema_h($cfgZ['instancia']) : '@@SLUG@@' ?>"></div>
    <button class="btn btn-primary"><i class="fa fa-save"></i> Guardar</button>
    <span class="zp-d" style="margin-left:10px">Deixe os dois primeiros em branco e salve para apagar.</span>
  </form>
<?php tema_card_fim(); } ?>

<?php if ($aba === 'conexao') { tema_card_ini('Conexão com o WhatsApp da igreja', 'fa-whatsapp'); ?>
          <p><span class="zp-st" style="background:<?= $rotEstado[$estado][1] ?>"><?= tema_h($rotEstado[$estado][0]) ?></span></p>
          <?php if ($estado === 'open') { ?>
            <p>O número da igreja está ligado a este sistema. <b><?= $comZap ?></b> de <b><?= count($membros) ?></b> membros ativos têm celular cadastrado e podem receber aviso individual.</p>
            <form method="post" class="zp-l"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="teste">
              <div class="form-group" style="margin:0"><label>Enviar uma mensagem de teste para</label><input name="numero" class="form-control" placeholder="89 99999-0000" required></div>
              <div><button class="btn btn-success"><i class="fa fa-paper-plane"></i> Enviar teste</button></div></form>
            <form method="post" onsubmit="return confirm('Desligar o WhatsApp deste sistema? Os avisos param até você ler o QR Code de novo.')"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="desconectar"><button class="btn btn-default"><i class="fa fa-unlink"></i> Desconectar</button></form>
          <?php } elseif ($estado === 'fora') { ?>
            <?php if ($origem === 'servico') { ?>
              <p>O sistema não conseguiu falar com o servidor de avisos agora. Isso costuma passar sozinho em alguns minutos.
                Se continuar, avise quem entregou o sistema.</p>
            <?php } elseif ($origem === 'propria') { ?>
              <p>O sistema não conseguiu falar com a API de WhatsApp informada na aba <b>Serviço</b>.
                Confira se o endereço e a chave estão certos e se o serviço está no ar.</p>
            <?php } else { ?>
              <p>Os avisos pelo WhatsApp ainda não foram ligados. Comece pela aba <b>Serviço</b>.</p>
            <?php } ?>
          <?php } else { list($qr, $eqr) = !empty($_GET['qr']) ? zap_qr() : array(null, ''); ?>
            <ol><li>No celular da igreja, abra o WhatsApp.</li><li>Toque em <b>Configurações</b> (ou nos três pontinhos) e em <b>Dispositivos conectados</b>.</li><li>Toque em <b>Conectar um dispositivo</b> e aponte para o QR Code abaixo.</li></ol>
            <?php if ($qr) { ?><p><img class="zp-qr" src="<?= tema_h($qr) ?>" alt="QR Code"></p><p class="zp-d">O código muda a cada meio minuto; esta página se atualiza sozinha. Depois de ler, aguarde alguns segundos.</p><script>setTimeout(function(){location.href='?aba=conexao&qr=1'},25000)</script>
            <?php } else { if ($eqr) echo '<div class="alert alert-warning">' . tema_h($eqr) . '</div>'; ?><p><a class="btn btn-success btn-lg" href="?aba=conexao&qr=1"><i class="fa fa-qrcode"></i> Mostrar o QR Code</a></p><?php } ?>
          <?php } tema_card_fim(); } ?>

<?php if ($aba === 'grupos') { tema_card_ini('Em qual grupo cada aviso é publicado', 'fa-users');
          if ($estado !== 'open') { echo '<p>Conecte o WhatsApp primeiro, na aba <b>Conexão</b>.</p>'; }
          else { list($grupos, $eg) = zap_grupos(); if ($eg) echo '<div class="alert alert-warning">Não consegui ler a lista de grupos: ' . tema_h($eg) . '</div>'; ?>
          <p class="zp-d">Aparecem aqui os grupos em que o número da igreja já está. Para um grupo aparecer, adicione o número da igreja nele e recarregue esta página.</p>
          <form method="post"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="grupos">
            <div class="zp-l"><div class="form-group" style="margin:0"><label>Grupo da igreja (geral)</label><?= $sel('grupo_igreja', (string)zc('grupo_igreja'), $grupos) ?></div></div>
            <div class="zp-l"><?php foreach ($congs as $idc => $nm) echo '<div class="form-group" style="margin:0"><label>Grupo — ' . tema_h($nm) . '</label>' . $sel('grupo_cong[' . $idc . ']', (string)zc('grupo_cong_' . $idc), $grupos) . '</div>'; ?></div>
            <button class="btn btn-primary"><i class="fa fa-save"></i> Gravar grupos</button></form>
          <?php } tema_card_fim(); } ?>

<?php if ($aba === 'auto') { $cultos = json_decode((string)zc('cultos'), true); if (!is_array($cultos)) $cultos = array(); $cultos[] = array('id' => '', 'on' => 1, 'dia' => 5, 'hora' => '12:00', 'texto' => '', 'igreja' => 1, 'congs' => 0); ?>
        <form method="post"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="auto">
        <?php tema_card_ini('Aniversariantes (somente membros ativos)', 'fa-birthday-cake'); ?>
          <div class="zp-c"><label><input type="checkbox" name="aniv_dia_on" value="1"<?= zc('aniv_dia_on') === '1' ? ' checked' : '' ?>> Publicar os aniversariantes do dia no grupo da igreja</label>
            <div class="zp-l"><div class="form-group" style="margin:0"><label>Horário</label><input type="time" name="aniv_dia_hora" class="form-control" value="<?= tema_h(zc('aniv_dia_hora')) ?>"></div></div>
            <textarea name="aniv_dia_texto" class="form-control" rows="6"><?= tema_h(zc('aniv_dia_texto')) ?></textarea><p class="zp-d">{lista} vira os nomes. Em dia sem aniversariante, nada é enviado.</p></div>
          <div class="zp-c"><label><input type="checkbox" name="aniv_sem_on" value="1"<?= zc('aniv_sem_on') === '1' ? ' checked' : '' ?>> Publicar os aniversariantes da semana (segunda a domingo) no grupo da igreja</label>
            <div class="zp-l"><div class="form-group" style="margin:0"><label>Dia</label><select name="aniv_sem_dia" class="form-control"><?php foreach ($dias as $i => $d) echo '<option value="' . $i . '"' . ((int)zc('aniv_sem_dia') === $i ? ' selected' : '') . '>' . $d . '</option>'; ?></select></div>
              <div class="form-group" style="margin:0"><label>Horário</label><input type="time" name="aniv_sem_hora" class="form-control" value="<?= tema_h(zc('aniv_sem_hora')) ?>"></div></div>
            <textarea name="aniv_sem_texto" class="form-control" rows="6"><?= tema_h(zc('aniv_sem_texto')) ?></textarea></div>
        <?php tema_card_fim(); tema_card_ini('Relatório da EBD', 'fa-book'); ?>
          <div class="zp-c"><label><input type="checkbox" name="ebd_on" value="1"<?= zc('ebd_on') === '1' ? ' checked' : '' ?>> Publicar o relatório da EBD no grupo da igreja</label>
            <div class="zp-l"><div class="form-group" style="margin:0"><label>Dia</label><select name="ebd_dia" class="form-control"><?php foreach ($dias as $i => $d) echo '<option value="' . $i . '"' . ((int)zc('ebd_dia') === $i ? ' selected' : '') . '>' . $d . '</option>'; ?></select></div>
              <div class="form-group" style="margin:0"><label>A partir de</label><input type="time" name="ebd_hora" class="form-control" value="<?= tema_h(zc('ebd_hora')) ?>"></div></div>
            <p class="zp-d">Os números vêm do sistema da EBD (os mesmos do telão). Se nesse horário ainda não houver chamada lançada, o sistema tenta de novo a cada minuto, por até 3 horas. Para enviar na hora que quiser, use o botão da aba “Enviar aviso”.</p></div>
        <?php tema_card_fim(); tema_card_ini('Avisos de culto (repetem toda semana)', 'fa-bell'); ?>
          <p class="zp-d">Um bloco para cada aviso. O último bloco, em branco, serve para criar um novo. Exemplo de texto: ⛪ *Hoje temos culto!* Às 19h30, no Templo Sede. Venha e traga um convidado.</p>
          <?php foreach ($cultos as $i => $c) { ?><div class="zp-c"><input type="hidden" name="c[<?= $i ?>][id]" value="<?= tema_h($c['id']) ?>">
            <div class="zp-l"><div class="form-group" style="margin:0"><label>Dia</label><select name="c[<?= $i ?>][dia]" class="form-control"><?php foreach ($dias as $d => $nm) echo '<option value="' . $d . '"' . ((int)$c['dia'] === $d ? ' selected' : '') . '>' . $nm . '</option>'; ?></select></div>
              <div class="form-group" style="margin:0"><label>Horário do aviso</label><input type="time" name="c[<?= $i ?>][hora]" class="form-control" value="<?= tema_h($c['hora']) ?>"></div>
              <div><label><input type="checkbox" name="c[<?= $i ?>][on]" value="1"<?= !empty($c['on']) ? ' checked' : '' ?>> Ligado</label><br><label><input type="checkbox" name="c[<?= $i ?>][igreja]" value="1"<?= !empty($c['igreja']) ? ' checked' : '' ?>> Grupo da igreja</label><br><label><input type="checkbox" name="c[<?= $i ?>][congs]" value="1"<?= !empty($c['congs']) ? ' checked' : '' ?>> Grupos das congregações</label></div></div>
            <textarea name="c[<?= $i ?>][texto]" class="form-control" rows="4" placeholder="<?= $c['id'] === '' ? 'Novo aviso de culto (deixe em branco se não for criar)' : '' ?>"><?= tema_h($c['texto']) ?></textarea>
            <?php if ($c['id'] !== '') { ?><label style="color:#b91c1c"><input type="checkbox" name="c[<?= $i ?>][apagar]" value="1"> Apagar este aviso</label><?php } ?></div><?php } ?>
        <?php tema_card_fim(); tema_card_ini('Proteção do número', 'fa-shield'); ?>
          <div class="zp-l"><div class="form-group" style="margin:0"><label>Máximo de mensagens individuais por hora</label><input type="number" name="limite_hora" min="10" max="200" class="form-control" value="<?= (int)zc('limite_hora') ?>"></div></div>
          <p class="zp-d">As individuais saem uma a uma, com alguns segundos entre elas, para o WhatsApp não bloquear o número. Mensagem em grupo não entra nesse limite.</p>
        <?php tema_card_fim(); ?>
        <p><button class="btn btn-primary btn-lg"><i class="fa fa-save"></i> Gravar avisos automáticos</button></p></form>
<?php } ?>

<?php if ($aba === 'enviar') { tema_card_ini('Enviar um aviso agora (reunião, convocação, comunicado)', 'fa-paper-plane'); $porCong = array(); foreach ($membros as $m) if ($m['zap'] !== '') $porCong[$m['idc']] = (isset($porCong[$m['idc']]) ? $porCong[$m['idc']] : 0) + 1; ?>
          <form method="post" onsubmit="return confirm('Enviar este aviso?')"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="enviar">
            <div class="form-group"><label>Mensagem</label><textarea name="texto" class="form-control" rows="7" required placeholder="📢 *Reunião de obreiros*&#10;&#10;A paz do Senhor, {nome}!&#10;Teremos reunião nesta sexta-feira, às 19h, no Templo Sede.&#10;Contamos com a sua presença."></textarea>
              <p class="zp-d">Nas mensagens individuais, {nome} vira o primeiro nome de cada pessoa. *texto* sai em negrito.</p></div>
            <div class="zp-c"><b>Publicar em grupo</b><br><label><input type="checkbox" name="g_igreja" value="1"<?= zc('grupo_igreja') === '' ? ' disabled' : '' ?>> Grupo da igreja<?= zc('grupo_igreja') === '' ? ' (não ligado)' : '' ?></label>
              <?php foreach ($congs as $idc => $nm) { $lig = zc('grupo_cong_' . $idc) !== ''; echo '<br><label><input type="checkbox" name="g_cong[]" value="' . $idc . '"' . ($lig ? '' : ' disabled') . '> Grupo — ' . tema_h($nm) . ($lig ? '' : ' (não ligado)') . '</label>'; } ?></div>
            <div class="zp-c"><b>Enviar individualmente</b> (somente membros ativos com celular)
              <select name="publico" class="form-control" style="max-width:420px;margin-top:6px"><option value="">— não enviar individual —</option><option value="todos">Todos os membros (<?= $comZap ?> com celular)</option>
              <?php foreach ($congs as $idc => $nm) echo '<option value="' . $idc . '">' . tema_h($nm) . ' (' . (isset($porCong[$idc]) ? $porCong[$idc] : 0) . ' com celular)</option>'; ?></select>
              <p class="zp-d" style="margin-top:6px"><?= count($membros) - $comZap ?> membros ativos estão sem celular no cadastro e não recebem. Envio individual para todos leva cerca de <?= max(1, (int)ceil($comZap * 14 / 60)) ?> minutos.</p></div>
            <button class="btn btn-success btn-lg"<?= $estado === 'open' ? '' : ' disabled' ?>><i class="fa fa-paper-plane"></i> Enviar aviso</button><?= $estado === 'open' ? '' : ' <span class="zp-d">Conecte o WhatsApp primeiro.</span>' ?></form>
<?php tema_card_fim(); } ?>

<?php if ($aba === 'enviar') { tema_card_ini('Relatório da EBD', 'fa-book'); list($tx, $e) = zap_ebd_texto(''); ?>
          <?php if ($tx === null) { echo '<p class="zp-d">' . tema_h(ucfirst($e)) . '.</p>'; } else { ?>
            <pre style="white-space:pre-wrap;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;font-family:inherit"><?= tema_h($tx) ?></pre>
            <form method="post" onsubmit="return confirm('Publicar este relatório no grupo da igreja?')"><input type="hidden" name="tk" value="<?= $TK ?>"><input type="hidden" name="acao" value="ebd_agora">
              <button class="btn btn-success"<?= $estado === 'open' && zc('grupo_igreja') !== '' ? '' : ' disabled' ?>><i class="fa fa-paper-plane"></i> Publicar no grupo da igreja</button></form>
          <?php } tema_card_fim(); } ?>

<?php if ($aba === 'fila') { $pend = (int)zap_valor("SELECT COUNT(*) FROM tb_zap_fila WHERE status = 'pendente'"); tema_card_ini('Histórico de envios', 'fa-list');
          echo '<p><b>' . $pend . '</b> mensagem(ns) aguardando envio.</p>';
          if ($pend) echo '<form method="post" onsubmit="return confirm(\'Cancelar todas as mensagens que ainda não saíram?\')"><input type="hidden" name="tk" value="' . $TK . '"><input type="hidden" name="acao" value="cancelar"><button class="btn btn-default"><i class="fa fa-ban"></i> Cancelar as pendentes</button></form>';
          $l = zap_linhas("SELECT * FROM tb_zap_fila ORDER BY id DESC LIMIT 60");
          if (!$l) tema_vazio('Nenhuma mensagem enviada ainda.', 'fa-whatsapp');
          else { $cor = array('enviado' => '#16a34a', 'pendente' => '#d97706', 'erro' => '#dc2626', 'cancelado' => '#64748b');
            echo '<div class="table-responsive"><table class="zp-t"><tr><th>Quando</th><th>Para</th><th>Mensagem</th><th>Situação</th><th>Por</th></tr>';
            foreach ($l as $r) echo '<tr><td>' . tema_h(date('d/m H:i', strtotime($r['enviado'] ?: $r['criado']))) . '</td><td>' . tema_h($r['nome']) . '</td><td>' . nl2br(tema_h(mb_substr($r['texto'], 0, 160, 'UTF-8'))) . (mb_strlen($r['texto'], 'UTF-8') > 160 ? '…' : '') . '</td><td><b style="color:' . (isset($cor[$r['status']]) ? $cor[$r['status']] : '#334155') . '">' . tema_h($r['status']) . '</b>' . ($r['erro'] ? '<br><span class="zp-d">' . tema_h($r['erro']) . '</span>' : '') . '</td><td>' . tema_h($r['por']) . '</td></tr>';
            echo '</table></div>'; }
          tema_card_fim(); } ?>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
