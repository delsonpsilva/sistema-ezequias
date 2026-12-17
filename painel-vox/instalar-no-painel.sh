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
  python3 - "$ALVO" "$MARCA" <<'PY'
import sys, re
alvo, marca = sys.argv[1], sys.argv[2]
s = open(alvo, encoding='utf-8', errors='surrogateescape').read()
bloco = ("\n" + marca + "\n"
         "if (isset($rota) && strpos($rota, '/ezequias') === 0) { require __DIR__ . '/ezequias.php'; exit; }\n")
m = re.search(r"^\s*(?:if|elseif)\s*\(\s*\$rota\s*===?\s*'/logout'", s, re.M)
if not m:
    m = re.search(r"^\s*(?:if|elseif)\s*\(\s*\$rota\s*===?\s*'/", s, re.M)
if not m:
    print("NAO_ACHEI_ANCORA"); sys.exit(2)
s = s[:m.start()] + bloco + s[m.start():]
open(alvo, 'w', encoding='utf-8', errors='surrogateescape').write(s)
print("OK")
PY
  if [ $? -ne 0 ]; then echo "  !! nao achei onde encaixar a rota; nada foi alterado"; cp -a "$COPIA" "$ALVO"; exit 1; fi
  if ! php -l "$ALVO" >/dev/null 2>&1; then
    echo "  !! o app.php ficou com erro de sintaxe; desfazendo"
    cp -a "$COPIA" "$ALVO"; exit 1
  fi
  dizer "rota /ezequias ligada e sintaxe conferida"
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

echo "== 7. Onde fica o item do menu =="
grep -noE "href=\"/[a-z0-9_-]+\"[^>]*>[^<]{3,30}" "$APP/views/layout.php" 2>/dev/null | head -6
dizer "(se nada aparecer acima, o menu e montado por lista; me mande esta saida)"

echo
echo "Pronto. Abra:  https://painel.voxapps.app/ezequias"
