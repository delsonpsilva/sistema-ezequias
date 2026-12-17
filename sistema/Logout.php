<?php
include_once("verificaSessao.php");

criarSessao();
logout();

header("Location: /");

?>