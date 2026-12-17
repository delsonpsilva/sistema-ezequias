<?php
/**
 * Instalador do Sistema Ezequias
 * Cria o banco, grava a configuracao da igreja e o primeiro acesso.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
mysqli_report(MYSQLI_REPORT_OFF);
@set_time_limit(600);
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/_ezequias/nucleo.php';

$RAIZ = __DIR__;
$TRAVA = $RAIZ . '/instalado.php';
$instalado = is_file($TRAVA);
$erros = array();
$ok = false;
$relato = array();

/* ------------------------------------------------------------------ */
/* conferencia do ambiente                                            */
/* ------------------------------------------------------------------ */
$amb = array();
$amb[] = array('PHP 7.4 ou mais novo', version_compare(PHP_VERSION, '7.4', '>='), PHP_VERSION);
foreach (array('mysqli', 'mbstring', 'gd', 'json', 'zip') as $e)
    $amb[] = array("Extensão $e", extension_loaded($e), extension_loaded($e) ? 'presente' : 'ausente');
$amb[] = array('Pasta do site gravável', is_writable($RAIZ), is_writable($RAIZ) ? 'sim' : 'não');
$amb[] = array('Arquivos do banco', is_file("$RAIZ/banco/estrutura.sql"), is_file("$RAIZ/banco/estrutura.sql") ? 'encontrados' : 'faltando');
$ambOk = true;
foreach ($amb as $a) if (!$a[1] && strpos($a[0], 'zip') === false) $ambOk = false;

/* ------------------------------------------------------------------ */
/* execucao                                                            */
/* ------------------------------------------------------------------ */
function v($c, $p = '') { return isset($_POST[$c]) ? trim((string) $_POST[$c]) : $p; }

function roda_sql(mysqli $c, $arquivo, &$conta, array $g = null) {
    if (!is_file($arquivo)) return "arquivo não encontrado: " . basename($arquivo);
    $sql = file_get_contents($arquivo);
    // os dados que vao para dentro do banco tambem levam o nome desta igreja
    if ($g !== null) $sql = ez_aplicar($sql, $g);
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $cmd) {
        if ($cmd === '' || $cmd === ';') continue;
        if (!$c->query($cmd)) return $c->error . ' | em: ' . mb_substr($cmd, 0, 90);
        $conta++;
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$instalado) {

    $g = array(
        'nome'        => v('nome'),
        'nome_curto'  => v('nome_curto'),
        'sigla'       => v('sigla'),
        'cidade'      => v('cidade'),
        'uf'          => strtoupper(v('uf')),
        'cnpj'        => v('cnpj'),
        'endereco'    => v('endereco'),
        'cep'         => v('cep'),
        'email'       => v('email'),
        'telefone'    => v('telefone'),
        'host_sistema'=> preg_replace('#^https?://#', '', rtrim(v('host_sistema'), '/')),
        'host_ebd'    => preg_replace('#^https?://#', '', rtrim(v('host_ebd'), '/')),
        'cor'         => v('cor', '#1e3a8a'),
        'instalado_em'=> date('Y-m-d H:i:s'),
    );
    $db = array('host' => v('db_host', 'localhost'), 'nome' => v('db_nome'),
                'user' => v('db_user'), 'pass' => $_POST['db_pass'] ?? '');
    $adm = array('nome' => v('adm_nome'), 'email' => v('adm_email'),
                 'senha' => $_POST['adm_senha'] ?? '', 'senha2' => $_POST['adm_senha2'] ?? '');

    if ($g['nome'] === '')        $erros[] = 'Informe o nome completo da igreja.';
    if ($g['sigla'] === '')       $erros[] = 'Informe a sigla da igreja.';
    if ($g['cidade'] === '')      $erros[] = 'Informe a cidade.';
    if ($db['nome'] === '' || $db['user'] === '') $erros[] = 'Informe os dados do banco de dados.';
    if ($adm['nome'] === '' || $adm['email'] === '') $erros[] = 'Informe o nome e o e-mail do primeiro acesso.';
    if (strlen($adm['senha']) < 8) $erros[] = 'A senha do primeiro acesso precisa ter pelo menos 8 caracteres.';
    if ($adm['senha'] !== $adm['senha2']) $erros[] = 'As duas senhas digitadas não são iguais.';
    if (!filter_var($adm['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'O e-mail do primeiro acesso não parece válido.';

    if (!$erros) {
        $c = @new mysqli($db['host'], $db['user'], $db['pass']);
        if ($c->connect_errno) {
            $erros[] = 'Não consegui conectar no banco: ' . $c->connect_error;
        } else {
            if (!@$c->select_db($db['nome'])) {
                if (@$c->query('CREATE DATABASE `' . str_replace('`', '', $db['nome']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci')) {
                    $relato[] = 'Banco de dados "' . htmlspecialchars($db['nome']) . '" criado.';
                    $c->select_db($db['nome']);
                } else {
                    $erros[] = 'O banco "' . htmlspecialchars($db['nome']) . '" não existe e não consegui criar. Crie pelo painel da hospedagem e tente de novo.';
                }
            }
        }

        if (!$erros) {
            $c->set_charset('utf8mb4');
            $jaTem = $c->query("SHOW TABLES LIKE 'tb_membro'");
            if ($jaTem && $jaTem->num_rows > 0) {
                $erros[] = 'Esse banco já tem tabelas do sistema. Use um banco vazio, para não misturar dados de outra igreja.';
            }
        }

        if (!$erros) {
            $n = 0;
            $e1 = roda_sql($c, "$RAIZ/banco/estrutura.sql", $n);
            if ($e1) $erros[] = 'Erro ao criar as tabelas: ' . htmlspecialchars($e1);
            else {
                $relato[] = "Estrutura criada: $n tabelas.";
                $n2 = 0;
                $e2 = roda_sql($c, "$RAIZ/banco/padrao.sql", $n2, $g);
                if ($e2) $erros[] = 'Erro ao gravar o conteúdo padrão: ' . htmlspecialchars($e2);
                else $relato[] = "Conteúdo padrão gravado (níveis de acesso, caixas, códigos da tesouraria).";
            }
        }

        if (!$erros) {
            $segredo = ez_segredo();
            list($sha, $bcrypt) = ez_senha_par($adm['senha'], $segredo);
            $st = $c->prepare("INSERT INTO tb_usuario (usu_nome, usu_email, usu_senha, usu_hash, usu_congregacao, usu_status, usu_last_login, usu_create_time, usu_nivel, usu_foto) VALUES (?,?,?,?,0,1,NOW(),NOW(),1,'')");
            if (!$st) { $erros[] = 'Erro ao preparar o primeiro acesso: ' . $c->error; }
            else {
                $st->bind_param('ssss', $adm['nome'], $adm['email'], $sha, $bcrypt);
                if (!$st->execute()) $erros[] = 'Erro ao criar o primeiro acesso: ' . $st->error;
                else $relato[] = 'Primeiro acesso criado como Administrador.';
            }
        }

        if (!$erros) {
            $conf = "<?php\n/* Configuração desta instalação do Sistema Ezequias."
                  . "\n   Este arquivo é único desta igreja: nunca copie para outra instalação,"
                  . "\n   nunca envie por e-mail e nunca publique em lugar nenhum. */\n\n"
                  . "define('SERVER', " . var_export($db['host'], true) . ");\n"
                  . "define('USER', " . var_export($db['user'], true) . ");\n"
                  . "define('PASSWORD', " . var_export($db['pass'], true) . ");\n"
                  . "define('DBNAME', " . var_export($db['nome'], true) . ");\n"
                  . "define('SECURITY_HASH', " . var_export($segredo, true) . ");\n"
                  . "define('URL_SISTEMA', " . var_export($g['host_sistema'] ? 'https://' . $g['host_sistema'] : '', true) . ");\n";
            if (@file_put_contents("$RAIZ/conf.php", $conf) === false) $erros[] = 'Não consegui gravar o arquivo conf.php. Confira a permissão da pasta.';
            else { @chmod("$RAIZ/conf.php", 0640); ez_esquecer_cache("$RAIZ/conf.php"); $relato[] = 'Configuração gravada em conf.php.'; }
        }

        if (!$erros) {
            @mkdir("$RAIZ/_ezequias", 0755, true);
            $txt = "<?php\n// Dados desta igreja. Pode ser alterado pela tela de configuração.\nreturn " . var_export($g, true) . ";\n";
            @file_put_contents("$RAIZ/_ezequias/igreja.php", $txt);
            ez_esquecer_cache("$RAIZ/_ezequias/igreja.php");
            @mkdir("$RAIZ/.sessoes", 0770, true);
            @chmod("$RAIZ/.sessoes", 0770);
            $g['pasta_sessoes'] = $RAIZ . '/.sessoes';
            $trocados = ez_aplicar_na_pasta($RAIZ, $g);
            $relato[] = "Identidade da igreja aplicada em $trocados arquivos.";
        }

        if (!$erros && isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['logo']['tmp_name'];
            $inf = @getimagesize($tmp);
            if ($inf && in_array($inf[2], array(IMAGETYPE_PNG, IMAGETYPE_JPEG), true)) {
                foreach (array('_tema/img/logo-igreja.png', 'img/commom/logo.png', 'admin/img/logo.png') as $dest) {
                    @mkdir(dirname("$RAIZ/$dest"), 0755, true);
                    @copy($tmp, "$RAIZ/$dest");
                }
                $relato[] = 'Logo da igreja instalada.';
            } else {
                $relato[] = 'A logo enviada não é PNG nem JPG; mantive o espaço reservado.';
            }
        }

        if (!$erros && trim((string)($_POST['serial_escola'] ?? '')) !== '') {
            require_once "$RAIZ/_ezequias/escola-instalar.php";
            list($okSerial, $recadoSerial) = ez_lic_buscar($_POST['serial_escola']);
            $relato[] = 'Escola Dominical: ' . $recadoSerial;
            if ($okSerial) {
                list($okEscola, $relEscola) = ez_escola_ligar($c, $g);
                foreach ($relEscola as $x) $relato[] = 'Escola Dominical: ' . $x;
            } else {
                $relato[] = 'Você pode liberar a Escola depois, em Administração > Liberar a Escola Dominical.';
            }
        }

        if (!$erros) {
            @unlink("$RAIZ/_ezequias/banco-pronto.php");
            @file_put_contents("$RAIZ/_ezequias/versao.txt", EZ_VERSAO);
            @file_put_contents($TRAVA, "<?php\n// Instalado em " . date('d/m/Y H:i') . " - versão " . EZ_VERSAO . "\nreturn '" . EZ_VERSAO . "';\n");
            @rename("$RAIZ/instalar.php", "$RAIZ/instalar-concluido-" . date('Ymd-His') . ".php.txt");
            $ok = true;
        }
    }
}

/* banco criado antecipadamente pela ferramenta do servidor */
$bancoPronto = array();
$fbp = "$RAIZ/_ezequias/banco-pronto.php";
if (!$instalado && is_file($fbp)) { $bancoPronto = (array) require $fbp; }

$p = function ($c) { return htmlspecialchars((string) (isset($_POST[$c]) ? $_POST[$c] : ''), ENT_QUOTES, 'UTF-8'); };
?><!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalação do Sistema Ezequias</title>
<style>
  :root { --azul:#1e3a8a; --azul2:#2563eb; --cinza:#f1f5f9; --borda:#cbd5e1; --texto:#0f172a; }
  * { box-sizing:border-box; }
  body { margin:0; background:var(--cinza); color:var(--texto);
         font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif; }
  .capa { background:var(--azul); color:#fff; padding:30px 20px; text-align:center; }
  .capa h1 { margin:0 0 6px; font-size:26px; letter-spacing:.5px; }
  .capa p { margin:0; opacity:.85; font-size:15px; }
  .caixa { max-width:760px; margin:-18px auto 40px; background:#fff; border-radius:12px;
           box-shadow:0 8px 24px rgba(15,23,42,.10); padding:26px; }
  h2 { font-size:17px; margin:26px 0 12px; padding-bottom:8px; border-bottom:2px solid var(--cinza); color:var(--azul); }
  h2:first-child { margin-top:0; }
  label { display:block; font-size:13px; font-weight:600; margin:12px 0 4px; }
  input[type=text], input[type=password], input[type=email], input[type=file] {
    width:100%; padding:9px 11px; border:1px solid var(--borda); border-radius:7px; font-size:15px; background:#fff; }
  input:focus { outline:2px solid var(--azul2); outline-offset:1px; }
  .dupla { display:flex; gap:12px; flex-wrap:wrap; }
  .dupla > div { flex:1 1 200px; }
  .dica { font-size:12px; color:#64748b; margin-top:3px; }
  button { margin-top:22px; width:100%; padding:13px; background:var(--azul); color:#fff; border:0;
           border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; }
  button:hover { background:var(--azul2); }
  table.amb { width:100%; border-collapse:collapse; font-size:14px; }
  table.amb td { padding:6px 4px; border-bottom:1px solid var(--cinza); }
  .sim { color:#15803d; font-weight:600; } .nao { color:#b91c1c; font-weight:600; }
  .aviso { background:#fef2f2; border-left:4px solid #dc2626; padding:12px 14px; border-radius:6px; margin:14px 0; }
  .bom { background:#f0fdf4; border-left:4px solid #16a34a; padding:12px 14px; border-radius:6px; margin:14px 0; }
  .nota { background:#eff6ff; border-left:4px solid var(--azul2); padding:12px 14px; border-radius:6px; font-size:14px; }
  ul { margin:8px 0 0 18px; padding:0; } li { margin:3px 0; }
</style>
</head>
<body>
<div class="capa">
  <h1>Sistema Ezequias</h1>
  <p>Instalação da igreja &middot; versão <?= EZ_VERSAO ?></p>
</div>
<div class="caixa">

<?php if ($instalado): ?>
  <div class="bom"><b>Este sistema já está instalado.</b><br>
  Para instalar em outra igreja, use uma pasta e um banco de dados novos.</div>
  <p><a href="login">Ir para a entrada do sistema</a></p>

<?php elseif ($ok): ?>
  <div class="bom"><b>Instalação concluída.</b> O sistema está pronto para uso.</div>
  <h2>O que foi feito</h2>
  <ul><?php foreach ($relato as $r) echo '<li>' . $r . '</li>'; ?></ul>
  <h2>Antes de começar</h2>
  <div class="nota">
    O instalador se desativou sozinho. Guarde a senha do primeiro acesso num lugar seguro:
    ela é a única que existe no sistema agora.<br><br>
    Depois de entrar, cadastre as congregações, os usuários de cada setor e envie a logo
    e as assinaturas que aparecem nas cartas e certificados.
  </div>
  <p style="margin-top:18px"><a href="login"><b>Entrar no sistema</b></a></p>

<?php else: ?>

  <?php if ($erros): ?>
    <div class="aviso"><b>Não deu para instalar ainda:</b>
      <ul><?php foreach ($erros as $e) echo '<li>' . $e . '</li>'; ?></ul>
    </div>
  <?php endif; ?>

  <h2>1. Conferência do servidor</h2>
  <table class="amb">
    <?php foreach ($amb as $a): ?>
      <tr><td><?= $a[0] ?></td>
          <td style="text-align:right"><span class="<?= $a[1] ? 'sim' : 'nao' ?>"><?= $a[1] ? '✓' : '✗' ?> <?= htmlspecialchars($a[2]) ?></span></td></tr>
    <?php endforeach; ?>
  </table>
  <?php if (!$ambOk): ?>
    <div class="aviso">O servidor não atende a algum requisito acima. Resolva antes de continuar.</div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" autocomplete="off">
    <h2>2. Banco de dados</h2>
    <div class="dupla">
      <div><label>Servidor</label><input type="text" name="db_host" value="<?= $p('db_host') ?: htmlspecialchars($bancoPronto['host'] ?? 'localhost') ?>"></div>
      <div><label>Nome do banco</label><input type="text" name="db_nome" value="<?= $p('db_nome') ?: htmlspecialchars($bancoPronto['nome'] ?? '') ?>" required></div>
    </div>
    <div class="dupla">
      <div><label>Usuário</label><input type="text" name="db_user" value="<?= $p('db_user') ?: htmlspecialchars($bancoPronto['user'] ?? '') ?>" required></div>
      <div><label>Senha</label><input type="password" name="db_pass" value="<?= htmlspecialchars($bancoPronto['pass'] ?? '') ?>"></div>
    </div>
    <div class="dica"><?= $bancoPronto ? 'O banco já foi criado no servidor e os campos vieram preenchidos — é só seguir.' : 'Use um banco vazio, só desta igreja. Se ele ainda não existir, o instalador tenta criar.' ?></div>

    <h2>3. A igreja</h2>
    <label>Nome completo</label>
    <input type="text" name="nome" value="<?= $p('nome') ?>" placeholder="Igreja Evangélica Assembleia de Deus em ..." required>
    <div class="dica">É o nome que aparece nos relatórios, cartas e certificados.</div>
    <div class="dupla">
      <div><label>Nome curto</label><input type="text" name="nome_curto" value="<?= $p('nome_curto') ?>" placeholder="Assembleia de Deus em ..."></div>
      <div><label>Sigla</label><input type="text" name="sigla" value="<?= $p('sigla') ?>" placeholder="IEADESC" required></div>
    </div>
    <div class="dupla">
      <div><label>Cidade</label><input type="text" name="cidade" value="<?= $p('cidade') ?>" required></div>
      <div style="flex:0 0 90px"><label>Estado</label><input type="text" name="uf" maxlength="2" value="<?= $p('uf') ?>" placeholder="PI"></div>
    </div>
    <div class="dupla">
      <div><label>CNPJ</label><input type="text" name="cnpj" value="<?= $p('cnpj') ?>"></div>
      <div><label>CEP</label><input type="text" name="cep" value="<?= $p('cep') ?>"></div>
    </div>
    <label>Endereço</label><input type="text" name="endereco" value="<?= $p('endereco') ?>" placeholder="Rua ..., nº ..., Centro">
    <div class="dupla">
      <div><label>E-mail da igreja</label><input type="email" name="email" value="<?= $p('email') ?>"></div>
      <div><label>Telefone</label><input type="text" name="telefone" value="<?= $p('telefone') ?>"></div>
    </div>
    <div class="dupla">
      <div><label>Endereço do sistema na internet</label><input type="text" name="host_sistema" value="<?= $p('host_sistema') ?>" placeholder="sistema.suaigreja.com.br"></div>
      <div><label>Endereço da EBD (se houver)</label><input type="text" name="host_ebd" value="<?= $p('host_ebd') ?>" placeholder="ebd.suaigreja.com.br"></div>
    </div>
    <label>Logo da igreja (PNG ou JPG)</label>
    <input type="file" name="logo" accept="image/png,image/jpeg">
    <div class="dica">Opcional agora: dá para enviar depois, pela tela de configuração.</div>

    <h2>4. Primeiro acesso</h2>
    <div class="dica" style="margin-bottom:6px">Este será o acesso do pastor-presidente, que enxerga todo o sistema e cria os demais usuários.</div>
    <div class="dupla">
      <div><label>Nome</label><input type="text" name="adm_nome" value="<?= $p('adm_nome') ?>" required></div>
      <div><label>E-mail (usado para entrar)</label><input type="email" name="adm_email" value="<?= $p('adm_email') ?>" required></div>
    </div>
    <div class="dupla">
      <div><label>Senha</label><input type="password" name="adm_senha" required></div>
      <div><label>Repita a senha</label><input type="password" name="adm_senha2" required></div>
    </div>
    <div class="dica">Mínimo de 8 caracteres. Anote num lugar seguro: não há outra forma de entrar depois.</div>

<?php if (is_file("$RAIZ/escola/index.php")): ?>
    <h2>5. Escola Dominical (opcional)</h2>
    <div class="dica" style="margin-bottom:6px">A Escola Dominical é um módulo à parte: chamada pelo celular,
      alunos ligados ao cadastro de membros, oferta de cada domingo caindo no caixa da EBD, matrícula por trimestre,
      crachás, certificados e relatórios de frequência. Ela já vem instalada, mas só abre com o serial de liberação.</div>
    <label>Serial de liberação</label>
    <input type="text" name="serial_escola" value="<?= $p('serial_escola') ?>" placeholder="ESC-AB12-CD34-EF56"
           autocomplete="off" autocapitalize="characters" spellcheck="false">
    <div class="dica">Deixe em branco se ainda não tem. Dá para liberar depois, em
      <b>Administração &rsaquo; Liberar a Escola Dominical</b>, sem reinstalar nada.</div>
<?php endif; ?>

    <button type="submit">Instalar o sistema</button>
  </form>
<?php endif; ?>
</div>
</body>
</html>
