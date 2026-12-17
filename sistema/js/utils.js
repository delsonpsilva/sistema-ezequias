$(document).ready(function() {
  $("#cpf").focus();
  $('.validCPF').mask('000.000.000-00');

  $('.validNumber').keypress(function(event) {
    if ((event.which != 46 || $(this).val().indexOf('.') != -1) && (event.which < 48 || event.which > 57) && event.which != 13) {
      event.preventDefault();
    }
  });
});
$(function(){
  $(document).on("cut copy paste",".validNumber",function(e) {
    e.preventDefault();
  });
});