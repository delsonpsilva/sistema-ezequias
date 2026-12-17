#!/bin/bash
# Publica uma versao do Ezequias.
# Primeiro grava o codigo; depois anuncia a versao apontando para o
# ponto exato (commit) em que ela foi gravada. Assim a versao anunciada
# e os arquivos baixados sao sempre os mesmos.
# uso: bash ferramentas/publicar-versao.sh 1.1.0 "o que mudou"
set -e
V="${1:?informe a versao, ex: 1.1.0}"; N="${2:-Atualizacao do sistema.}"
A="-c user.email=noreply@anthropic.com -c user.name=Claude"
# carimba a versao no nucleo, para toda instalacao nova ja nascer nela
sed -i "s/define('EZ_VERSAO', '[^']*')/define('EZ_VERSAO', '$V')/" sistema/_ezequias/nucleo.php
git add -A
git $A commit -qm "Versao $V: $N" || true
git push -q origin main
SHA=$(git rev-parse HEAD)
printf '{\n  "versao": "%s",\n  "ref": "%s",\n  "data": "%s",\n  "notas": "%s"\n}\n' "$V" "$SHA" "$(date +%F)" "$N" > versao.json
git add versao.json
git $A commit -qm "Anuncia a versao $V"
git push -q origin main
echo "Versao $V publicada (ponto $SHA)."
