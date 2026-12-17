<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Membros do departamento
require __DIR__ . '/../_tema/dep_inicio.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!dep_token_ok()) { dep_aviso('A página expirou. Tente de novo.', 'erro'); dep_volta('membros'); }
  $acao = $_POST['acao'] ?? ''; $idM = (int)($_POST['idMembro'] ?? 0); $func = mb_substr(trim($_POST['funcao'] ?? ''), 0, 100);
  if ($acao === 'adicionar' && $idM) {
    if (tema_valor("SELECT COUNT(*) FROM tb_departamento_membro WHERE dm_idDepartamento = ? AND dm_idMembro = ?", array($DEPID, $idM))) dep_aviso('Esse membro já está no departamento.', 'erro');
    elseif (dep_exec("INSERT INTO tb_departamento_membro (dm_idDepartamento, dm_idMembro, dm_funcao) VALUES (?,?,?)", array($DEPID, $idM, $func))) dep_aviso('Membro adicionado ao departamento.');
    else dep_aviso('Não foi possível adicionar.', 'erro');
  } elseif ($acao === 'adicionar') {
    dep_aviso('Escolha o membro na lista que aparece ao digitar o nome.', 'erro');
  } elseif ($acao === 'funcao' && $idM) {
    dep_exec("UPDATE tb_departamento_membro SET dm_funcao = ? WHERE dm_idDepartamento = ? AND dm_idMembro = ?", array($func, $DEPID, $idM));
    dep_aviso('Função atualizada.');
  } elseif ($acao === 'remover' && $idM) {
    dep_exec("DELETE FROM tb_departamento_membro WHERE dm_idDepartamento = ? AND dm_idMembro = ?", array($DEPID, $idM));
    dep_aviso('Membro removido do departamento (o cadastro na igreja continua normal).');
  }
  dep_volta('membros');
}
$lista = tema_linhas("SELECT m.idMembro, m.mem_nome, m.mem_foto, m.mem_telefone, m.mem_nascimento, m.mem_status, dm.dm_funcao, MAX(g.cong_nome) cong_nome
  FROM tb_departamento_membro dm JOIN tb_membro m ON m.idMembro = dm.dm_idMembro
  LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
  WHERE dm.dm_idDepartamento = ? GROUP BY dm.idDepMembro ORDER BY (dm.dm_funcao = ''), m.mem_nome", array($DEPID));
tema_inicio('Membros · ' . $DEP['dep_nome']);
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content-header"><h1>Membros do departamento <small><?= tema_h($DEP['dep_nome']) ?></small></h1></section>
      <section class="content tp">
        <?php dep_mostra_aviso(); ?>
        <div id="adicionar"></div>
        <?php tema_card_ini('Adicionar membro', 'fa-user-plus'); ?>
          <form method="post" id="fAdd" autocomplete="off"><?= dep_token_campo() ?><input type="hidden" name="acao" value="adicionar"><input type="hidden" name="idMembro" id="idMembro">
            <div class="row">
              <div class="col-md-7 form-group" style="position:relative">
                <label>Membro (digite o nome, CPF ou matrícula)</label>
                <input id="busca" class="form-control" placeholder="Comece a digitar o nome…">
                <div id="sug" style="display:none;position:absolute;left:15px;right:15px;top:68px;z-index:20;background:#fff;border:1px solid var(--borda);border-radius:12px;box-shadow:var(--sombra2);max-height:280px;overflow:auto"></div>
              </div>
              <div class="col-md-3 form-group"><label>Função (opcional)</label><input name="funcao" class="form-control" maxlength="100" placeholder="Ex.: Líder, Vice, Músico"></div>
              <div class="col-md-2 form-group"><label>&nbsp;</label><button class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Adicionar</button></div>
            </div>
          </form>
        <?php tema_card_fim(); ?>
        <div style="height:22px"></div>
        <?php tema_card_ini(count($lista) . ' membro' . (count($lista) == 1 ? '' : 's') . ' no departamento', 'fa-users', 'relatorio', 'Imprimir lista'); ?>
          <?php if (!$lista) { tema_vazio('Ninguém no departamento ainda. Use o formulário acima para adicionar.', 'fa-users'); } else { ?>
          <input class="form-control" placeholder="Filtrar nesta lista…" oninput="var t=this.value.toLowerCase();document.querySelectorAll('#tab tbody tr').forEach(function(r){r.style.display=r.textContent.toLowerCase().indexOf(t)>-1?'':'none'})" style="margin-bottom:14px;max-width:360px">
          <div class="table-responsive"><table class="table" id="tab">
            <thead><tr><th>Membro</th><th>Função</th><th>Congregação</th><th>Telefone</th><th>Aniversário</th><th style="width:90px"></th></tr></thead>
            <tbody>
            <?php foreach ($lista as $m) { $f = tema_foto_membro($m['mem_foto']); $nasc = strtotime((string)$m['mem_nascimento']); ?>
              <tr>
                <td><div style="display:flex;align-items:center;gap:10px"><span class="tema-avatar" style="width:34px;height:34px;font-size:12px"><?= $f ? '<img src="' . tema_h($f) . '" alt="" onerror="this.remove()">' : tema_h(tema_iniciais($m['mem_nome'])) ?></span><span><strong><?= tema_h(mb_convert_case(mb_strtolower($m['mem_nome'], 'UTF-8'), MB_CASE_TITLE, 'UTF-8')) ?></strong><?= (string)$m['mem_status'] !== '1' ? ' <span class="label label-default">fora do rol ativo</span>' : '' ?></span></div></td>
                <td>
                  <form method="post" style="display:flex;gap:6px"><?= dep_token_campo() ?><input type="hidden" name="acao" value="funcao"><input type="hidden" name="idMembro" value="<?= $m['idMembro'] ?>">
                    <input name="funcao" class="form-control input-sm" style="height:32px;min-width:120px" value="<?= tema_h($m['dm_funcao']) ?>" placeholder="Membro">
                    <button class="btn btn-default btn-xs" title="Salvar função"><i class="fa fa-check"></i></button></form>
                </td>
                <td><?= tema_h($m['cong_nome']) ?></td>
                <td><?= tema_h($m['mem_telefone']) ?></td>
                <td><?= $nasc ? date('d/m', $nasc) : '—' ?></td>
                <td><form method="post" onsubmit="return confirm('Remover este membro do departamento?')"><?= dep_token_campo() ?><input type="hidden" name="acao" value="remover"><input type="hidden" name="idMembro" value="<?= $m['idMembro'] ?>"><button class="btn btn-default btn-xs"><i class="fa fa-times"></i> Remover</button></form></td>
              </tr>
            <?php } ?>
            </tbody></table></div>
          <?php } ?>
        <?php tema_card_fim(); ?>
      </section>
    </div>
    <?php include __DIR__ . '/rodape.php'; ?>
<script>
(function(){
  var b=document.getElementById('busca'), s=document.getElementById('sug'), id=document.getElementById('idMembro'), t;
  function esc(x){return String(x==null?'':x).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
  b.addEventListener('input',function(){ id.value=''; clearTimeout(t); var q=b.value.trim(); if(q.length<2){s.style.display='none';return;}
    t=setTimeout(function(){ fetch('busca-membro?q='+encodeURIComponent(q),{credentials:'same-origin'}).then(function(r){return r.json()}).then(function(l){
      if(!l.length){s.innerHTML='<div style="padding:12px;color:#94a3b8">Nenhum membro ativo encontrado</div>';s.style.display='block';return;}
      s.innerHTML=l.map(function(m){return '<div class="op" data-id="'+m.id+'" data-nome="'+esc(m.nome)+'" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9"><strong>'+esc(m.nome)+'</strong><br><small style="color:#94a3b8">Matrícula '+m.id+(m.cong?' · '+esc(m.cong):'')+'</small></div>'}).join('');
      s.style.display='block';
    }).catch(function(){}); },250);
  });
  s.addEventListener('mousedown',function(e){ var o=e.target.closest('.op'); if(!o)return; id.value=o.dataset.id; b.value=o.dataset.nome; s.style.display='none'; });
  b.addEventListener('blur',function(){ setTimeout(function(){s.style.display='none'},150); });
})();
</script>
<?php tema_fim(); ?>
