$(document).ready(function() {

    $("#nome").hide();
    $("#email").hide();
    $("#fone").hide();
    $("#nascimento").hide();
    $("#foto-perfil").hide();
    $("#logradouro").hide();
    $("#bairro").hide();
    $("#numero").hide();
    $("#cidade").hide();
    $("#estado").hide();
    $("#senha1").hide();
    $("#senha2").hide();
    $("#senhaAtual").hide();
    $("#labelSenha1").hide();
    $("#labelSenha2").hide();
    $("#btn-salvar-dados").hide();
    $("#btn-salvar-foto").hide();
    $("#btn-salvar-senha").hide();
    $("#btn-salvar-end").hide();
    $("#btn-cancel-salvar-dados").hide();
    $("#btn-cancel-salvar-foto").hide();
    $("#btn-cancel-salvar-senha").hide();
    $("#btn-cancel-salvar-end").hide();

    $("#btn-cancel-salvar-foto").click(function(){
        $("#editarFoto").show();
        $("#foto-perfil").hide();
        $("#btn-salvar-foto").hide();
        $("#btn-cancel-salvar-foto").hide();
    });
    $("#btn-cancel-salvar-senha").click(function(){
        $("#senha1").hide();
        $("#senha2").hide();
        $("#senhaAtual").hide();
        $("#labelSenha1").hide();
        $("#labelSenha2").hide();
        $("#labelSenhaAtual").show();
        $("#editarSenha").show();
        $("#btn-salvar-senha").hide();
        $("#btn-cancel-salvar-senha").hide();
    });
     $("#btn-cancel-salvar-end").click(function(){
        $("#logradouro").hide();
        $("#bairro").hide();
        $("#numero").hide();
        $("#cidade").hide();
        $("#estado").hide();
        $("#labelLogradouro").show();
        $("#labelBairro").show();
        $("#labelNumero").show();
        $("#labelCidade").show();
        $("#labelEstado").show();
        $("#editarEnd").show();
        $("#btn-salvar-end").hide();
        $("#btn-cancel-salvar-end").hide();
    });
    $("#btn-cancel-salvar-dados").click(function(){
        $("#nome").hide();
        $("#email").hide();
        $("#fone").hide();
        $("#nascimento").hide();
        $("#labelNome").show();
        $("#labelEmail").show();
        $("#labelFone").show();
        $("#labelNascimento").show();
        $("#editarDados").show();
        $("#btn-salvar-dados").hide();
        $("#btn-cancel-salvar-dados").hide();
    });
    $("#editarDados").click(function(){
        $("#nome").show();
        $("#nome").focus();
        $("#email").show();
        $("#fone").show();
        $("#nascimento").show();
        $("#labelNome").hide();
        $("#labelEmail").hide();
        $("#labelFone").hide();
        $("#labelNascimento").hide();
        $("#editarDados").hide();
        $("#btn-salvar-dados").show();
        $("#btn-cancel-salvar-dados").show();

        $("#editarSenha").show();
        $("#labelSenhaAtual").show();
        $("#senhaAtual").hide();
        $("#labelSenha1").hide();
        $("#senha1").hide();
        $("#labelSenha2").hide();
        $("#senha2").hide();
        $("#btn-salvar-senha").hide();

        $("#editarFoto").show();
        $("#foto-perfil").hide();
        $("#btn-salvar-foto").hide();
        $("#btn-cancel-salvar-senha").hide();
        $("#btn-cancel-salvar-foto").hide();

        $("#logradouro").hide();
        $("#bairro").hide();
        $("#numero").hide();
        $("#cidade").hide();
        $("#estado").hide();
        $("#labelLogradouro").show();
        $("#labelBairro").show();
        $("#labelNumero").show();
        $("#labelCidade").show();
        $("#labelEstado").show();
        $("#editarEnd").show();
        $("#btn-salvar-end").hide();
        $("#btn-cancel-salvar-end").hide();
    });

    $("#editarFoto").click(function(){
        $("#editarFoto").hide();
        $("#foto-perfil").show();
        $("#btn-salvar-foto").show();
        $("#btn-cancel-salvar-foto").show();

        $("#senha1").hide();
        $("#senha2").hide();
        $("#senhaAtual").hide();
        $("#labelSenha1").hide();
        $("#labelSenha2").hide();
        $("#labelSenhaAtual").show();
        $("#editarSenha").show();
        $("#btn-salvar-senha").hide();
        $("#btn-cancel-salvar-senha").hide();

        $("#nome").hide();
        $("#email").hide();
        $("#fone").hide();
        $("#nascimento").hide();
        $("#labelNome").show();
        $("#labelEmail").show();
        $("#labelFone").show();
        $("#labelNascimento").show();
        $("#editarDados").show();
        $("#btn-salvar-dados").hide();
        $("#btn-cancel-salvar-dados").hide();

        $("#logradouro").hide();
        $("#bairro").hide();
        $("#numero").hide();
        $("#cidade").hide();
        $("#estado").hide();
        $("#labelLogradouro").show();
        $("#labelBairro").show();
        $("#labelNumero").show();
        $("#labelCidade").show();
        $("#labelEstado").show();
        $("#editarEnd").show();
        $("#btn-salvar-end").hide();
        $("#btn-cancel-salvar-end").hide();
    });

    $("#editarSenha").click(function(){
        $("#nome").hide();
        $("#email").hide();
        $("#fone").hide();
        $("#nascimento").hide();
        $("#labelNome").show();
        $("#labelEmail").show();
        $("#labelFone").show();
        $("#labelNascimento").show()
        $("#editarDados").show();
        $("#btn-salvar-dados").hide();
        $("#btn-cancel-salvar-dados").hide();

        $("#editarFoto").show();
        $("#foto-perfil").hide();
        $("#btn-salvar-foto").hide();
        $("#btn-cancel-salvar-senha").hide();
        $("#btn-cancel-salvar-foto").hide();

        $("#senhaAtual").show();
        $("#senha1").show();
        $("#senha2").show();
        $("#senhaA").focus();
        $("#editarSenha").hide();
        $("#labelSenhaAtual").hide();
        $("#labelSenha1").show();
        $("#labelSenha2").show();
        $("#btn-salvar-senha").show();
        $("#btn-cancel-salvar-senha").show();

        $("#logradouro").hide();
        $("#bairro").hide();
        $("#numero").hide();
        $("#cidade").hide();
        $("#estado").hide();
        $("#labelLogradouro").show();
        $("#labelBairro").show();
        $("#labelNumero").show();
        $("#labelCidade").show();
        $("#labelEstado").show();
        $("#editarEnd").show();
        $("#btn-salvar-end").hide();
        $("#btn-cancel-salvar-end").hide();
    });
    $("#editarEnd").click(function(){
        $("#logradouro").show();
        $("#bairro").show();
        $("#numero").show();
        $("#cidade").show();
        $("#estado").show();
        $("#labelLogradouro").hide();
        $("#labelBairro").hide();
        $("#labelNumero").hide();
        $("#labelCidade").hide();
        $("#labelEstado").hide();
        $("#editarEnd").hide(); 
        $("#btn-salvar-end").show();
        $("#btn-cancel-salvar-end").show();

        $("#senha1").hide();
        $("#senha2").hide();
        $("#senhaAtual").hide();
        $("#labelSenha1").hide();
        $("#labelSenha2").hide();
        $("#labelSenhaAtual").show();
        $("#editarSenha").show();
        $("#btn-salvar-senha").hide();
        $("#btn-cancel-salvar-senha").hide();

        $("#nome").hide();
        $("#email").hide();
        $("#fone").hide();
        $("#nascimento").hide();
        $("#labelNome").show();
        $("#labelEmail").show();
        $("#labelFone").show();
        $("#labelNascimento").show();
        $("#editarDados").show();
        $("#btn-salvar-dados").hide();
        $("#btn-cancel-salvar-dados").hide();

        $("#editarFoto").show();
        $("#foto-perfil").hide();
        $("#btn-salvar-foto").hide();
        $("#btn-cancel-salvar-senha").hide();
        $("#btn-cancel-salvar-foto").hide();
    })

    $("#btn-salvar-senha").click(function(){
        if(document.form.senha1.value != document.form.senha2.value){
            alert("O campo senha e o campo confirmar senha estão diferentes.");
            document.form.senha1.focus();
            return false
        }
    })

});
/*
setTimeout(function() {
    $('#msg').slideUp(1500);}, 3000);*/

function validaForm(){
    if(document.form.senha1.value != document.form.senha2.value){
        alert("O campo senha e o campo confirmar senha estão diferentes.");
        document.form.senha1.focus();
        return false
    }
}