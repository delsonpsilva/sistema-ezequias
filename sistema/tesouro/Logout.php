<?php require_once __DIR__.'/../_guarda.php'; ?><?php
include_once("../verificaSessao.php");

criarSessao();
logout();

header("Location: /adp/login");

?>