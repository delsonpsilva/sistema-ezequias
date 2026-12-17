# Escreve a lista dos sites do servidor num arquivo que o painel le.
# O painel roda isolado num container e nao enxerga a pasta dos sites.
import json, os, sys, time

raiz, saida = sys.argv[1], sys.argv[2]
FINAIS = (('-com-br', '.com.br'), ('-com', '.com'), ('-online', '.online'),
          ('-app', '.app'), ('-net', '.net'), ('-org', '.org'), ('-br', '.br'))

def dominio_de(nome):
    for a, b in FINAIS:
        if nome.endswith(a):
            return nome[:-len(a)].replace('-', '.') + b
    return nome.replace('-', '.')

itens = []
if os.path.isdir(raiz):
    for nome in sorted(os.listdir(raiz)):
        pub = os.path.join(raiz, nome, 'public_html')
        if not os.path.isdir(pub):
            continue
        try:
            dentro = sorted(os.listdir(pub))
        except Exception:
            dentro = []
        achados = []
        for sub in [''] + [x for x in dentro[:80] if os.path.isdir(os.path.join(pub, x))]:
            d = os.path.join(pub, sub) if sub else pub
            if os.path.isfile(os.path.join(d, '_ezequias', 'nucleo.php')):
                v = ''
                try:
                    v = open(os.path.join(d, '_ezequias', 'versao.txt'), encoding='utf-8').read().strip()
                except Exception:
                    pass
                achados.append({'pasta': sub, 'versao': v,
                                'instalado': os.path.isfile(os.path.join(d, 'conf.php'))})
        itens.append({'site': nome, 'dominio': dominio_de(nome),
                      'vazio': not dentro, 'ezequias': achados})

tmp = saida + '.tmp'
json.dump({'quando': time.strftime('%Y-%m-%d %H:%M:%S'), 'sites': itens},
          open(tmp, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
os.replace(tmp, saida)
try:
    os.chmod(saida, 0o664)
except Exception:
    pass
