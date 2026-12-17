# Guarda o andamento de uma instalacao num arquivo que o painel le.
import json, os, sys, time

arq, estado, passo = sys.argv[1], sys.argv[2], sys.argv[3]
extra = sys.argv[4] if len(sys.argv) > 4 else ''

d = {}
if os.path.exists(arq):
    try:
        d = json.load(open(arq, encoding='utf-8'))
    except Exception:
        d = {}

d['estado'] = estado
d['quando'] = time.strftime('%Y-%m-%d %H:%M:%S')
d.setdefault('passos', []).append({'t': time.strftime('%H:%M:%S'), 'texto': passo})

if extra:
    try:
        d.update(json.loads(extra))
    except Exception:
        d['recado'] = extra

tmp = arq + '.tmp'
json.dump(d, open(tmp, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
os.replace(tmp, arq)
try:
    os.chmod(arq, 0o664)
except Exception:
    pass
