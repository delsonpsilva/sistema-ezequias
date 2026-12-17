$(document).ready(function(){
	$("#cpf-e").hide();
	$("#cpf-i").hide();
	$("#btn-salvar").prop('disabled', true);
});
$("input[name='cpf']").on('blur', function(e){
	e.preventDefault();
	var iconCarregando = $("<img src='img/loading-min.gif'>");
	var cpf = $(this).val();
	$.ajax({
		url: 'PesquisaCPF?cpf=' + cpf,
		data: cpf,
		beforeSend: function(){
			$("#cpf").hide();
			$("#cpf-e").hide();
			$("#cpf-i").hide();
			$("#iconeCarregando").html(iconCarregando);
		},
		complete: function(){
			$(iconCarregando).remove();
		},
		success: function(data){
		if (data == "Existe") {
			alert("CPF já cadastrado!");
			$("#cpf").val('');
			$("#cpf-e").show();
		}
		if (data == "Invalid") {
			alert("CPF inválido!");
			$("#cpf").val('');
			$("#cpf-e").show();
		}
		if (data == "Inexistente"){
			$("#cpf-e").hide();
			$("#cpf-i").show();
			$("#btn-salvar").prop('disabled', false);
		}
		$("#cpf").show(500);
		}
	});
});