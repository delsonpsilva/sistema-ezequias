<?php
/**
 * CHAMADA DA EBD - Etapa 2 (setembro/2026)
 * Tela única para professor (celular, domingo) e equipe (lançamento
 * retroativo, correção e auditoria). Regras em app/chamada_regras.php.
 *
 * Endereços aceitos (os mesmos de antes):
 *   chamada.php                      -> professor: a própria classe, hoje
 *   chamada.php?id=565&data=2026-09-13
 *   chamada.php?id=565&data=...&auditoria=true  -> equipe corrigindo chamada finalizada
 */
require_once __DIR__ . '/app/chamada_regras.php';
require_once __DIR__ . '/app/extras.php';
ebd_exigir_login();

$u = eu();
$ehProfessor = $u['nivel'] === 'PROFESSOR';

// Classe e data -------------------------------------------------------
$classeId = (int)($_GET['id'] ?? 0);
if ($ehProfessor && $u['classe_id'] > 0) $classeId = $u['classe_id'];      // professor: sempre a própria classe
if (!$classeId) $classeId = $u['classe_id'];

$data = (string)($_GET['data'] ?? '');
if ($ehProfessor || !ebd_data_valida($data)) {
    // professor sempre no dia; equipe sem data escolhida cai no último domingo
    $data = $ehProfessor ? ebd_hoje() : ebd_ultimo_domingo();
}
$correcao = !$ehProfessor && !empty($_GET['auditoria']);

$classes = $ehProfessor ? [] : ebd_classes_visiveis();

// Equipe sem classe escolhida: tela de escolha
if (!$classeId) {
    if ($ehProfessor) ebd_tela_aviso('Classe não definida', 'Seu usuário ainda não tem uma classe vinculada. Fale com a secretaria.', '🏷️');
    ui_inicio('Lançar chamada', ['body' => 'com-nav']);
    ?>
    <header class="topo"><a class="topo-voltar" href="<?= e(ebd_link_inicio()) ?>" aria-label="Voltar">‹</a>
      <div class="topo-titulo"><small>Escola Bíblica Dominical</small><strong>Lançar chamada</strong></div></header>
    <main class="conteudo">
      <section class="cartao"><h2 class="cartao-titulo">Escolha a classe e o domingo</h2>
      <?php include __DIR__ . '/app/parcial_seletor_chamada.php'; ?></section>
      <p class="dica">Para lançar um domingo que ficou sem chamada, escolha a data passada. Os professores continuam bloqueados fora do domingo.</p>
    </main>
    <?php
    ui_nav('chamada');
    ui_fim();
    exit;
}

$regra = chamada_regras($classeId, $data, $correcao);
if (!$regra['ok']) {
    ebd_tela_aviso($regra['titulo'], $regra['erro'], '🔒', $ehProfessor ? 'Próximo domingo: ' . ebd_data_br(ebd_proximo_domingo()) : null);
}
$classe     = $regra['classe'];
$finalizada = $regra['finalizada'];
$editavel   = $regra['editavel'];
$retroativo = !$ehProfessor && $data !== ebd_hoje();

// Dados ------------------------------------------------------------------
$resumo = db_one('SELECT professor_nome, visitantes, oferta_total FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1',
    [$classeId, $data]);
$professorSugerido = trim((string)($resumo['professor_nome'] ?? ''));
$professorEscala = escala_professor($classeId, $data);
if ($professorSugerido === '') $professorSugerido = $professorEscala;   // ninguém informou ainda: usa a escala
$professoresRecentes = array_column(db_all(
    "SELECT professor_nome, MAX(data_aula) ult FROM resumo_classe
     WHERE classe_id=? AND professor_nome IS NOT NULL AND professor_nome<>'' GROUP BY professor_nome ORDER BY ult DESC LIMIT 8", [$classeId]), 'professor_nome');

$trimestre = (int)ceil((int)date('n', strtotime($data)) / 3);
$ano = (int)date('Y', strtotime($data));

// Segurança na virada de trimestre: se a classe ainda não tem matrículas no
// trimestre desta data, usa a lista do trimestre anterior mais recente (e avisa).
$triUsado = null;
if (!db_val('SELECT COUNT(*) FROM matriculas_trimestrais WHERE classe_id=? AND ano=? AND trimestre=?', [$classeId, $ano, $trimestre], 0)) {
    $ant = db_one('SELECT ano, trimestre FROM matriculas_trimestrais WHERE classe_id=? AND (ano*10+trimestre) < ?
                   ORDER BY ano DESC, trimestre DESC LIMIT 1', [$classeId, $ano * 10 + $trimestre]);
    if ($ant) { $triUsado = [$trimestre, $ano]; $ano = (int)$ant['ano']; $trimestre = (int)$ant['trimestre']; }
}

// Matriculados no trimestre + quem já tem registro nesse dia (para auditoria não esconder ninguém)
$alunos = db_all(
    "SELECT a.id, a.nome_aluno,
            COALESCE(rp.presente,0) presente, COALESCE(rp.tem_biblia,0) tem_biblia,
            COALESCE(rp.tem_revista,0) tem_revista, COALESCE(rp.chegou_cedo,0) chegou_cedo,
            COALESCE(rp.tem_harpa,0) tem_harpa, rp.hora_chegada,
            (m.aluno_id IS NULL) AS fora_matricula
     FROM alunos a
     LEFT JOIN matriculas_trimestrais m ON m.aluno_id=a.id AND m.classe_id=? AND m.ano=? AND m.trimestre=?
     LEFT JOIN registros_presenca rp ON rp.aluno_id=a.id AND rp.classe_id=? AND rp.data_aula=?
     WHERE (m.aluno_id IS NOT NULL AND a.status='ATIVO') OR rp.aluno_id IS NOT NULL
     ORDER BY a.nome_aluno", [$classeId, $ano, $trimestre, $classeId, $data]);

// Aniversariantes da semana do domingo (de segunda anterior até o sábado seguinte)
$anivSemana = [];
foreach (db_all('SELECT id, data_nascimento FROM alunos WHERE data_nascimento IS NOT NULL AND id IN (' . (implode(',', array_map(fn($a) => (int)$a['id'], $alunos)) ?: '0') . ')') as $an) {
    $prox = aniv_proximo($an['data_nascimento'], date('Y-m-d', strtotime("$data -6 days")));
    if ($prox <= date('Y-m-d', strtotime("$data +6 days"))) $anivSemana[(int)$an['id']] = $prox;
}
$visitantesNomes = visitantes_do_dia($classeId, $data);

$totPresentes = 0; $totBiblia = 0; $totRevista = 0;
foreach ($alunos as $a) { if ($a['presente']) { $totPresentes++; $totBiblia += (int)$a['tem_biblia']; $totRevista += (int)$a['tem_revista']; } }

$config = [
    'classe_id'  => $classeId,
    'data_aula'  => $data,
    'api'        => 'api/chamada_autosave.php',
    'editavel'   => $editavel,
    'professor'  => $ehProfessor,
    'voltar'     => ebd_link_inicio(),
    'depois'     => $ehProfessor ? 'minha_classe.php' : ('chamada.php?id=' . $classeId . '&data=' . $data),
];

ui_inicio('Chamada ' . $classe['nome_classe'], ['body' => 'pg-chamada' . ($editavel ? '' : ' somente-leitura') . ($ehProfessor ? '' : ' com-lateral')]);
?>
<header class="topo">
  <a class="topo-voltar" href="<?= e($config['voltar']) ?>" aria-label="Voltar">‹</a>
  <div class="topo-titulo">
    <small><?= e($classe['nome_congregacao'] ?? 'EBD') ?></small>
    <strong><?= e($classe['nome_classe']) ?></strong>
  </div>
  <span class="topo-status" id="status" data-estado="ok">Salvo</span>
</header>

<main class="conteudo">

  <?php if (!$ehProfessor): ?>
  <details class="cartao seletor" <?= $retroativo ? '' : 'open' ?>>
    <summary><span class="com-ic"><?= ui_icone('calendario') ?><?= e(ucfirst(ebd_dia_semana($data))) ?>, <?= e(ebd_data_br($data)) ?></span><em>trocar classe ou data</em></summary>
    <?php include __DIR__ . '/app/parcial_seletor_chamada.php'; ?>
  </details>
  <?php else: ?>
  <div class="data-aula com-ic"><?= ui_icone('calendario') ?><?= e(ucfirst(ebd_dia_semana($data))) ?>, <?= e(ebd_data_br($data)) ?></div>
  <?php endif; ?>

  <?php $licao = licao_do_dia($classeId, $data); if ($licao): ?>
  <details class="cartao licao-card"><summary><span class="lc-ic">📖</span><span><small>Lição do dia</small><b><?= e(licao_rotulo($licao)) ?></b></span></summary>
    <?php if ($licao['texto_aureo']): ?><p><b>Texto áureo:</b> <?= e($licao['texto_aureo']) ?></p><?php endif; ?>
    <?php if ($licao['verdade_pratica']): ?><p><b>Verdade prática:</b> <?= e($licao['verdade_pratica']) ?></p><?php endif; ?>
    <?php if ($licao['leitura']): ?><p><b>Leitura em classe:</b> <?= e($licao['leitura']) ?></p><?php endif; ?>
  </details>
  <?php endif; ?>

  <?php if ($retroativo && $editavel && !$finalizada): ?>
  <div class="faixa faixa-alerta"><strong>Lançamento retroativo</strong> — tudo será gravado no dia <?= e(ebd_data_br($data)) ?>.</div>
  <?php endif; ?>

  <?php if ($finalizada && !$editavel): ?>
  <div class="faixa faixa-ok">
    <strong>Chamada finalizada</strong> em <?= e(date('d/m/Y \à\s H:i', strtotime($finalizada['created_at'] ?? $data))) ?>
    <?= !empty($finalizada['usuario_nome']) ? ' por ' . e($finalizada['usuario_nome']) : '' ?>.
    <a class="btn btn-claro btn-mini" href="chamada.php?id=<?= $classeId ?>&data=<?= e($data) ?>&auditoria=1">Corrigir esta chamada</a>
  </div>
  <?php elseif ($finalizada && $correcao): ?>
  <div class="faixa faixa-alerta"><strong>Modo correção</strong> — esta chamada já tinha sido finalizada. As alterações ficam registradas no histórico.</div>
  <?php endif; ?>

  <?php if ($triUsado): ?>
  <div class="faixa faixa-alerta">As matrículas do <?= $triUsado[0] ?>º trimestre de <?= $triUsado[1] ?> ainda não foram feitas. Mostrando a lista do <?= $trimestre ?>º trimestre de <?= $ano ?>.</div>
  <?php endif; ?>

  <div class="ch-grade">
  <div class="ch-lado">
  <section class="placar" aria-live="polite">
    <div class="placar-principal">
      <div><b id="nPresentes"><?= $totPresentes ?></b><span> de <?= count($alunos) ?> presentes</span></div>
      <div class="barra"><i id="barra" style="width:<?= count($alunos) ? round($totPresentes / count($alunos) * 100) : 0 ?>%"></i></div>
    </div>
    <div class="placar-mini"><b id="nBiblia"><?= $totBiblia ?></b><span>Bíblias</span></div>
    <div class="placar-mini"><b id="nRevista"><?= $totRevista ?></b><span>Revistas</span></div>
  </section>

  <section class="cartao">
    <h2 class="cartao-titulo">Dados da aula</h2>
    <label class="campo">
      <span>Professor(a) da aula</span>
      <input id="professor_nome" list="profs" value="<?= e($professorSugerido) ?>" placeholder="Nome de quem ministrou" autocomplete="off" <?= $editavel ? '' : 'disabled' ?>>
      <datalist id="profs"><?php foreach ($professoresRecentes as $p): ?><option value="<?= e($p) ?>"><?php endforeach; ?></datalist>
      <?php if ($professorEscala !== ''): ?><small class="sub">Na escala: <b><?= e($professorEscala) ?></b>. Se foi outra pessoa, troque o nome aqui.</small><?php endif; ?>
    </label>
    <div class="grade2">
      <div class="campo">
        <span>Visitantes</span>
        <div class="contador">
          <button type="button" data-passo="-1" aria-label="Menos um visitante" <?= $editavel ? '' : 'disabled' ?>>−</button>
          <input id="visitantes" type="number" inputmode="numeric" min="0" value="<?= (int)($resumo['visitantes'] ?? 0) ?>" <?= $editavel ? '' : 'disabled' ?>>
          <button type="button" data-passo="1" aria-label="Mais um visitante" <?= $editavel ? '' : 'disabled' ?>>+</button>
        </div>
      </div>
      <label class="campo">
        <span>Oferta da classe (R$)</span>
        <input id="oferta_total" inputmode="decimal" placeholder="0,00"
               value="<?= e(number_format((float)($resumo['oferta_total'] ?? 0), 2, ',', '')) ?>" <?= $editavel ? '' : 'disabled' ?>>
      </label>
    </div>
    <div class="visitantes-nomes">
      <ul id="listaVisitantes">
        <?php foreach ($visitantesNomes as $v): ?>
          <li data-id="<?= (int)$v['id'] ?>"><span>🙋 <?= e($v['nome']) ?><?= $v['telefone'] ? ' <small>' . e($v['telefone']) . '</small>' : '' ?></span>
            <?php if ($editavel && !$v['aluno_id']): ?><button type="button" class="link-mini" data-del-visitante="<?= (int)$v['id'] ?>">tirar</button><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($editavel): ?>
      <details class="novo-visitante"><summary class="btn btn-claro btn-mini">+ Registrar visitante com nome</summary>
        <div class="nv-form">
          <input id="vNome" placeholder="Nome do visitante" autocomplete="off">
          <input id="vTel" type="tel" inputmode="tel" placeholder="WhatsApp (opcional)">
          <input id="vConv" placeholder="Quem convidou (opcional)" autocomplete="off">
          <button type="button" class="btn btn-primario btn-mini" id="vSalvar">Salvar visitante</button>
        </div></details>
      <?php endif; ?>
    </div>
  </section>

  </div>
  <div class="ch-lista">
  <section class="lista-cab">
    <input id="busca" type="search" placeholder="Buscar aluno…" autocomplete="off">
    <?php if ($editavel && $alunos): ?><button type="button" class="btn btn-claro btn-mini" id="todosPresentes">Todos presentes</button><?php endif; ?>
  </section>

  <?php if (!$alunos): ?>
    <div class="vazio">Nenhum aluno matriculado nesta classe no <?= $trimestre ?>º trimestre de <?= $ano ?>.
      <?php if (!$ehProfessor): ?><br><a href="turmas.php?classe=<?= $classeId ?>">Abrir turmas</a><?php endif; ?></div>
  <?php endif; ?>

  <ul class="alunos" id="alunos">
  <?php foreach ($alunos as $a):
      $iniciais = implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($a['nome_aluno'])), 0, 2))); ?>
    <li class="aluno<?= $a['presente'] ? ' presente' : '' ?>" data-aluno="<?= (int)$a['id'] ?>" data-nome="<?= e(mb_strtolower($a['nome_aluno'])) ?>">
      <button type="button" class="aluno-linha" aria-pressed="<?= $a['presente'] ? 'true' : 'false' ?>" <?= $editavel ? '' : 'disabled' ?>>
        <span class="avatar"><?= e(mb_strtoupper($iniciais)) ?></span>
        <span class="aluno-nome"><?= e($a['nome_aluno']) ?><?= isset($anivSemana[(int)$a['id']]) ? '<small class="aniv">🎂 aniversário ' . e(date('d/m', strtotime($anivSemana[(int)$a['id']]))) . '</small>' : '' ?><?= $a['fora_matricula'] ? '<small>fora da matrícula do trimestre</small>' : '' ?><small class="hora-chegada"<?= $a['hora_chegada'] && $a['presente'] ? '' : ' hidden' ?>>🚪 chegou às <b><?= e(substr((string)$a['hora_chegada'], 0, 5)) ?></b></small></span>
        <span class="marca" aria-hidden="true"></span>
      </button>
      <div class="extras">
        <button type="button" class="chip<?= $a['tem_biblia'] ? ' on' : '' ?>" data-campo="tem_biblia" <?= $editavel ? '' : 'disabled' ?>>📖 Bíblia</button>
        <button type="button" class="chip<?= $a['tem_revista'] ? ' on' : '' ?>" data-campo="tem_revista" <?= $editavel ? '' : 'disabled' ?>>📘 Revista</button>
        <button type="button" class="chip<?= $a['tem_harpa'] ? ' on' : '' ?>" data-campo="tem_harpa" <?= $editavel ? '' : 'disabled' ?>>🎵 Harpa</button>
        <button type="button" class="chip<?= $a['chegou_cedo'] ? ' on' : '' ?>" data-campo="chegou_cedo" <?= $editavel ? '' : 'disabled' ?>>⏰ Cedo</button>
      </div>
    </li>
  <?php endforeach; ?>
  </ul>
  </div>
  </div>
</main>

<?php if ($editavel): ?>
<footer class="rodape-acao">
  <button type="button" class="btn btn-claro" id="btnSync" hidden>Enviar pendências</button>
  <button type="button" class="btn btn-primario btn-bloco" id="btnFinalizar">Finalizar chamada</button>
</footer>

<div class="folha" id="folha" hidden>
  <div class="folha-fundo" data-fechar></div>
  <div class="folha-caixa" role="dialog" aria-modal="true" aria-labelledby="folhaTitulo">
    <h2 id="folhaTitulo">Conferir e finalizar</h2>
    <p class="folha-sub"><?= e($classe['nome_classe']) ?> · <?= e(ebd_data_br($data)) ?></p>
    <dl class="conferencia" id="conferencia"></dl>
    <label class="campo"><span>Observação (opcional)</span><textarea id="observacao" rows="2" maxlength="500"></textarea></label>
    <button type="button" class="btn btn-primario btn-bloco" id="btnConfirmar">Confirmar e finalizar</button>
    <button type="button" class="btn btn-texto btn-bloco" data-fechar>Voltar e revisar</button>
  </div>
</div>
<?php endif; ?>

<div class="aviso-flutuante" id="toast" role="status"></div>
<script>window.EBD_CHAMADA = <?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<?php if (!$ehProfessor) ui_nav('chamada', false); ui_fim(['assets/ebd-chamada.js']); ?>
