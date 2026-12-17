<?php require_once __DIR__.'/../_guarda.php'; ?><?php 
@include_once("../bd/ManipulaDados.php");
$conn = new ManipulaDados();

$conn->setTable("tb_tipo_caixa");
$conn->setFields("*");
$qrCaixas = $conn->getDados("WHERE caixa_status = 1 ORDER BY idCaixa ASC");
$qrCaixasAjax = $conn->getDados("WHERE caixa_status = 1 ORDER BY idCaixa ASC");

@$idCaixaAtual = $_SESSION['idCaixa'];

?>
<div class="modal fade" id="modalCaixa" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
				<h4 class="modal-title" id="myModalLabel">Selecionar Caixa</h4>
			</div>
			<div class="modal-body">
				<div class="row">
					<?php while($caixas = mysql_fetch_assoc($qrCaixas)){?>
						<div class="col-md-4 cent">
							<button id="caixa-<?=$caixas['idCaixa']?>" class="btn btn-danger btn-lg btn-block" style="margin-bottom: 1rem;"><?=$caixas['caixa_nome']?></button>
						</div>
					<?php }?> 
				</div>
				<br><br>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">
	<?php while ($ajaxCaixa = mysql_fetch_assoc($qrCaixasAjax)){?>	
		$('#caixa-<?=$ajaxCaixa['idCaixa']?>').on('click', function(e){ 
			var caixa = <?=$ajaxCaixa['idCaixa']?>;
			var nome = "<?=$ajaxCaixa['caixa_nome']?>";
			$.ajax({
				type: 'POST',
				url: 'SelecionarCaixa.php?caixa='+caixa+"&nome="+nome,
				data: caixa,
				complete: function(){
					<?php if($ajaxCaixa['idCaixa']==4){ ?>
						$("#fieldCarne").show();
					<?php }else{ ?>
						$("#fieldCarne").hide();
					<?php } ?>
				},
				success: function(data){
					$('#tituloModal').text(nome);
					$('#modalCaixa').modal('hide');
				}
			}); 
		});
	<?php } ?>
</script>