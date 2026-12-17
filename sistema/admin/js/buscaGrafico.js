$("#buscaGrafico").click(function(e){
	e.preventDefault();
	var iconCarregando = $("<img src='img/loading-min.gif'>");
	var congregacao = $('#congregacao').val();
	var ano = $('#ano').val();
	$.ajax({
		url: 'BuscaGrafico?congregacao='+congregacao+'&ano='+ano,
		data: congregacao,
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
			$("#btnFechar").show();
		},
		error: function(){
			document.getElementById('resultado').innerHTML = "Inválido";	
		}
	});
});