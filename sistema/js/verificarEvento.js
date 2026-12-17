/*$(document).ready(function(){
	$("#evt-alert").hide();
	$("#evt-ok").hide();
});*/
$("input[name='dataEvt']").on('blur', function(e){
	e.preventDefault();
	var iconCarregando = $("<img src='img/loading-min.gif'>");
	var dataEvt = $('#dataEvt').val();
	$.ajax({
		url: 'BuscaEvento?data=' + dataEvt,
		data: dataEvt,
		beforeSend: function(){
			$("#dataEvt").hide();
			$("#iconeCarregando").html(iconCarregando);
			$("#resultado").hide();
		},
		complete: function(){
			$(iconCarregando).remove();
		},
		success: function(data){
			$("#dataEvt").show();
			$("#resultado").show();
			document.getElementById('resultado').innerHTML = data;
		}
	});
});