<?php if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; } ?>
<script>
/* Congregação automática (v2, 05/11/2026): só age DEPOIS que o membro já foi escolhido e preenchido pela própria tela.
   Não mexe no "toque" da lista (celular), não dispara eventos da tela e não altera o código do membro. */
(function(){
  if (window.__lcAutoCong) return; window.__lcAutoCong = 1;
  function init(){
    var $ = window.jQuery; if (!$) return;
    if (!$('#formEnt').length || !$('#congregacao').length || !$('#nome').length) return;
    function setCong(id){
      try {
        id = String(id || ''); if (!id || id === '0') return;
        var s = document.getElementById('congregacao'); if (!s) return;
        for (var i = 0; i < s.options.length; i++) { if (s.options[i].value === id) { s.value = id; return; } }
      } catch (e) {}
    }
    $('#nome').on('autocompleteselect', function(e, ui){
      var c = (ui && ui.item) ? ui.item.comp_congregacao : null;
      if (c) setTimeout(function(){ setCong(c); }, 150);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
</script>
