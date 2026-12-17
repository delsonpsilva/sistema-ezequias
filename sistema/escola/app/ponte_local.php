<?php
/**
 * Chamada das pontes do sistema da igreja sem passar pela internet.
 *
 * Quando a Escola Dominical esta instalada dentro do proprio sistema (pasta
 * escola/), nao faz sentido a Escola conversar com a igreja por HTTP: as duas
 * estao no mesmo servidor e no mesmo banco. Aqui a ponte e apenas incluida, e a
 * resposta volta por excecao. Se por algum motivo o arquivo da ponte nao estiver
 * no lugar, quem chamou recebe null e pode tentar pela internet, como antes.
 */
if (!defined('EZ_PONTE_LOCAL')) define('EZ_PONTE_LOCAL', 1);

if (!function_exists('ebd_ponte_local')) {
    /**
     * @param  string $arquivo nome do arquivo da ponte na raiz do sistema
     * @param  array  $dados   o que seria enviado no corpo do POST
     * @return array|null      array($codigoHttp, $resposta) ou null se nao der para chamar
     */
    function ebd_ponte_local($arquivo, array $dados) {
        $caminho = dirname(__DIR__, 2) . '/' . $arquivo;
        if (!is_file($caminho)) return null;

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
