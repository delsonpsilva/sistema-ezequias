<?php require_once __DIR__ . '/_tema/chave.php'; if (!tema_ativo()) { include __DIR__ . '/login_antigo.php'; return; } ?>
<?php
session_start(); if (isset($_SESSION["nivelUsuario"])) { header("Location: /verificaLogin"); exit; }
$tipoAlert = (isset($_GET['type']) && $_GET['type'] == 1) ? 'aviso' : 'erro';
$logo = '/_tema/img/logo-igreja.png';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Entrar · @@SIGLA@@</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e1b4b">
  <link rel="shortcut icon" href="img/favicon.png">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="apple-touch-icon" href="/_tema/img/app-192.png">
  <script src="/_tema/app.js" defer></script>
  <link rel="stylesheet" href="fa/css/font-awesome.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <style>
    *{box-sizing:border-box}
    html,body{margin:0;min-height:100%}
    body{font-family:'Plus Jakarta Sans',system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;background:#f1f5f9;color:#0f172a;-webkit-font-smoothing:antialiased}
    .tela{min-height:100vh;display:grid;grid-template-columns:1.1fr 1fr}
    .lado{position:relative;overflow:hidden;color:#fff;padding:48px 56px;display:flex;flex-direction:column;justify-content:space-between;
      background:radial-gradient(circle at 15% 20%,#6366f1 0,transparent 45%),radial-gradient(circle at 85% 80%,#db2777 0,transparent 40%),linear-gradient(135deg,#1e1b4b 0%,#312e81 55%,#4c1d95 100%)}
    .lado:before{content:"";position:absolute;width:520px;height:520px;border-radius:50%;border:1px solid rgba(255,255,255,.12);right:-180px;top:-160px}
    .lado:after{content:"";position:absolute;width:380px;height:380px;border-radius:50%;border:1px solid rgba(255,255,255,.1);left:-140px;bottom:-140px}
    .lado>*{position:relative;z-index:1}
    .marca{display:flex;align-items:center;gap:14px}
    .marca img{width:56px;height:56px;border-radius:50%;background:#fff;padding:3px;object-fit:contain}
    .marca b{font-size:20px;letter-spacing:.06em;font-weight:800}
    .marca small{display:block;font-size:12.5px;opacity:.8;font-weight:500;letter-spacing:0}
    .frase h1{font-size:40px;line-height:1.12;margin:0 0 14px;font-weight:800;letter-spacing:-.02em}
    .frase p{margin:0;font-size:16px;opacity:.85;max-width:460px;line-height:1.6}
    .setores{display:flex;flex-wrap:wrap;gap:10px;margin-top:28px}
    .setores span{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);font-size:13px;font-weight:600}
    .rodape{font-size:12.5px;opacity:.7}
    .form-lado{display:flex;align-items:center;justify-content:center;padding:40px 24px;background:#fff}
    .caixa{width:100%;max-width:400px}
    .caixa .so-mobile{display:none}
    .caixa h2{font-size:28px;margin:0 0 6px;font-weight:800;letter-spacing:-.02em}
    .caixa .sub{color:#64748b;margin:0 0 28px;font-size:15px}
    label{display:block;font-size:13px;font-weight:700;color:#334155;margin:0 0 8px}
    .campo{position:relative;margin-bottom:18px}
    .campo i{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:16px}
    .campo input{width:100%;height:52px;border-radius:14px;border:1.5px solid #e2e8f0;background:#f8fafc;padding:0 46px 0 44px;font:inherit;font-size:15px;color:#0f172a;outline:none;transition:border-color .15s,box-shadow .15s,background .15s}
    .campo input:focus{border-color:#4f46e5;background:#fff;box-shadow:0 0 0 4px rgba(79,70,229,.14)}
    .olho{position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;width:38px;height:38px;border-radius:10px;color:#94a3b8;cursor:pointer}
    .olho:hover{background:#eef2ff;color:#4f46e5}
    .linha{display:flex;justify-content:flex-end;margin:-6px 0 22px}
    .linha a{color:#4f46e5;font-weight:700;font-size:13.5px;text-decoration:none}
    .linha a:hover{text-decoration:underline}
    button.entrar{width:100%;height:54px;border:0;border-radius:14px;font:inherit;font-size:16px;font-weight:800;color:#fff;cursor:pointer;
      background:linear-gradient(135deg,#4f46e5,#7c3aed);box-shadow:0 12px 26px rgba(79,70,229,.35);transition:transform .1s,box-shadow .15s,filter .15s}
    button.entrar:hover{filter:brightness(1.07);box-shadow:0 16px 32px rgba(79,70,229,.42)}
    button.entrar:active{transform:scale(.99)}
    .msg{border-radius:14px;padding:13px 16px;font-size:14px;font-weight:600;margin-bottom:22px;display:flex;gap:10px;align-items:flex-start}
    .msg.erro{background:#fef2f2;color:#991b1b}
    .msg.aviso{background:#fffbeb;color:#92400e}
    .seguro{margin-top:26px;text-align:center;color:#94a3b8;font-size:12.5px}
    @media (max-width:900px){
      .tela{grid-template-columns:1fr}
      .lado{display:none}
      .form-lado{min-height:100vh;align-items:flex-start;padding-top:48px;background:linear-gradient(180deg,#eef2ff 0,#fff 260px)}
      .caixa .so-mobile{display:flex;align-items:center;gap:12px;margin-bottom:28px}
      .caixa .so-mobile img{width:52px;height:52px;border-radius:50%;background:#fff;padding:3px;box-shadow:0 6px 16px rgba(15,23,42,.12)}
      .caixa .so-mobile b{font-size:18px;letter-spacing:.05em}
      .caixa .so-mobile small{display:block;color:#64748b;font-size:12px}
    }
  </style>
  <?php @include_once("analytics.php"); ?>
</head>
<body>
  <div class="tela">
    <div class="lado">
      <div class="marca">
        <img src="<?= $logo ?>" alt="" onerror="this.style.display='none'">
        <div><b>@@SIGLA@@</b><small>@@IGREJA_NOME_CURTO@@</small></div>
      </div>
      <div class="frase">
        <h1>Sistema de gestão da igreja</h1>
        <p>Cada setor com o seu painel. Entre com o seu e-mail e senha para acessar a sua área.</p>
        <div class="setores">
          <span><i class="fa fa-id-card-o"></i> Secretaria</span>
          <span><i class="fa fa-money"></i> Tesouraria</span>
          <span><i class="fa fa-globe"></i> Missões</span>
          <span><i class="fa fa-book"></i> Escola Dominical</span>
          <span><i class="fa fa-institution"></i> Administração</span>
        </div>
      </div>
      <div class="rodape">&copy; <?= date('Y') ?> @@SIGLA@@ · Igreja Evangélica Assembleia de Deus</div>
    </div>

    <div class="form-lado">
      <div class="caixa">
        <div class="so-mobile">
          <img src="<?= $logo ?>" alt="" onerror="this.style.display='none'">
          <div><b>@@SIGLA@@</b><small>@@CIDADE@@</small></div>
        </div>
        <h2>Bem-vindo de volta</h2>
        <p class="sub">Entre para acessar o painel do seu setor.</p>

        <?php if (isset($_GET['msg'])) { ?>
          <div class="msg <?= $tipoAlert ?>"><i class="fa <?= $tipoAlert === 'aviso' ? 'fa-exclamation-triangle' : 'fa-times-circle' ?>" style="margin-top:2px"></i>
            <span><?= str_replace(array("&lt;br&gt;", "&lt;br /&gt;", "&lt;b&gt;", "&lt;/b&gt;"), array("<br>", "<br>", "<b>", "</b>"), htmlspecialchars(base64_decode($_GET["msg"]), ENT_QUOTES, "UTF-8")) ?></span></div>
        <?php } ?>

        <form action="verificaLogin" method="POST" autocomplete="on">
          <label for="user">E-mail</label>
          <div class="campo">
            <i class="fa fa-envelope-o"></i>
            <input type="text" name="user" id="user" required placeholder="seuemail@exemplo.com" autocomplete="username" autofocus>
          </div>
          <label for="senha">Senha</label>
          <div class="campo">
            <i class="fa fa-lock"></i>
            <input type="password" name="senha" id="senha" required placeholder="Sua senha" autocomplete="current-password">
            <button type="button" class="olho" aria-label="Mostrar senha" onclick="var s=document.getElementById('senha');var v=s.type==='password';s.type=v?'text':'password';this.firstElementChild.className=v?'fa fa-eye-slash':'fa fa-eye';"><i class="fa fa-eye"></i></button>
          </div>
          <div class="linha"><a href="esqueci-senha">Esqueceu sua senha?</a></div>
          <button type="submit" class="entrar">Entrar <i class="fa fa-arrow-right" style="margin-left:6px"></i></button>
        </form>
        <a href="#" class="app-instalar" style="display:none;margin-top:16px;text-align:center;color:#4f46e5;font-weight:700;text-decoration:none"><i class="fa fa-download"></i> Instalar o sistema neste computador / celular</a>
        <div class="seguro"><i class="fa fa-lock"></i> Acesso restrito aos obreiros e servidores autorizados</div>
      </div>
    </div>
  </div>
</body>
</html>
