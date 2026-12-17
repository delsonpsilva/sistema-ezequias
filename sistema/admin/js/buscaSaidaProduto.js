$("#buscaSaida").click(function(e){
	e.preventDefault();
	var iconCarregando = $("<img src='img/loading-min.gif'>");
	var pesquisa = $('#pesquisa').val();
	$.ajax({
		url: 'BuscaSaidaProduto?pesquisa=' + pesquisa,
		data: pesquisa,
		beforeSend: function(){
			$("#iconeCarregando").html(iconCarregando);
			$("#resultado").hide();
		},
		complete: function(){
			$(iconCarregando).remove();
		},
		success: function(data){
			$("#resultado").show();
			document.getElementById('resultado').innerHTML = data;
			$('#inscError').fadeTo(2500, 0.01).slideUp(300);
			$("#pesquisa").focus();
			$("#btnFechar").show();
		},
		error: function(){
			document.getElementById('resultado').innerHTML = "Inválido";	
		}
	});
});