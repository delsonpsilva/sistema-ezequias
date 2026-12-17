<?php
/**
 * PORTARIA DA EBD (Pacote Portaria 1 · nov/2026)
 * O secretário fica na porta com o celular e lê o crachá (QR Code) de cada aluno.
 * A presença cai na hora na chamada da classe, com a hora de chegada.
 * Só funciona em dia de aula: domingo ou data especial aberta pela secretaria.
 */
require_once __DIR__ . '/app/portaria_lib.php';
ebd_exigir_equipe();

$hoje = ebd_hoje();
$estado = portaria_estado($hoje);

if (!$estado['classes']) {
    ui_inicio('Portaria', ['body' => 'com-nav']);
    ui_topo('Portaria', 'Presença na entrada', 'inicio.php');
    ?>
    <main class="conteudo">
      <section class="cartao" style="text-align:center">
        <div style="font-size:44px">📅</div>
        <h2 class="cartao-titulo">Hoje não é dia de aula</h2>
        <p class="sub">Hoje é <?= e(ebd_dia_semana($hoje)) ?>, <?= e(ebd_data_br($hoje)) ?>. A portaria abre sozinha aos domingos.
          Se a EBD for hoje, abra uma aula em data especial e volte aqui.</p>
        <a class="btn btn-primario btn-bloco" href="aulas_especiais.php?data=<?= e($hoje) ?>">Abrir aula para hoje</a>
        <a class="btn btn-claro btn-bloco" href="crachas.php" style="margin-top:8px">Imprimir crachás</a>
      </section>
    </main>
    <?php
    ui_nav('portaria');
    ui_fim();
    exit;
}

$horas = array_values(array_unique(array_column($estado['classes'], 'hora')));
$config = [
    'api'    => 'api/portaria.php',
    'csrf'   => ebd_csrf_token(),
    'data'   => $hoje,
    'prefixo'=> PORTARIA_PREFIXO_QR,
    'busca'  => 'membros-igreja.php',
    'estado' => $estado,
];
$v = ebd_versao_assets() . (string)@filemtime(__DIR__ . '/assets/ebd-portaria.js');

ui_inicio('Portaria', ['body' => 'pg-portaria']);
?>
<link rel="stylesheet" href="assets/ebd-portaria.css?v=<?= e($v) ?>">
<header class="topo">
  <a class="topo-voltar" href="inicio.php" aria-label="Voltar">‹</a>
  <div class="topo-titulo">
    <small><?= e(ucfirst(ebd_dia_semana($hoje))) ?>, <?= e(ebd_data_br($hoje)) ?> · início <?= e(implode(' / ', $horas)) ?></small>
    <strong>Portaria</strong>
  </div>
  <span class="topo-status" id="pStatus" data-estado="ok">Tudo salvo</span>
</header>

<main class="conteudo pt-conteudo">
  <section class="pt-placar" aria-live="polite">
    <div><b id="pPresentes">0</b><span>presentes</span></div>
    <div><b id="pCedo">0</b><span>chegaram cedo</span></div>
    <div><b id="pFaltam">0</b><span>faltam</span></div>
    <div><b id="pVisit">0</b><span>visitantes</span></div>
  </section>

  <section class="pt-camera" id="pCamera">
    <video id="pVideo" playsinline muted></video>
    <div class="pt-mira" aria-hidden="true"></div>
    <button type="button" class="btn btn-chama pt-ligar" id="pLigar">📷 Ligar a câmera</button>
    <p class="pt-cam-erro" id="pCamErro" hidden></p>
  </section>

  <section class="pt-cartao" id="pCartao" data-tipo="espera" aria-live="assertive">
    <div class="pt-cartao-topo">
      <span class="pt-selo" id="pSelo">Aguardando</span>
      <button type="button" class="link-mini" id="pDesfazer" hidden>desfazer</button>
    </div>
    <div class="pt-nome" id="pNome">Aponte a câmera para o crachá</div>
    <div class="pt-classe" id="pClasse">ou procure o aluno pelo nome logo abaixo</div>
    <div class="pt-chips" id="pChips" hidden>
      <button type="button" class="chip" data-campo="b">📖 Bíblia</button>
      <button type="button" class="chip" data-campo="h">🎵 Harpa</button>
      <button type="button" class="chip" data-campo="r">📘 Revista</button>
    </div>
  </section>

  <section class="cartao pt-lista">
    <button type="button" class="btn btn-claro btn-bloco pt-btn-visit" id="pVisitante">🙋 Registrar quem não é aluno (membro ou visitante)</button>
    <div class="pt-busca">
      <input id="pBusca" type="search" placeholder="Buscar aluno pelo nome…" autocomplete="off">
    </div>
    <div class="abas pt-abas" role="tablist">
      <button type="button" class="chip on" data-aba="chegadas">Chegadas</button>
      <button type="button" class="chip" data-aba="faltam">Faltam</button>
      <button type="button" class="chip" data-aba="classes">Por classe</button>
    </div>
    <ul class="pt-alunos" id="pAlunos"></ul>
    <p class="dica" id="pDica"></p>
  </section>
</main>

<div class="folha" id="pFolha" hidden>
  <div class="folha-fundo" data-fechar></div>
  <div class="folha-caixa" role="dialog" aria-modal="true" aria-labelledby="pFolhaTit">
    <h2 id="pFolhaTit">Registrar visitante</h2>
    <label class="campo"><span>Nome (procura primeiro no cadastro da igreja)</span><input id="vNome" autocomplete="off" maxlength="100" placeholder="Digite o nome…"></label>
    <div class="pt-membro-sel" id="vMembroSel" hidden></div>
    <ul class="pt-membros" id="vResultados" hidden></ul>
    <label class="campo"><span>Classe</span><select id="vClasse"></select></label>
    <label class="campo"><span>WhatsApp (opcional)</span><input id="vTel" type="tel" inputmode="tel" maxlength="30"></label>
    <label class="campo"><span>Quem convidou (opcional)</span><input id="vConv" autocomplete="off" maxlength="100"></label>
    <p class="pt-erro" id="vErro" hidden></p>
    <button type="button" class="btn btn-primario btn-bloco" id="vSalvar">Salvar visitante</button>
    <button type="button" class="btn btn-texto btn-bloco" data-fechar>Cancelar</button>
  </div>
</div>

<div class="aviso-flutuante" id="toast" role="status"></div>
<canvas id="pCanvas" hidden></canvas>
<script>window.EBD_PORTARIA = <?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="assets/vendor/jsqr.min.js?v=<?= e($v) ?>"></script>
<script src="assets/ebd-portaria.js?v=<?= e($v) ?>"></script>
</body></html>
