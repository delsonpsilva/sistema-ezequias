<?php
/**
 * Guarda do modulo Escola Dominical (EBD) do Sistema Ezequias.
 *
 * A Escola Dominical so funciona quando a igreja ativa o modulo. A ativacao
 * cria o arquivo _ativo.php nesta pasta e marca a linha 'ebd' em tb_ez_modulo.
 * Este arquivo e consultado em toda pagina da Escola, pelo db.php.
 */

if (!function_exists('ebd_modulo_ativo')) {
    /** A Escola so abre quando a igreja ligou o modulo E a licenca esta valendo. */
    function ebd_modulo_ativo() {
        if (!is_file(__DIR__ . '/_ativo.php')) return false;
        $lic = dirname(__DIR__) . '/_ezequias/licenca.php';
        if (!is_file($lic)) return true;   // sistema antigo, sem licenciamento: nao prende ninguem
        require_once $lic;
        if (function_exists('ez_lic_renovar_sozinho')) @ez_lic_renovar_sozinho('escola');
        return ez_lic_liberada('escola');
    }
}

if (!function_exists('ebd_modulo_exigir')) {
    function ebd_modulo_exigir() {
        if (ebd_modulo_ativo()) return;
        http_response_code(403);
        // a pagina pode estar numa subpasta da Escola (api/, app/): acerta o caminho
        $aqui = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
        $pastaEscola = (basename($aqui) === basename(__DIR__)) ? '' : '../';
        $voltar = $pastaEscola . '../admin/';
        $icone = $pastaEscola . 'assets/icone-192.png';
        $liberar = $pastaEscola . '../_ezequias/painel-escola.php';

        $titulo = 'Escola Dominical não está liberada';
        $texto = 'Este módulo faz parte do sistema, mas ainda não foi liberado para esta igreja. '
               . 'Quem administra o sistema libera em <b>Administração &rsaquo; Escola Dominical</b>, '
               . 'com o serial recebido.';
        $lic = dirname(__DIR__) . '/_ezequias/licenca.php';
        if (is_file($lic)) {
            require_once $lic;
            $e = ez_lic_estado('escola');
            $recadoCentral = trim((string)@file_get_contents(dirname(__DIR__) . '/_ezequias/licenca-recado.txt'));
            if (in_array($e['situacao'], array('vencida', 'carencia'), true)) {
                $titulo = 'A licença da Escola Dominical venceu';
                $texto = htmlspecialchars($e['recado'], ENT_QUOTES, 'UTF-8');
            } elseif ($e['situacao'] === 'outro_endereco' || $e['situacao'] === 'invalida') {
                $titulo = 'A licença da Escola Dominical precisa ser refeita';
                $texto = htmlspecialchars($e['recado'], ENT_QUOTES, 'UTF-8');
            } elseif ($recadoCentral !== '') {
                $titulo = 'A Escola Dominical está fechada';
                $texto = htmlspecialchars($recadoCentral, ENT_QUOTES, 'UTF-8')
                       . ' Nada foi apagado: assim que a licença voltar, tudo volta como estava.';
            }
        }
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8">'
           . '<meta name="viewport" content="width=device-width,initial-scale=1">'
           . '<title>Escola Dominical</title><style>'
           . 'body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#eef2f6;'
           . 'display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}'
           . '.c{background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(30,69,94,.12);max-width:460px;'
           . 'padding:36px 32px;text-align:center}'
           . '.i{width:72px;height:72px;border-radius:50%;background:#1e455e;display:flex;align-items:center;'
           . 'justify-content:center;margin:0 auto 18px}'
           . '.i img{width:44px;height:44px}'
           . 'h1{font-size:21px;color:#1e455e;margin:0 0 10px}'
           . 'p{color:#5b6b78;line-height:1.55;margin:0 0 22px;font-size:15px}'
           . 'a{display:inline-block;background:#1e455e;color:#fff;text-decoration:none;padding:11px 24px;'
           . 'border-radius:9px;font-weight:600;margin:4px}'
           . 'a.fraco{background:#fff;color:#1e455e;border:1px solid #cbd5e1}'
           . '</style></head><body><div class="c">'
           . '<div class="i"><img src="' . $icone . '" alt=""></div>'
           . '<h1>' . $titulo . '</h1>'
           . '<p>' . $texto . '</p>'
           . '<a href="' . $liberar . '">Ir para a liberação</a>'
           . '<a class="fraco" href="' . $voltar . '">Voltar ao sistema</a>'
           . '</div></body></html>';
        exit;
    }
}
