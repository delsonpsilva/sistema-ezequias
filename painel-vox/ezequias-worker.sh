#!/usr/bin/env bash
# Instala o Sistema Ezequias nos sites, a pedido do painel Vox.
#
# O painel vive isolado num container e nao alcanca a pasta dos sites. Entao ele
# deixa um pedido na mesma fila que ja usa para gerar os APKs, e este programa,
# que roda no host, faz o servico com o dono de arquivo certo.

set -u
R=/srv/radioapps
FILA=$R/builds/fila
FEITOS=$FILA/processados
ANDAMENTO=$R/painel/data/ezequias
SITES=/home/mhworker/mh3/sites
REPO=delsonpsilva/sistema-ezequias

mkdir -p "$FEITOS" "$ANDAMENTO"
chmod 775 "$ANDAMENTO" 2>/dev/null || true

anotar() {
  local id="$1" estado="$2" passo="$3" extra="${4:-}"
  python3 "$R/ezequias-anotar.py" "$ANDAMENTO/$id.json" "$estado" "$passo" "$extra"
}

listar_sites() {
  python3 "$R/ezequias-sites.py" "$SITES" "$ANDAMENTO/sites.json"
}

ler() {   # ler <arquivo> <campo>
  python3 -c "import json,sys;print(json.load(open(sys.argv[1])).get(sys.argv[2],'') or '')" "$1" "$2" 2>/dev/null
}

processar() {
  local pedido="$1" id site destino forcar
  id=$(ler "$pedido" id); [ -z "$id" ] && { mv -f "$pedido" "$FEITOS/" 2>/dev/null; return; }
  site=$(ler "$pedido" site)
  destino=$(ler "$pedido" pasta)
  forcar=$(ler "$pedido" forcar)

  anotar "$id" rodando "Começando a instalação."

  local raiz="$SITES/$site/public_html"
  if [ -z "$site" ] || [ ! -d "$raiz" ]; then
    anotar "$id" erro "Não achei o site $site."
    mv -f "$pedido" "$FEITOS/" 2>/dev/null; return
  fi

  local alvo="$raiz"
  if [ -n "$destino" ]; then
    destino=$(echo "$destino" | tr -cd 'a-zA-Z0-9._-')
    alvo="$raiz/$destino"
  fi
  if [ -e "$alvo" ] && [ -n "$(ls -A "$alvo" 2>/dev/null)" ] && [ -z "$forcar" ]; then
    anotar "$id" erro "A pasta de destino já tem arquivos. Escolha outra pasta, ou marque para instalar por cima."
    mv -f "$pedido" "$FEITOS/" 2>/dev/null; return
  fi

  anotar "$id" rodando "Baixando a versão publicada."
  local tmp; tmp=$(mktemp -d /tmp/ez-XXXXXX)
  local info versao ref
  info=$(curl -sL --max-time 30 "https://raw.githubusercontent.com/$REPO/main/versao.json" 2>/dev/null)
  versao=$(printf '%s' "$info" | python3 -c "import json,sys;print(json.load(sys.stdin).get('versao',''))" 2>/dev/null)
  ref=$(printf '%s' "$info" | python3 -c "import json,sys;print(json.load(sys.stdin).get('ref','main'))" 2>/dev/null)
  [ -z "$ref" ] && ref=main

  if ! curl -sL --max-time 300 "https://codeload.github.com/$REPO/tar.gz/$ref" | tar -xz -C "$tmp" --strip-components=1 2>/dev/null; then
    anotar "$id" erro "Não consegui baixar o pacote. O servidor tem acesso à internet?"
    rm -rf "$tmp"; mv -f "$pedido" "$FEITOS/" 2>/dev/null; return
  fi
  if [ ! -f "$tmp/sistema/instalar.php" ]; then
    anotar "$id" erro "O pacote veio incompleto."
    rm -rf "$tmp"; mv -f "$pedido" "$FEITOS/" 2>/dev/null; return
  fi

  anotar "$id" rodando "Copiando os arquivos para o site."
  mkdir -p "$alvo"
  if ! cp -a "$tmp/sistema/." "$alvo/"; then
    anotar "$id" erro "Não consegui copiar para a pasta do site."
    rm -rf "$tmp"; mv -f "$pedido" "$FEITOS/" 2>/dev/null; return
  fi
  rm -rf "$tmp"

  anotar "$id" rodando "Ajustando o dono dos arquivos."
  local molde=""
  for c in "$raiz/index.php" "$raiz/index.html" "$raiz"; do [ -e "$c" ] && { molde="$c"; break; }; done
  if [ -n "$molde" ]; then
    chown -R --reference="$molde" "$alvo" 2>/dev/null || chown -R 165568:165568 "$alvo" 2>/dev/null
  else
    chown -R 165568:165568 "$alvo" 2>/dev/null
  fi
  find "$alvo" -type d -exec chmod 755 {} + 2>/dev/null
  find "$alvo" -type f -exec chmod 644 {} + 2>/dev/null
  mkdir -p "$alvo/.sessoes"; chmod 770 "$alvo/.sessoes" 2>/dev/null
  [ -n "$molde" ] && chown -R --reference="$molde" "$alvo/.sessoes" 2>/dev/null

  local dominio; dominio=$(ler "$pedido" dominio)
  [ -z "$dominio" ] && dominio="$site"
  local url="https://$dominio"
  [ -n "$destino" ] && url="$url/$destino"

  anotar "$id" pronto "Instalado. Agora é só abrir o instalador e preencher os dados da igreja." \
    "{\"url_instalador\":\"$url/instalar.php\",\"url_sistema\":\"$url\",\"versao\":\"$versao\",\"pasta\":\"$alvo\"}"
  mv -f "$pedido" "$FEITOS/" 2>/dev/null
  listar_sites
}

ciclo=0
while true; do
  shopt -s nullglob
  for p in "$FILA"/ez-*.json; do processar "$p"; done
  shopt -u nullglob
  if [ $((ciclo % 12)) -eq 0 ]; then listar_sites; fi
  ciclo=$((ciclo + 1))
  sleep 5
done
