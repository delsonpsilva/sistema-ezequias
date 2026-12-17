<?php
/**
 * O que o sistema da igreja precisa saber sobre a Escola Dominical.
 *
 * A Escola Dominical e um modulo do Sistema Ezequias que mora na pasta escola/.
 * Quando a igreja ativa o modulo, aparece o atalho no sistema e a ficha do membro
 * passa a mostrar a vida dele na Escola. Enquanto nao e ativada, nada disso existe
 * e o sistema funciona exatamente como antes.
 */

if (!defined('EZ_ESCOLA_DIR')) define('EZ_ESCOLA_DIR', dirname(__DIR__) . '/escola');

if (!function_exists('ez_escola_ativa')) {
    function ez_escola_ativa() {
        return is_file(EZ_ESCOLA_DIR . '/_ativo.php');
    }
}

if (!function_exists('ez_escola_endereco')) {
    /** Endereco da Escola Dominical a partir de qualquer pagina do sistema. */
    function ez_escola_endereco($de_dentro_de_pasta = false) {
        return ($de_dentro_de_pasta ? '../' : '') . 'escola/entrar.php';
    }
}

if (!function_exists('ez_escola_ponte')) {
    /**
     * Chama uma ponte da Escola Dominical por include, sem sair para a internet.
     * @return array|null array($codigo, $resposta) ou null quando nao da para chamar
     */
    function ez_escola_ponte($arquivo, array $dados) {
        $caminho = EZ_ESCOLA_DIR . '/' . $arquivo;
        if (!ez_escola_ativa() || !is_file($caminho)) return null;
        if (!defined('EZ_PONTE_LOCAL')) define('EZ_PONTE_LOCAL', 1);

        $postAntes = $_POST;
        $metodoAntes = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : null;
        $_POST = $dados;
        $_SERVER['REQUEST_METHOD'] = 'POST';

        $resposta = null;
        ob_start();
        try {
            include $caminho;
            $resposta = array(200, json_decode(ob_get_contents(), true));
        } catch (EzPonteSaida $e) {
            $resposta = array($e->cod, $e->dados);
        } catch (Throwable $e) {
            $resposta = array(500, array('ok' => false, 'erro' => 'ponte: ' . $e->getMessage()));
        }
        ob_end_clean();

        $_POST = $postAntes;
        if ($metodoAntes !== null) $_SERVER['REQUEST_METHOD'] = $metodoAntes;
        return $resposta;
    }
}
