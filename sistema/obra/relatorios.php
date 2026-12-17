<?php
require_once __DIR__ . '/_base.php';
$obra = obra_atual();
$id = (int)$obra['idObra'];
$primeira = obra_valor("SELECT MIN(ol_data) FROM tb_obra_lanc WHERE ol_idObra = ? AND ol_status = 1", array($id)) ?: date('Y-m-d');
$de = obra_data_ok($_GET['de'] ?? '') ? $_GET['de'] : date('Y-m-01');
$ate = obra_data_ok($_GET['ate'] ?? '') ? $_GET['ate'] : date('Y-m-d');
$atalhos = array(
  'Este mês' => array(date('Y-m-01'), date('Y-m-t')),
  'Mês passado' => array(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))),
  'Este ano' => array(date('Y-01-01'), date('Y-12-31')),
  'Obra inteira (relatório final)' => array($primeira, date('Y-m-d')),
);
obra_topo('Relatórios', 'rel', $obra);
?>
<h1>Relatórios e prestação de contas</h1>
<form class="box f" method="get" action="relatorio.php" target="_blank">
  <h2>1. Escolha o período</h2>
  <div class="acoes" style="margin-bottom:12px"><?php foreach ($atalhos as $n => $p): ?><button type="button" class="btn peq" onclick="document.getElementById('de').value='<?= $p[0] ?>';document.getElementById('ate').value='<?= $p[1] ?>'"><?= h($n) ?></button><?php endforeach; ?></div>
  <div class="linha"><div class="campo"><label>De</label><input type="date" id="de" name="de" value="<?= h($de) ?>" required></div><div class="campo"><label>Até</label><input type="date" id="ate" name="ate" value="<?= h($ate) ?>" required></div></div>
  <h2>2. O que entra no relatório</h2>
  <div class="campo" style="line-height:2">
    <label style="font-weight:400"><input type="checkbox" name="capa" value="1" checked> Capa (logo da igreja, título e período)</label>
    <label style="font-weight:400"><input type="checkbox" name="resumo" value="1" checked> Resumo: saldo anterior, entradas, saídas e saldo final</label>
    <label style="font-weight:400"><input type="checkbox" name="grupos" value="1" checked> Entradas por local e por categoria · saídas por categoria e por fornecedor</label>
    <label style="font-weight:400"><input type="checkbox" name="extrato" value="1" checked> Extrato detalhado (cada lançamento, com saldo dia a dia)</label>
    <label style="font-weight:400"><input type="checkbox" name="fotos" value="1"> Anexar as fotos dos comprovantes no final (PDFs aparecem listados)</label>
    <label style="font-weight:400"><input type="checkbox" name="assin" value="1" checked> Campos de assinatura (tesoureiro, pastor presidente e Conselho Fiscal)</label>
  </div>
  <div class="acoes"><button class="btn pri" type="submit"><i class="fa fa-print"></i> Gerar relatório (imprimir / salvar PDF)</button>
    <button class="btn" type="submit" formaction="comprovantes-zip.php" formtarget="_self"><i class="fa fa-file-archive-o"></i> Baixar todos os comprovantes (ZIP)</button></div>
  <p class="clip" style="font-size:13px;margin-bottom:0">O relatório abre numa nova aba já pronto para imprimir. Para gerar PDF, escolha “Salvar como PDF” na janela de impressão. O ZIP traz os comprovantes do período com o número do lançamento no nome do arquivo — ideal para entregar ao contador junto com o relatório final.</p>
</form>
<?php obra_rodape();
