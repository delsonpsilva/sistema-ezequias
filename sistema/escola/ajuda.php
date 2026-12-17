<?php
/**
 * AJUDA E GUIA (Pacote C · out/2026)
 * Passo a passo simples. O professor vê só a parte dele.
 * ajuda.php?imprimir=professor -> guia de 1 folha para entregar aos professores.
 */
require_once __DIR__ . '/app/nucleo.php';
ebd_exigir_login();
$ehProf = eu_professor();
$imprimir = ($_GET['imprimir'] ?? '') === 'professor';

$prof = [
  ['entrar', '🔑', 'Como entrar', [
    'Abra <b>@@HOST_EBD@@</b> no celular.',
    'Digite o usuário e a senha que a secretaria entregou.',
    'Dica: no Chrome, toque nos três pontinhos ⋮ e em <b>“Adicionar à tela inicial”</b>. O sistema fica como um aplicativo no celular.']],
  ['chamada', '✅', 'Fazer a chamada do domingo', [
    'No domingo, ao entrar, a chamada da sua classe já abre sozinha.',
    'Toque no <b>nome do aluno</b> para marcar presente. Toque de novo para desmarcar.',
    'Marque também <b>📖 Bíblia</b>, <b>📘 Revista</b> e <b>⏰ Cedo</b> de quem trouxe.',
    'Preencha o nome de quem deu a aula, os visitantes (botões − e +) e a oferta da classe.',
    '<b>Tudo salva na hora</b> (aparece “Tudo salvo” lá em cima). Não precisa apertar salvar a cada aluno.',
    'No fim, toque em <b>Finalizar chamada</b>. Depois de finalizada, só a secretaria pode alterar.']],
  ['sem-internet', '📶', 'E se a internet cair?', [
    'Pode continuar marcando normalmente. O celular guarda tudo.',
    'Quando a internet voltar, o sistema envia sozinho. Não feche a página enquanto aparecer “pendente”.',
    'Se precisar, você tem até 2 dias para abrir de novo e sincronizar.']],
  ['visitantes', '🙋', 'Visitantes', [
    'Na chamada, toque em <b>“+ Registrar visitante com nome”</b>, escreva o nome e, se tiver, o WhatsApp.',
    'A secretaria vai mandar as boas-vindas e pode transformar o visitante em aluno.']],
  ['minha-classe', '🏠', 'Minha classe', [
    'Mostra a frequência de cada aluno no trimestre, quem está faltando e os aniversariantes.',
    'Use o botão verde <b>WhatsApp</b> para mandar uma mensagem pronta ao aluno faltoso ou dar os parabéns.']],
  ['duvidas', '❓', 'Perguntas comuns', [
    '<b>Marquei errado.</b> Toque de novo no aluno para desmarcar. Se já finalizou, avise a secretaria.',
    '<b>Toquei duas vezes, duplicou?</b> Não. O sistema guarda uma marcação por aluno por domingo.',
    '<b>Não aparece um aluno.</b> Ele não está matriculado na sua classe neste trimestre. Avise a secretaria.',
    '<b>Durante a semana a chamada fica travada.</b> É normal: só abre no domingo.']],
];
$sec = [
  ['retroativo', '📅', 'Lançar ou corrigir um domingo passado', [
    'Menu <b>Chamada</b> → escolha a classe e a data → lance normalmente.',
    'Chamada já finalizada: abra e toque em <b>“Corrigir esta chamada”</b>. Fica registrado no histórico.',
    'Domingo sem aula: no Início, em <b>Pendências</b>, toque em “Não houve aula”.']],
  ['travas', '🔒', 'Trava do domingo', [
    'No Início, a faixa mostra se a chamada dos professores está <b>aberta</b> ou <b>travada</b>.',
    'Trave depois que todos finalizarem, para ninguém mexer durante a semana.']],
  ['turmas', '👥', 'Turmas e novo trimestre', [
    'Menu <b>Turmas</b>: escolha o trimestre e a classe para matricular, mudar de classe ou tirar alunos.',
    'Trimestre novo: toque em <b>“Copiar turmas do trimestre anterior”</b> e depois ajuste. As chamadas antigas não mudam.',
    'Aluno novo: <b>Alunos → Novo aluno</b>. Ele já entra na turma escolhida.']],
  ['licoes', '📚', 'Lições do trimestre', [
    'Menu <b>Lições</b>: cadastre o título, o texto áureo e a leitura de cada domingo.',
    'Atalho: em “Colar a lista de títulos”, cole o índice da revista, um título por linha.',
    'A lição aparece na chamada, na tela do professor, no resumo do WhatsApp e no telão.',
    'Se uma classe usa outra revista (Juniores, por exemplo), escolha a classe e cadastre as lições dela.']],
  ['revistas', '📘', 'Revistas', [
    '<b>Pedido por classe</b>: quantas pedir (tem sugestão), quantas chegaram e o preço.',
    '<b>Entrega e pagamento</b>: toque em “Recebeu” e “Pagou” ao lado de cada aluno. Salva na hora.',
    'O que os alunos pagam entra sozinho no Financeiro, como “Revistas pagas pelos alunos”.']],
  ['financeiro', '💰', 'Financeiro', [
    'As <b>ofertas das classes</b> entram sozinhas, a partir da chamada.',
    'Use <b>“+ Lançar entrada ou saída”</b> para compras de revistas, lanches, prêmios e doações.',
    'Lançou errado? Toque em <b>editar</b>. Excluiu sem querer? Em “Excluídos”, toque em <b>Restaurar</b>.',
    'Botões <b>Excel (CSV)</b> e <b>Imprimir</b> para prestar contas.']],
  ['resumo', '📲', 'Resumo do domingo no WhatsApp', [
    'No Início, o cartão <b>Resumo do domingo</b> já vem pronto. Toque em <b>Enviar no WhatsApp</b> e escolha o grupo.']],
  ['telao', '📺', 'Telão (projetor)', [
    'No computador ligado ao projetor, abra o menu <b>Telão</b> e aperte <b>F</b> (tela cheia).',
    'Mostra a lição, os números do dia, a classe destaque, o ranking do trimestre, os aniversariantes e os visitantes.',
    'As telas trocam sozinhas. As setas do teclado também trocam. Os números se atualizam a cada volta.',
    'A classe destaque só aparece quando pelo menos 2 classes fizeram a chamada.']],
  ['relatorios', '📊', 'Relatórios, faltosos e certificados', [
    '<b>Relatórios</b>: domingo, mês, trimestre e ano. Dá para imprimir e baixar para o Excel.',
    '<b>Faltosos</b>: quem faltou 3 domingos seguidos, com mensagem pronta no WhatsApp.',
    '<b>Certificados</b>: trimestral, Aluno Ouro (100% no ano) e Família Presente. Imprima em A4 deitado.']],
  ['lixeira', '🗑️', 'Nada se perde', [
    'Chamada excluída vai para <b>Lançamentos → Lixeira</b> e pode ser restaurada.',
    'O administrador confere tudo em <b>Saúde do sistema</b>: todas as chamadas, trimestre por trimestre.']],
];

if ($imprimir):
  ui_inicio('Guia do professor', ['body' => 'guia-impresso']); ?>
  <main class="guia-folha">
    <header><img src="assets/ebd-simbolo.png" alt=""><div><small>Escola Bíblica Dominical · @@SIGLA@@</small><h1>Guia rápido do professor</h1></div></header>
    <div class="guia-colunas">
      <?php foreach ($prof as [$id, $ic, $tit, $itens]): ?>
        <section><h2><?= $ic ?> <?= e($tit) ?></h2><ol><?php foreach ($itens as $t): ?><li><?= $t ?></li><?php endforeach; ?></ol></section>
      <?php endforeach; ?>
    </div>
    <footer>Dúvidas? Fale com a secretaria da EBD. “Examinais as Escrituras…” João 5:39</footer>
  </main>
  <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
<?php ui_fim(); exit; endif;

ui_inicio('Ajuda', ['body' => 'com-nav']);
ui_topo('Ajuda', 'Passo a passo do sistema', ebd_link_inicio());
?>
<main class="conteudo largo">
  <section class="hero hero-ajuda">
    <div class="hero-txt"><small>Guia do sistema</small><h1>Como podemos ajudar?</h1>
      <p><?= $ehProf ? 'Tudo o que o professor precisa, em poucos passos.' : 'Toque num assunto para abrir. O guia do professor pode ser impresso e entregue a cada um.' ?></p></div>
    <div class="hero-acoes"><a class="btn btn-chama" href="ajuda.php?imprimir=professor" target="_blank">🖨️ Imprimir guia do professor</a></div>
    <img class="hero-marca" src="assets/ebd-simbolo.png" alt="">
  </section>

  <h2 class="ajuda-grupo">Para o professor</h2>
  <div class="ajuda-grade">
    <?php foreach ($prof as [$id, $ic, $tit, $itens]): ?>
      <details class="cartao ajuda-item" id="<?= $id ?>"><summary><span class="aj-ic"><?= $ic ?></span><?= e($tit) ?></summary>
        <ol><?php foreach ($itens as $t): ?><li><?= $t ?></li><?php endforeach; ?></ol></details>
    <?php endforeach; ?>
  </div>

  <?php if (!$ehProf): ?>
  <h2 class="ajuda-grupo">Para a secretaria e a coordenação</h2>
  <div class="ajuda-grade">
    <?php foreach ($sec as [$id, $ic, $tit, $itens]): ?>
      <details class="cartao ajuda-item" id="<?= $id ?>"><summary><span class="aj-ic"><?= $ic ?></span><?= e($tit) ?></summary>
        <ol><?php foreach ($itens as $t): ?><li><?= $t ?></li><?php endforeach; ?></ol></details>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
<script>
(function () { var h = location.hash.slice(1); var d = h && document.getElementById(h); if (d && d.tagName === 'DETAILS') { d.open = true; d.scrollIntoView({ block: 'center' }); } })();
</script>
<?php if ($ehProf) ui_nav_professor('ajuda'); else ui_nav('ajuda'); ui_fim(); ?>
