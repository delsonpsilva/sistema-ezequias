#!/usr/bin/env bash
# Encaixa a tela "Sistema Ezequias" no painel Vox e liga o programa que instala.
#
# Faz copia de seguranca de tudo o que toca e confere a sintaxe depois de mexer;
# se algo sair errado, desfaz sozinho. Para desfazer a mao: --desfazer

set -u
R=/srv/radioapps
APP=$R/painel/app
ALVO=$APP/app.php
FONTE=$(cd "$(dirname "$0")" && pwd)
MARCA="/* rota do Sistema Ezequias */"
SEL="vox-ezequias"

dizer(){ echo "  $*"; }

# O terminal do servidor nao tem PHP: a conferencia de sintaxe e feita pelo PHP
# de dentro do container do painel. Se nem isso der, avisa e segue sem conferir.
PHPCMD=""
if command -v php >/dev/null 2>&1; then PHPCMD="php"
elif docker exec vox-painel php -v >/dev/null 2>&1; then PHPCMD="docker"
fi
conferir_php(){   # conferir_php <arquivo no host dentro de $APP>
  local arq="$1"
  case "$PHPCMD" in
    php)    php -l "$arq" >/dev/null 2>&1 ;;
    docker) docker exec vox-painel php -l "/var/www/app/$(basename "$arq")" >/dev/null 2>&1 ;;
    *)      return 2 ;;
  esac
}

if [ "${1:-}" = "--desfazer" ]; then
  echo "Desfazendo…"
  ultimo=$(ls -t "$ALVO".antes-ezequias-* 2>/dev/null | head -1)
  [ -n "$ultimo" ] && { cp -a "$ultimo" "$ALVO"; dizer "app.php voltou de $(basename "$ultimo")"; }
  systemctl stop $SEL 2>/dev/null; systemctl disable $SEL 2>/dev/null
  rm -f /etc/systemd/system/$SEL.service; systemctl daemon-reload 2>/dev/null
  rm -f "$APP/ezequias.php" "$APP/views/ezequias.php" "$R/ezequias-worker.sh" "$R/ezequias-anotar.py" "$R/ezequias-sites.py"
  dizer "tela e programa removidos (os dados em painel/data/ezequias ficaram)"
  echo "Pronto."; exit 0
fi

echo "== 1. Conferindo o terreno =="
[ -f "$ALVO" ] || { echo "Nao achei $ALVO"; exit 1; }
[ -d "$APP/views" ] || { echo "Nao achei $APP/views"; exit 1; }
dizer "painel encontrado"

echo "== 2. Copiando a tela =="
cp -f "$FONTE/ezequias.php" "$APP/ezequias.php"
cp -f "$FONTE/views/ezequias.php" "$APP/views/ezequias.php"
chown --reference="$ALVO" "$APP/ezequias.php" "$APP/views/ezequias.php" 2>/dev/null
dizer "ezequias.php e views/ezequias.php no lugar"

echo "== 3. Copiando o programa de instalacao =="
cp -f "$FONTE/ezequias-worker.sh" "$R/ezequias-worker.sh"
cp -f "$FONTE/ezequias-anotar.py" "$R/ezequias-anotar.py"
cp -f "$FONTE/ezequias-sites.py" "$R/ezequias-sites.py"
chmod +x "$R/ezequias-worker.sh"
mkdir -p "$R/painel/data/ezequias"; chmod 775 "$R/painel/data/ezequias"
chown --reference="$R/painel/data" "$R/painel/data/ezequias" 2>/dev/null
dizer "programa e pasta de andamento prontos"

echo "== 4. Ligando a rota no painel =="
if grep -qF "$MARCA" "$ALVO"; then
  dizer "a rota ja estava ligada"
else
  COPIA="$ALVO.antes-ezequias-$(date +%Y%m%d-%H%M%S)"
  cp -a "$ALVO" "$COPIA"; dizer "copia de seguranca: $(basename "$COPIA")"
  python3 - "$ALVO" "$MARCA" "$APP/.ez-tentativa.php" <<'PYEOF'
import re, sys

alvo, marca, saida = sys.argv[1], sys.argv[2], sys.argv[3]
original = open(alvo, encoding='utf-8', errors='surrogateescape').read()
bloco = ("\n" + marca + "\n"
         "if (isset($rota) && strpos($rota, '/ezequias') === 0) { require __DIR__ . '/ezequias.php'; exit; }\n")

# nunca depois do primeiro teste de rota
prim = re.search(r"^[ \t]*(?:if|elseif|\}\s*elseif)[ \t]*\([ \t]*\$rota[ \t]*===?", original, re.M)
limite = prim.start() if prim else len(original)

pontos = []
for m in re.finditer(r"^\$rota[ \t]*=[^\n]*;[ \t]*\n", original, re.M):
    if m.end() <= limite:
        pontos.append(('depois de definir $rota', m.end()))
pontos.reverse()
for m in re.finditer(r"^if[ \t]*\([ \t]*\$rota[ \t]*===?", original, re.M):
    if not original[:m.start()].rstrip().endswith('}'):
        pontos.append(('antes da primeira rota', m.start()))
        break
for m in re.finditer(r"^exigirLogin\(\);[ \t]*\n", original, re.M):
    pontos.append(('depois de exigirLogin', m.end()))
    break

if not pontos:
    print("NAO_ACHEI_ANCORA")
    sys.exit(2)

# grava a primeira tentativa num arquivo a parte, para o bash conferir
nome, pos = pontos[0]
open(saida, 'w', encoding='utf-8', errors='surrogateescape').write(original[:pos] + bloco + original[pos:])
print("TENTATIVA|" + nome)
PYEOF
  if [ ! -s "$APP/.ez-tentativa.php" ]; then
    echo "  !! nao achei um lugar seguro para a rota; nada foi alterado"
    rm -f "$APP/.ez-tentativa.php"; exit 1
  fi
  conferir_php "$APP/.ez-tentativa.php"; res=$?
  if [ $res -eq 1 ]; then
    echo "  !! a alteracao daria erro de sintaxe; nada foi alterado"
    rm -f "$APP/.ez-tentativa.php"; exit 1
  fi
  cp -a "$APP/.ez-tentativa.php" "$ALVO"
  chown --reference="$COPIA" "$ALVO" 2>/dev/null
  rm -f "$APP/.ez-tentativa.php"
  if [ $res -eq 2 ]; then dizer "rota /ezequias ligada (sem PHP por perto para conferir a sintaxe)"
  else dizer "rota /ezequias ligada e sintaxe conferida"; fi
fi

echo "== 5. Ligando o programa para subir sozinho =="
cat > /etc/systemd/system/$SEL.service <<SVC
[Unit]
Description=Instalador do Sistema Ezequias (fila do painel Vox)
After=network-online.target

[Service]
Type=simple
ExecStart=/bin/bash $R/ezequias-worker.sh
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
SVC
systemctl daemon-reload
systemctl enable --now $SEL >/dev/null 2>&1
sleep 3
if systemctl is-active --quiet $SEL; then dizer "programa $SEL no ar"; else
  dizer "!! o programa nao subiu; veja: journalctl -u $SEL -n 20"; fi

echo "== 6. Primeira lista de sites =="
python3 "$R/ezequias-sites.py" /home/mhworker/mh3/sites "$R/painel/data/ezequias/sites.json" 2>/dev/null \
  && dizer "$(python3 -c "import json;print(len(json.load(open('$R/painel/data/ezequias/sites.json'))['sites']))" 2>/dev/null) sites na lista" \
  || dizer "!! nao consegui montar a lista de sites"

echo "== 7. Botao no menu =="
LAY="$APP/views/layout.php"
if [ ! -f "$LAY" ]; then
  dizer "nao achei o layout do menu; a tela continua em /ezequias"
else
  cp -f "$FONTE/encaixar-no-menu.py" "$R/ezequias-menu.py"
  COPIAL="$LAY.antes-ezequias-$(date +%Y%m%d-%H%M%S)"
  cp -a "$LAY" "$COPIAL"
  res=$(python3 "$R/ezequias-menu.py" "$LAY" "$APP/.ez-menu.php" 2>&1)
  case "$res" in
    JA_ESTAVA)  dizer "o botao ja estava no menu"; rm -f "$COPIAL" ;;
    TENTATIVA)
      conferir_php "$APP/.ez-menu.php"; r2=$?
      if [ $r2 -eq 1 ]; then
        dizer "!! a alteracao do menu daria erro; menu intocado"
        rm -f "$APP/.ez-menu.php" "$COPIAL"
      else
        cp -a "$APP/.ez-menu.php" "$LAY"
        chown --reference="$COPIAL" "$LAY" 2>/dev/null
        rm -f "$APP/.ez-menu.php"
        dizer "botao 'Sistema Ezequias' encaixado no menu, no grupo Produtos"
      fi ;;
    *) dizer "nao consegui encaixar no menu ($res); a tela continua em /ezequias"; rm -f "$COPIAL" ;;
  esac
fi

echo
echo "Pronto. Abra:  https://painel.voxapps.app/ezequias"
