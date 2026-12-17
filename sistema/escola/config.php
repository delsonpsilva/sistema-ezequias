<?php
/**
 * CONFIGURAÇÃO CENTRAL - MOTOR PWA V11.3
 * FOCO: DETECÇÃO EM DESKTOP (PC) E ANDROID
 */

// ... (suas definições de IGREJA_NOME, etc, continuam iguais) ...

function injetarPWA() {
    ?>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1e455e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="assets/icone-192.png">
    
    <script>
      if ("serviceWorker" in navigator) {
        window.addEventListener("load", function() {
          // Registrando com caminho absoluto para o PC não se perder
          navigator.serviceWorker.register("sw.js")
          .then(function(reg) {
            console.log("PWA Ativo na Sede:", reg.scope);
          })
          .catch(function(err) {
            console.log("Erro de Registro PWA:", err);
          });
        });
      }

      // Escuta o evento de instalação para confirmar no console do PC
      window.addEventListener('beforeinstallprompt', (e) => {
        console.log('🏁 O PC detectou o Supremo EBD como instalável!');
      });
    </script>
    <?php
}
?>