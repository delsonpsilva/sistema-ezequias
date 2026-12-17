# Encaixa o item "Sistema Ezequias" no menu do painel Vox.
# O menu e uma lista de grupos: $vxGrupos[] = ['id'=>..., 'nome'=>..., 'itens'=>[ ... ]];
# O item novo entra num grupo proprio, visivel so para quem administra.
import re, sys

alvo = sys.argv[1]
saida = sys.argv[2]
MARCA = "/* menu do Sistema Ezequias */"

s = open(alvo, encoding='utf-8', errors='surrogateescape').read()
if MARCA in s:
    print("JA_ESTAVA")
    sys.exit(3)

grupo = (
    "    " + MARCA + "\n"
    "    $vxGrupos[] = ['id' => 'produtos', 'nome' => 'Produtos', 'itens' => [\n"
    "        ['/ezequias', 'ezequias', 'Sistema Ezequias', 'icones'],\n"
    "    ]];\n"
)

# 1) logo antes do grupo "Automacao da radio", que e um comeco de instrucao seguro
m = re.search(r"^[ \t]*\$vxGrupos\[\][ \t]*=[ \t]*\[[ \t]*'id'[ \t]*=>[ \t]*'auto'", s, re.M)
# 2) senao, antes do ultimo grupo que houver
if not m:
    achados = list(re.finditer(r"^[ \t]*\$vxGrupos\[\][ \t]*=[ \t]*\[", s, re.M))
    m = achados[-1] if achados else None

if not m:
    print("NAO_ACHEI_O_MENU")
    sys.exit(2)

novo = s[:m.start()] + grupo + s[m.start():]
open(saida, 'w', encoding='utf-8', errors='surrogateescape').write(novo)
print("TENTATIVA")
