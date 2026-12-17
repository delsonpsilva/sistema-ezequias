#!/bin/bash
# Cria o banco de uma instalacao do Ezequias no Minha Hospedagem.
# Ninguem ve a senha: ela e gerada e gravada direto na pasta do site.
# uso: bash criar-banco-mh.sh <pasta-do-site> <nome-curto>
#   ex: bash criar-banco-mh.sh pastordelsonsilva-com-br/public_html/ezequias ezequias
set -u
SITE="${1:-}"; APELIDO="${2:-ezequias}"
BASE=/home/mhworker/mh3/sites
DEST="$BASE/$SITE"
export DOCKER_HOST=unix:///run/user/1001/docker.sock

echo "== CRIAR BANCO PARA O EZEQUIAS =="
[ -z "$SITE" ] && { echo "Falta dizer a pasta do site."; exit 1; }
[ -d "$DEST" ] || { echo "PAREI: nao achei a pasta $DEST"; exit 1; }
echo "   pasta do site: $DEST"

CT=$(docker ps --format '{{.Names}}' 2>/dev/null | grep -E '^mh3-db$|mh3-db' | head -1)
[ -z "$CT" ] && CT=$(docker ps --format '{{.Names}}' 2>/dev/null | grep -iE 'maria|mysql' | head -1)
[ -z "$CT" ] && { echo "PAREI: nao achei o container do banco"; exit 1; }
echo "   container do banco: $CT"

ROOTPW=$(docker inspect "$CT" --format '{{range .Config.Env}}{{println .}}{{end}}' 2>/dev/null \
  | grep -E '^(MARIADB_ROOT_PASSWORD|MYSQL_ROOT_PASSWORD)=' | head -1 | cut -d= -f2-)
[ -z "$ROOTPW" ] && { echo "PAREI: nao achei a senha de administrador do banco"; exit 1; }
echo "   acesso de administrador: encontrado"

BD="ez_${APELIDO}"; US="ez_${APELIDO}"
SENHA=$(head -c 400 /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 28)
[ ${#SENHA} -lt 20 ] && { echo "PAREI: nao consegui gerar a senha"; exit 1; }

if docker exec -e MYSQL_PWD="$ROOTPW" "$CT" sh -lc "mariadb -uroot -e \"SHOW DATABASES LIKE '$BD'\"" 2>/dev/null | grep -q "$BD"; then
  echo "PAREI: o banco $BD ja existe. Apague-o antes ou use outro apelido."; exit 1
fi

docker exec -e MYSQL_PWD="$ROOTPW" "$CT" sh -lc "mariadb -uroot -e \"
CREATE DATABASE \\\`$BD\\\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER '$US'@'%' IDENTIFIED BY '$SENHA';
GRANT ALL PRIVILEGES ON \\\`$BD\\\`.* TO '$US'@'%';
FLUSH PRIVILEGES;\"" >/dev/null 2>&1 || { echo "PAREI: erro ao criar o banco"; exit 1; }
echo "   banco criado: $BD"
echo "   usuario criado: $US (senha de 28 caracteres, nunca exibida)"

mkdir -p "$DEST/_ezequias"
cat > "$DEST/_ezequias/banco-pronto.php" <<PHPX
<?php
// Dados do banco criados automaticamente para esta instalacao.
// O instalador le este arquivo e preenche os campos sozinho.
// Ele se apaga assim que a instalacao termina.
return array('host' => 'mh3-db', 'nome' => '$BD', 'user' => '$US', 'pass' => '$SENHA');
PHPX
# o dono tem de ser o mesmo dos demais arquivos do site, senao o PHP nao le
REF="$DEST/index.php"; [ -f "$REF" ] || REF="$BASE/$(echo "$SITE" | cut -d/ -f1)/public_html/index.php"
if [ -f "$REF" ]; then
  DONO=$(stat -c '%u:%g' "$REF")
  chown -R "$DONO" "$DEST/_ezequias" 2>/dev/null
  echo "   dono ajustado para o mesmo do site ($DONO)"
fi
chmod 640 "$DEST/_ezequias/banco-pronto.php"
echo "   configuracao gravada na pasta do site"
echo
echo "PRONTO. Abra o instalador no navegador: os campos do banco ja vem preenchidos."
