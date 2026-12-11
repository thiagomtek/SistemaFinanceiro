#!/usr/bin/env python3
"""Valida o tema escuro das folhas base (historias 4 e 5 do epico tema-escuro-e-acessibilidade).

1. Paridade: os blocos escuro (data-tema) e @media de admin_layout.css sao identicos, e o bloco
   @media print reafirma exatamente os tokens do claro (impressao sempre clara).
2. Valores de DESIGN.md#colors (-dark) presentes e exatos nos tokens escuros.
3. Contraste WCAG 2.x dos pares usados na base, com as metas de DESIGN.md.
4. (opcional) --base-claro DIR: o claro resolvido (var() expandido, regra a regra)
   das tres folhas e igual ao das folhas em DIR (ex.: commit da historia 2).
Uso: python3 tools/ci/validar_tema_escuro.py [--css sistema/assets/css] [--base-claro DIR]
Saida 0 = tudo ok; 1 = falha.
"""
import argparse, re, sys

def ler(p):
    return open(p, encoding='utf-8-sig').read().replace('\r\n', '\n')

def tokens(bloco):
    return dict(re.findall(r'--([a-z0-9-]+):\s*([^;]+);', bloco))

def blocos(css):
    sem = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    claro = re.search(r':root \{(.*?)\}', sem, re.S).group(1)
    esc = re.search(r':root\[data-tema="escuro"\] \{(.*?)\}', sem, re.S).group(1)
    med = re.search(r'@media \(prefers-color-scheme: dark\) \{\s*:root:not\(\[data-tema="claro"\]\) \{(.*?)\}', sem, re.S).group(1)
    imp = re.search(r'@media print \{\s*html:root:not\(#impressao\) \{(.*?)\}', sem, re.S)
    return tokens(claro), tokens(esc), tokens(med), (tokens(imp.group(1)) if imp else None)

def lum(h):
    h = h.lstrip('#'); c = [int(h[i:i+2], 16) / 255 for i in (0, 2, 4)]
    c = [x / 12.92 if x <= 0.03928 else ((x + 0.055) / 1.055) ** 2.4 for x in c]
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]

def razao(a, b):
    la, lb = sorted((lum(a), lum(b)), reverse=True)
    return (la + 0.05) / (lb + 0.05)

# Valores aprovados em DESIGN.md#colors (tokens escuros -> token CSS)
DESIGN = {'bg-app': '#0b1220', 'surface': '#111a2c', 'surface-sunken': '#0f172a', 'surface-inverse': '#0b1220',
          'border': '#334155', 'border-control': '#64748b', 'text': '#e2e8f0', 'text-strong': '#f8fafc',
          'text-muted': '#94a3b8', 'primary': '#38bdf8', 'primary-text-on': '#0b1220', 'link': '#60a5fa',
          'success': '#34d399', 'danger': '#f87171', 'warning': '#fbbf24', 'info': '#7dd3fc', 'card': '#c084fc',
          'success-bg': '#0f3d2e', 'danger-bg': '#4a1d24', 'warning-bg': '#4a3410', 'info-bg': '#0c3a57',
          'neutral-bg': '#273449', 'focus-ring': '#7dd3fc', 'success-text-soft': '#6ee7b7', 'warning-text-soft': '#fcd34d',
          # historia 5: pares de badge de DESIGN.md#components (badge-*-dark)
          'badge-success-bg': '#0f3d2e', 'badge-success-text': '#6ee7b7', 'badge-danger-bg': '#4a1d24',
          'badge-danger-text': '#fca5a5', 'badge-warning-bg': '#4a3410', 'badge-warning-text': '#fcd34d',
          'badge-neutral-bg': '#273449', 'badge-neutral-text': '#cbd5e1', 'badge-info-bg': '#0c3a57',
          'faixa-marca': '#f8fafc'}

# (rotulo, primeiro plano, fundo, meta) - fundo/primeiro plano sao tokens do bloco escuro ou hex
PARES = [
    ('texto sobre superficie', 'text', 'surface', 4.5),
    ('texto forte sobre campo', 'text-strong', 'field-bg', 4.5),
    ('texto atenuado sobre superficie elevada', 'text-muted', 'surface-raised', 4.5),
    ('texto atenuado sobre superficie', 'text-muted', 'surface', 4.5),
    ('texto secundario sobre cabecalho de tabela', 'text-secondary', 'surface-sunken', 4.5),
    ('primario sobre superficie', 'primary', 'surface', 4.5),
    ('link sobre superficie elevada', 'link', 'surface-raised', 4.5),
    ('sucesso sobre superficie elevada', 'success', 'surface-raised', 4.5),
    ('alerta sobre superficie elevada', 'warning', 'surface-raised', 4.5),
    ('perigo sobre superficie elevada', 'danger', 'surface-raised', 4.5),
    ('cartao sobre superficie elevada', 'card', 'surface-raised', 4.5),
    ('botao primario (texto sobre primario)', 'primary-text-on', 'primary', 4.5),
    ('texto sobre preenchimento de destaque (perigo)', 'text-on-accent', 'danger', 4.5),
    ('texto sobre preenchimento de destaque (sucesso)', 'text-on-accent', 'success', 4.5),
    ('texto sobre preenchimento de destaque (alerta)', 'text-on-accent', 'warning', 4.5),
    ('texto sobre sidebar', 'text-on-inverse', 'surface-inverse', 4.5),
    ('texto da sidebar (hover) sobre slate-800', 'text-on-inverse', 'slate-800', 4.5),
    ('texto sobre hover de tabela', 'text', 'surface-raised', 4.5),
    ('texto sobre listra de tabela', 'text', 'surface-sunken', 4.5),
    ('badge sucesso', 'badge-success-text', 'badge-success-bg', 4.5),
    ('badge perigo', 'badge-danger-text', 'badge-danger-bg', 4.5),
    ('badge alerta', 'badge-warning-text', 'badge-warning-bg', 4.5),
    ('badge neutro', 'badge-neutral-text', 'badge-neutral-bg', 4.5),
    ('badge info', 'badge-info-text', 'badge-info-bg', 4.5),
    ('badge .badge-primary', 'blue-800-text', 'blue-100', 4.5),
    ('badge .badge-purple', 'purple-800-text', 'purple-100', 4.5),
    ('cabecalho de modal: titulo', 'text-on-inverse', 'surface-inverse', 4.5),
    ('cabecalho de modal: icone (nao textual)', 'sky-400-text', 'surface-inverse', 3.0),
    ('corpo de modal: texto', 'text', 'surface', 4.5),
    ('corpo de modal: texto de dialogo', 'slate-800-text', 'surface', 4.5),
    ('rodape de modal: texto atenuado', 'text-muted', 'surface-sunken', 4.5),
    ('estado vazio: texto', 'text-muted', 'surface', 4.5),
    ('estado vazio: icone sobre disco', 'text-muted', 'neutral-bg', 4.5),
    ('estado vazio: titulo', 'slate-800-text', 'surface', 4.5),
    ('alerta de erro', 'red-800-text', 'red-50', 4.5),
    ('alerta de aviso', 'amber-800-text', 'amber-50', 4.5),
    ('alerta de sucesso', 'emerald-800-text', 'emerald-50', 4.5),
    ('alerta de info', 'blue-800-text', 'blue-50', 4.5),
    ('marca .faixa-atual sobre a trilha', 'faixa-marca', 'slate-200', 3.0),
    ('marca .faixa-atual sobre a faixa de referencia', 'faixa-marca', 'blue-300', 3.0),
    ('borda de campo sobre superficie', 'border-control', 'surface', 3.0),
    ('borda de campo sobre campo', 'border-control', 'field-bg', 3.0),
    ('anel de foco sobre superficie', 'focus-ring', 'surface', 3.0),
    ('grafico: receita sobre superficie', 'grafico-receita', 'surface', 3.0),
    ('grafico: despesa sobre superficie', 'grafico-despesa', 'surface', 3.0),
    ('grafico: patrimonio sobre superficie', 'grafico-patrimonio', 'surface', 3.0),
    ('grafico: saldo sobre superficie', 'grafico-saldo', 'surface', 3.0),
    ('grafico: cartao sobre superficie', 'grafico-cartao', 'surface', 3.0),
    ('grafico: neutro sobre superficie', 'grafico-neutro', 'surface', 3.0),
]

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--css', default='sistema/assets/css')
    ap.add_argument('--base-claro', default=None)
    a = ap.parse_args()
    falhas = 0
    claro, esc, med, imp = blocos(ler(a.css + '/admin_layout.css'))
    if imp is None:
        print('FALHA impressao: bloco @media print ausente'); falhas += 1
    elif imp != claro:
        print('FALHA impressao: tokens divergem do :root claro:', sorted(set(imp.items()) ^ set(claro.items()))[:6]); falhas += 1
    else:
        print('OK impressao: @media print repete os %d tokens do claro' % len(imp))
    if esc != med:
        print('FALHA paridade: blocos escuros divergem:', sorted(set(esc.items()) ^ set(med.items()))[:6]); falhas += 1
    else:
        print('OK paridade: %d tokens iguais em [data-tema="escuro"] e @media' % len(esc))
    for k, v in DESIGN.items():
        if esc.get(k, '').lower() != v:
            print('FALHA DESIGN.md: --%s = %s, esperado %s' % (k, esc.get(k), v)); falhas += 1
    print('OK DESIGN.md: %d tokens conferidos' % len(DESIGN))
    efetivo = dict(claro); efetivo.update(esc)
    for rot, fg, bg, meta in PARES:
        r = razao(efetivo[fg], efetivo[bg]); ok = r >= meta
        print('%s %-48s %s sobre %s = %.2f (meta %.1f)' % ('OK   ' if ok else 'FALHA', rot, efetivo[fg], efetivo[bg], r, meta))
        falhas += 0 if ok else 1
    for k, v in esc.items():
        if v.lower() in ('#ffffff', '#000000') and k not in ('text-on-accent',):
            print('FALHA: --%s usa branco/preto puro (%s)' % (k, v)); falhas += 1
    if a.base_claro:
        falhas += comparar_claro(a.css, a.base_claro)
    sys.exit(1 if falhas else 0)

def resolver(valor, tk):
    for _ in range(5):
        novo = re.sub(r'var\(--([a-z0-9-]+)\)', lambda m: tk.get(m.group(1), m.group(0)), valor)
        if novo == valor: break
        valor = novo
    return valor

def regras(css, tk):
    sem = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    sem = re.sub(r':root\[data-tema="escuro"\] \{.*?\}', '', sem, flags=re.S)
    sem = re.sub(r'@media print \{\s*html:root:not\(#impressao\) \{.*?\}\s*\}', '', sem, flags=re.S)
    sem = re.sub(r'@media \(prefers-color-scheme: dark\) \{\s*:root:not\(\[data-tema="claro"\]\) \{.*?\}\s*\}', '', sem, flags=re.S)
    out = []
    for m in re.finditer(r'([^{}]+)\{([^{}]*)\}', sem):
        sel = re.sub(r'\s+', ' ', m.group(1)).strip()
        if sel == ':root' or sel.startswith(':root '): continue
        decl = tuple(re.sub(r'\s+', ' ', resolver(d.strip(), tk)) for d in m.group(2).split(';') if d.strip())
        # declaracao neutra no claro (opacity: 1, valor inicial) serve ao escuro via token e nao conta
        neutra = tuple(d for d in decl if d != 'opacity: 1')
        if not neutra: continue
        decl = neutra
        out.append((sel, decl))
    return out

def comparar_claro(css, base):
    falhas = 0
    tk_novo = blocos(ler(css + '/admin_layout.css'))[0]
    tk_base = tokens(re.search(r':root \{(.*?)\}', re.sub(r'/\*.*?\*/', '', ler(base + '/admin_layout.css'), flags=re.S), re.S).group(1))
    for f in ('admin_layout.css', 'erp_design_system.css', 'financeiro.css'):
        n = regras(ler(css + '/' + f), tk_novo); b = regras(ler(base + '/' + f), tk_base)
        if len(n) != len(b):
            print('FALHA claro %s: %d regras vs %d' % (f, len(n), len(b))); falhas += 1; continue
        dif = [(x, y) for x, y in zip(n, b) if x != y]
        # financeiro.css: regras novas de tema (historia 3) ja existem na base; qualquer diferenca e falha
        for x, y in dif[:5]: print('  diferenca:', x[0], '\n    novo:', x[1][:3], '\n    base:', y[1][:3])
        print('%s claro %s: %d regras, %d diferencas' % ('OK   ' if not dif else 'FALHA', f, len(n), len(dif)))
        falhas += len(dif) > 0
    return falhas

if __name__ == '__main__':
    main()
