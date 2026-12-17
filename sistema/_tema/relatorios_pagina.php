<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Tela da central de relatórios (escolha do relatório e dos filtros)
@include_once __DIR__ . '/../bd/ManipulaDados.php';
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
require_once __DIR__ . '/relatorios.php';
$E = rel_escopo(); $tipos = rel_tipos($E);
$congs = $E['cong'] ? tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($E['cong'])) : tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY cong_nome");
$status = tema_linhas("SELECT idStatus, status_valor FROM tb_status ORDER BY idStatus");
$caixas = $E['fin'] ? rel_caixas_permitidos($E) : array();
$tipoSel = isset($tipos[$_GET['tipo'] ?? '']) ? $_GET['tipo'] : array_key_first($tipos);
tema_inicio('Relatórios');
include $PASTA_AREA . '/Menu.php';
?>
<style>.rl-tipos{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}.rl-t{display:flex;gap:12px;align-items:flex-start;padding:14px;border:2px solid var(--borda);border-radius:14px;cursor:pointer;background:#fff}.rl-t.sel{border-color:var(--setor);box-shadow:0 0 0 4px color-mix(in srgb,var(--setor) 14%,transparent)}.rl-t input{display:none}.rl-t .tp-ic{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;color:var(--setor);background:color-mix(in srgb,var(--setor) 12%,#fff);flex:0 0 auto}.rl-t strong{display:block;font-size:13.5px}.rl-t small{color:var(--texto3);font-size:12px}.rl-f{display:none}.rl-f.on{display:block}</style>
    <div class="content-wrapper">
      <section class="content-header"><h1>Relatórios <small>escolha, filtre e imprima ou baixe</small></h1></section>
      <section class="content tp">
        <?php if (!$tipos) { tema_card_ini('Relatórios', 'fa-file-text-o'); tema_vazio('Não há relatórios para o seu setor.'); tema_card_fim(); } else { ?>
        <form method="get" action="relatorio-ver" target="_blank" id="fRel">
          <?php tema_card_ini('1. Qual relatório?', 'fa-file-text-o'); ?>
            <div class="rl-tipos">
            <?php foreach ($tipos as $k => $t) { ?>
              <label class="rl-t<?= $k === $tipoSel ? ' sel' : '' ?>" data-grupo="<?= $t[3] ?>" data-k="<?= $k ?>"><input type="radio" name="tipo" value="<?= $k ?>"<?= $k === $tipoSel ? ' checked' : '' ?>>
                <span class="tp-ic"><i class="fa <?= $t[1] ?>"></i></span><span><strong><?= tema_h($t[0]) ?></strong><small><?= tema_h($t[2]) ?></small></span></label>
            <?php } ?>
            </div>
          <?php tema_card_fim(); ?>
          <div style="height:22px"></div>
          <?php tema_card_ini('2. Filtros', 'fa-filter'); ?>
            <div class="row">
              <div class="col-sm-3 form-group rl-f" data-para="contribuicoes"><label>Como mostrar</label><select name="modo" class="form-control" id="rlModo"><option value="grade">Mês a mês (janeiro a dezembro)</option><option value="periodo">Total de cada um no período</option><option value="membro">Um membro (com declaração)</option></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="contribuicoes"><label>Contribuição</label><select name="ctipo" class="form-control"><option value="dizimos">Dízimos</option><option value="ofertas">Ofertas identificadas</option><option value="todas">Todas (dízimos + ofertas)</option></select></div>
              <div class="col-sm-3 form-group rl-f rl-membro" data-para="contribuicoes"><label>Membro (nome ou nº)</label><input type="text" name="membro" class="form-control" placeholder="ex.: Maria da Silva ou 123"></div>
              <?php $refPad = date('Y-m', strtotime('first day of last month')); ?>
              <div class="col-sm-3 form-group rl-f" data-para="conselho"><label>Mês de referência</label><select name="ref" class="form-control"><?php for ($i = 0; $i < 24; $i++) { $k = date('Y-m', strtotime("first day of -$i month")); echo '<option value="' . $k . '"' . ($k === $refPad ? ' selected' : '') . '>' . ucfirst(tema_mes_nome((int)substr($k, 5, 2))) . ' de ' . substr($k, 0, 4) . '</option>'; } ?></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="entradas conselho"><label>Entradas agrupadas por</label><select name="egrupo" class="form-control"><option value="codigo">Código (tipo de entrada)</option><option value="data">Data</option></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="saidas conselho"><label>Saídas agrupadas por</label><select name="sgrupo" class="form-control"><option value="categoria">Categoria</option><option value="codigo">Código (tipo de saída)</option><option value="data">Data</option></select></div>
              <?php if ((int)($_SESSION['nivelUsuario'] ?? 0) === 1) { ?>
              <div class="col-sm-3 form-group rl-f" data-para="entradas conselho"><label>&nbsp;</label><label style="display:block;font-weight:500"><input type="checkbox" name="nomes" value="1"> Mostrar os nomes dos dizimistas</label></div>
              <?php } ?>
              <div class="col-sm-3 form-group rl-f rl-per" data-para="movimento contribuicoes entradas saidas"><label>De</label><input type="date" name="ini" class="form-control" value="<?= date('Y-m-01') ?>"></div>
              <div class="col-sm-3 form-group rl-f rl-per" data-para="movimento contribuicoes entradas saidas"><label>Até</label><input type="date" name="fim" class="form-control" value="<?= date('Y-m-t') ?>"></div>
              <div class="col-sm-3 form-group rl-f rl-ano" data-para="anual contribuicoes"><label>Ano</label><select name="ano" class="form-control"><?php for ($a = (int)date('Y'); $a >= (int)date('Y') - 8; $a--) echo "<option>$a</option>"; ?></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="aniversariantes"><label>Mês</label><select name="mes" class="form-control"><?php for ($i = 1; $i <= 12; $i++) echo '<option value="' . $i . '"' . ($i == date('n') ? ' selected' : '') . '>' . ucfirst(tema_mes_nome($i)) . '</option>'; ?></select></div>
              <?php if ($E['fin'] && !$E['caixaFixo']) { ?>
              <div class="col-sm-3 form-group rl-f" data-para="movimento anual entradas saidas conselho"><label>Caixa</label><select name="caixa" class="form-control"><option value="0">Todos os caixas da igreja</option><?php foreach ($caixas as $c) echo '<option value="' . (int)$c['idCaixa'] . '">' . tema_h($c['caixa_nome']) . '</option>'; ?></select></div>
              <?php } ?>
              <?php if (!$E['cong']) { ?>
              <div class="col-sm-3 form-group rl-f" data-para="movimento anual contribuicoes membros estatisticas obreiros entradas saidas"><label>Congregação</label><select name="cong" class="form-control"><option value="0">Todas</option><?php foreach ($congs as $c) echo '<option value="' . (int)$c['idCongregacao'] . '">' . tema_h($c['cong_nome']) . ((int)$c['idCongregacao'] === rel_sede() ? ' (Sede)' : '') . '</option>'; ?></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="aniversariantes"><label>Congregação</label><select name="acong" class="form-control"><option value="0">Todas (separadas por congregação)</option><option value="-1">Todas, menos a sede</option><?php foreach ($congs as $c) echo '<option value="' . (int)$c['idCongregacao'] . '">' . ((int)$c['idCongregacao'] === rel_sede() ? 'Somente a sede — ' : '') . tema_h($c['cong_nome']) . '</option>'; ?></select></div>
              <?php } ?>
              <div class="col-sm-3 form-group rl-f" data-para="movimento"><label>Agrupar por</label><select name="grupo" class="form-control"><option value="tipo">Código (tipo de entrada/saída)</option><option value="categoria">Categoria das saídas</option><option value="cong">Congregação</option><option value="caixa">Caixa</option><option value="dia">Dia</option><option value="lista">Sem agrupar (lista completa)</option></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="membros"><label>Situação</label><select name="status" class="form-control"><option value="0">Todas</option><?php foreach ($status as $s) echo '<option value="' . (int)$s['idStatus'] . '"' . ($s['idStatus'] == 1 ? ' selected' : '') . '>' . tema_h($s['status_valor']) . '</option>'; ?></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="membros"><label>Sexo</label><select name="sexo" class="form-control"><option value="">Todos</option><option value="M">Masculino</option><option value="F">Feminino</option></select></div>
              <div class="col-sm-3 form-group rl-f" data-para="membros"><label>Idade</label><div style="display:flex;gap:6px"><input type="number" name="idMin" class="form-control" placeholder="de" min="0" max="120"><input type="number" name="idMax" class="form-control" placeholder="até" min="0" max="120"></div></div>
              <div class="col-sm-3 form-group rl-f" data-para="membros"><label>Colunas extras</label>
                <label style="display:block;font-weight:500"><input type="checkbox" name="cTel" value="1" checked> Telefone</label>
                <label style="display:block;font-weight:500"><input type="checkbox" name="cNasc" value="1" checked> Nascimento</label>
                <label style="display:block;font-weight:500"><input type="checkbox" name="cCargo" value="1"> Cargo</label></div>
              <div class="col-sm-3 form-group rl-f" data-para="movimento anual entradas saidas"><label>&nbsp;</label><label style="display:block;font-weight:500"><input type="checkbox" name="semSaldoAnterior" value="1" checked> Ignorar "saldo anterior" e transferências</label></div>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
              <button class="btn btn-primary btn-lg" name="saida" value="tela"><i class="fa fa-eye"></i> Ver / imprimir</button>
              <button class="btn btn-default btn-lg" name="saida" value="csv"><i class="fa fa-file-excel-o"></i> Baixar planilha (CSV)</button>
            </div>
          <?php tema_card_fim(); ?>
        </form>
        <?php } ?>
      </section>
    </div>
    <?php @include $PASTA_AREA . '/rodape.php'; ?>
<script>
(function(){
  function aplica(){ var k=document.querySelector('input[name=tipo]:checked'); if(!k)return; k=k.value;
    document.querySelectorAll('.rl-f').forEach(function(f){ f.classList.toggle('on',(' '+f.dataset.para+' ').indexOf(' '+k+' ')>-1); });
    if(k==='contribuicoes'){ var m=(document.getElementById('rlModo')||{}).value||'grade';
      document.querySelectorAll('.rl-per').forEach(function(f){ f.classList.toggle('on',m==='periodo'); });
      document.querySelectorAll('.rl-ano').forEach(function(f){ f.classList.toggle('on',m!=='periodo'); });
      document.querySelectorAll('.rl-membro').forEach(function(f){ f.classList.toggle('on',m==='membro'); }); } }
  var md=document.getElementById('rlModo'); if(md) md.addEventListener('change',aplica);
  document.querySelectorAll('.rl-t').forEach(function(l){ l.addEventListener('click',function(){ document.querySelectorAll('.rl-t').forEach(function(x){x.classList.remove('sel')}); l.classList.add('sel'); l.querySelector('input').checked=true; aplica(); }); });
  aplica();
})();
</script>
<?php tema_fim(); ?>
