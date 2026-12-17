<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Telão de aniversariantes e card para o site — links e chave
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
require_once __DIR__ . '/../_tema/componentes.php';
require_once __DIR__ . '/../_tema/config.php';
require_once __DIR__ . '/../_tema/departamentos.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && dep_token_ok() && ($_POST['acao'] ?? '') === 'nova') { telao_chave(true); dep_aviso('Link novo gerado. Os links antigos pararam de funcionar.'); header('Location: telao-config'); exit; }
$k = telao_chave();
$base = 'https://' . ($_SERVER['HTTP_HOST'] ?? '@@HOST_SISTEMA@@');
$lTelao = "$base/telao?k=$k"; $lSemana = "$base/telao?k=$k&semana=1"; $lJson = "$base/aniversariantes-hoje?k=$k"; $lCard = "$base/aniversariantes-hoje?k=$k&formato=card";
$hoje = telao_aniversariantes();
tema_inicio('Telão de aniversariantes');
include __DIR__ . '/Menu.php';
$linha = function ($rot, $url, $desc) { echo '<div style="margin-bottom:16px"><label>' . tema_h($rot) . '</label><div style="display:flex;gap:8px"><input class="form-control" readonly value="' . tema_h($url) . '" onclick="this.select()"><button type="button" class="btn btn-default" onclick="navigator.clipboard.writeText(\'' . tema_h($url) . '\');this.innerHTML=\'<i class=&quot;fa fa-check&quot;></i> Copiado\'"><i class="fa fa-copy"></i> Copiar</button><a class="btn btn-primary" target="_blank" href="' . tema_h($url) . '"><i class="fa fa-external-link"></i> Abrir</a></div><small style="color:var(--texto3)">' . tema_h($desc) . '</small></div>'; };
?>
    <div class="content-wrapper">
      <section class="content tp">
        <div class="tp-hero" style="--setor:#db2777;--setor2:#7c3aed">
          <div class="tp-data"><i class="fa fa-birthday-cake"></i> <?= tema_h(tema_data_extenso()) ?></div>
          <h1>Telão de aniversariantes</h1>
          <p>Hoje <?= count($hoje) === 1 ? 'temos 1 aniversariante' : (count($hoje) ? 'temos ' . count($hoje) . ' aniversariantes' : 'não temos aniversariantes') ?>. Abra o link no computador ligado ao telão e aperte F para tela cheia. A lista atualiza sozinha.</p>
          <div class="tp-hero-acoes"><a class="tp-hbtn claro" target="_blank" href="<?= tema_h($lTelao) ?>"><i class="fa fa-television"></i> Abrir o telão agora</a><a class="tp-hbtn" target="_blank" href="<?= tema_h($lSemana) ?>"><i class="fa fa-calendar"></i> Aniversariantes da semana</a></div>
        </div>
        <?php dep_mostra_aviso(); ?>
        <div class="tp-grid tp-g21">
          <?php tema_card_ini('Links', 'fa-link');
            $linha('Telão — aniversariantes do dia', $lTelao, 'Passa sozinho a cada 8 segundos. Para mudar o tempo, acrescente &s=12 no fim do link.');
            $linha('Telão — aniversariantes dos próximos 7 dias', $lSemana, 'Bom para mostrar no culto de domingo.');
            $linha('Card para o site da igreja', $lCard, 'Coloque no site com: <iframe src="(este link)" width="100%" height="420" style="border:0"></iframe>');
            $linha('Dados para o site (JSON)', $lJson, 'Para quem for programar o site: nome, congregação e foto de quem faz aniversário hoje.'); ?>
            <form method="post" onsubmit="return confirm('Gerar um link novo? Os links antigos (telão e site) deixam de funcionar.')"><?= dep_token_campo() ?><input type="hidden" name="acao" value="nova"><button class="btn btn-default"><i class="fa fa-refresh"></i> Gerar link novo (se o atual vazar)</button></form>
          <?php tema_card_fim(); ?>
          <?php tema_card_ini('Prévia do card do site', 'fa-eye'); ?>
            <iframe src="<?= tema_h($lCard) ?>" style="width:100%;height:380px;border:0"></iframe>
          <?php tema_card_fim(); ?>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
