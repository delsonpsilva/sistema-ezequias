# Sistema Ezequias

Sistema de gestão de igreja, em versão instalável: cada igreja recebe o seu,
com banco de dados próprio e os dados dela, sem nenhum vínculo com as outras.

> *"Ezequias fez o que era reto aos olhos do Senhor... e em toda a obra que
> começou no serviço da casa de Deus, procedeu de todo o coração."*
> (2 Crônicas 29.2; 31.21)

## O que ele faz

- **Secretaria** — membros, cartas, ocorrências, certificados, carteirinhas
- **Tesouraria** — entradas e saídas, recibos, fechamento de mês, relatórios para o Conselho Fiscal
- **Caixas separados** — igreja, missões, EBD, departamentos, obra, com fundos patrimoniais próprios
- **Congregações** — lançamentos por congregação, com aprovação do tesoureiro geral
- **Auditoria** — registro de alterações e exclusões, com pedido de autorização
- **Avisos** — integração com WhatsApp para aniversariantes, cultos e relatórios
- **Escola Dominical** — módulo que a igreja liga quando quiser (ver abaixo)

## Escola Dominical

A Escola Dominical vem junto com o sistema, na pasta `escola/`, mas começa
desligada. Quem administra liga em **Administração › Módulo Escola Dominical**
(ou marca a opção na hora de instalar) e ela passa a funcionar em `/escola`.

Ligada, a igreja tem chamada pelo celular classe por classe, alunos ligados ao
cadastro de membros do próprio sistema, oferta de cada domingo caindo direto no
caixa da EBD, matrícula por trimestre, escala de professores, portaria por QR
Code, crachás, certificados e relatórios de frequência.

A Escola Dominical é um **módulo à parte**: ela vem instalada em todo sistema,
mas só abre com um serial de liberação. A igreja digita o serial em
**Administração › Liberar a Escola Dominical** e pronto.

Vale saber:

- É o **mesmo banco** do sistema. As tabelas da Escola têm nomes próprios e não
  encostam nas do sistema, que usam o prefixo `tb_`.
- Quem entra no sistema como administrador ou secretário abre a Escola **com um
  clique**, sem digitar senha de novo. Professores e coordenadores entram pelo
  login da própria Escola.
- A Escola e o sistema **não conversam pela internet**: estão na mesma casa, e
  tudo é lido e gravado direto no banco.
- **Desligar não apaga nada.** Alunos, chamadas, ofertas e certificados ficam
  guardados e voltam assim que a igreja ligar de novo.

## Avisos pelo WhatsApp

Também é um módulo à parte, e a igreja escolhe como quer usá-lo, na tela
**Avisos pelo WhatsApp › Serviço**:

- **Contratar o serviço** de quem entrega o sistema: digita um serial `ZAP-…`
  e pronto, sem nada para instalar nem manter.
- **Usar a API própria** da igreja (uma Evolution dela): informa endereço e
  chave. Nesse caminho não há mensalidade, e a manutenção fica com a igreja.

Nos dois casos, quem lê o QR Code é a própria igreja, pela tela do sistema.

No caminho do serviço, a igreja **nunca recebe a chave da API**. Ela recebe uma
chave só dela e fala com uma porta na central, que confere a licença e só então
usa a chave verdadeira — que não sai do servidor de quem entrega o sistema.
Cada igreja só alcança a própria instância, e cancelar a licença corta o acesso
na hora.

## As licenças dos módulos

Quem entrega o sistema mantém a **central de licenças** (pasta
`central-licencas/`, que sobe num servidor próprio). Lá se cadastra a igreja,
escolhe o módulo, sai o serial, e se acompanha, renova ou cancela.

O começo do serial diz de que módulo ele é: `ESC-…` para a Escola Dominical,
`ZAP-…` para os avisos pelo WhatsApp.

Como funciona na instalação da igreja:

- O serial é digitado **uma vez**. O sistema conversa com a central, recebe uma
  licença assinada e guarda. Dali em diante confere sozinho, **sem internet**.
  (Os avisos pelo WhatsApp são a exceção natural: eles passam pela central a
  cada mensagem, porque é lá que vive a API.)
- A licença é presa ao **endereço** do sistema. Copiar para outro endereço não
  funciona; mexer na data não funciona (a assinatura não fecha).
- Perto de vencer, o sistema **renova sozinho**. Se já foi pago, ninguém na
  igreja precisa fazer nada.
- De 30 em 30 dias ele confere com a central. Se a licença foi cancelada, o
  módulo fecha — **sem apagar dado nenhum**.
- **Falta de internet nunca fecha um módulo.** Ele só fecha quando a central
  responde, com todas as letras, que a licença acabou.

A chave que assina as licenças nasce e vive no servidor da central. O sistema
das igrejas carrega só a chave pública, que confere a assinatura e não é capaz
de fabricar licença nenhuma.

## Como instalar

1. Baixe o pacote da igreja (`ezequias-x.y.zip`)
2. Suba para a pasta pública do domínio
3. Abra `instalar.php` no navegador
4. Informe o banco de dados, os dados da igreja e o primeiro login
5. O instalador cria tudo e se tranca sozinho

## O que nunca entra neste repositório

Dados de membros, fotos, senhas, chaves de integração e o arquivo de
configuração de qualquer instalação. O código aqui é só o produto.
