<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Menu: visual novo (tema) ou o menu antigo, conforme a chave do tema
require_once __DIR__ . '/../_tema/chave.php';
if (tema_ativo()) { $TEMA_AREA = 'ebd'; include __DIR__ . '/../_tema/menu.php'; }
else { include __DIR__ . '/MenuAlt_antigo.php'; }
