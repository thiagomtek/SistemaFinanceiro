#!/usr/bin/env python3
"""Gate de acessibilidade (historia 7 do epico tema-escuro-e-acessibilidade; E07-REQ-16/17/18).

Falha (saida 1, citando arquivo:linha) quando:
 1. uma folha base tem `outline: none|0` sem o marcador `a11y-ok:` na mesma linha (o foco precisa de substituto);
 2. admin_layout.css nao tem regra global `:focus-visible` com o token --focus-ring;
 3. alguma das tres folhas nao trata `prefers-reduced-motion` e `forced-colors`;
 4. um botao/link so de icone (classes erp-btn-acao, cli-btn-acao, btn-icone) em PHP ou JS nao tem `aria-label` estatico.
Limites: analise textual (nao renderiza); nao ve botoes montados por concatenacao fora da mesma tag, nem confere o nome
acessivel real nem a ordem de foco; isso fica na verificacao manual/emulacao de navegador.
Uso: python3 tools/ci/validar_acessibilidade.py [--css sistema/assets/css] [--fonte sistema]
"""
import argparse, glob, os, re, sys

FOLHAS = ('admin_layout.css', 'erp_design_system.css', 'financeiro.css')
TAG = re.compile(r'<(?:a|button)\b(?:<\?.*?\?>|[^>])*>', re.S)
CLASSE_ICONE = re.compile(r'\b(?:erp-btn-acao|cli-btn-acao|btn-icone)\b')

def ler(p):
    return open(p, encoding='utf-8-sig').read().replace('\r\n', '\n')

def tem_texto_visivel(txt, fim):
    # conteudo ate o fechamento do botao/link: sem tags nem icones, sobrou texto (ou eco PHP)? entao ja tem nome acessivel
    corpo = re.split(r'</(?:a|button)>', txt[fim:fim + 600], maxsplit=1)[0]
    corpo = re.sub(r'<i\b[^>]*>\s*</i>', '', corpo)
    corpo = re.sub(r'<(?!\?)[^>]*>', '', corpo)
    return bool(corpo.strip())

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--css', default='sistema/assets/css')
    ap.add_argument('--fonte', default='sistema')
    a = ap.parse_args()
    erros = []
    for nome in FOLHAS:
        p = os.path.join(a.css, nome)
        if not os.path.exists(p):
            erros.append('%s: folha ausente' % p); continue
        css = ler(p)
        for i, lin in enumerate(css.split('\n'), 1):
            if re.search(r'outline\s*:\s*(none|0)\b', lin) and 'a11y-ok:' not in lin:
                erros.append('%s:%d: outline removido sem substituto (use :focus-visible/token --focus-ring ou marque a11y-ok:)' % (p, i))
        sem = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
        for chave in ('prefers-reduced-motion', 'forced-colors'):
            if '@media (%s' % chave not in sem:
                erros.append('%s: sem @media (%s)' % (p, chave))
        if nome == 'admin_layout.css' and not re.search(r':focus-visible[^{]*\{[^}]*outline:\s*2px solid var\(--focus-ring\)', sem):
            erros.append('%s: sem regra global :focus-visible com outline de 2px em var(--focus-ring)' % p)
    arquivos = glob.glob(os.path.join(a.fonte, '*.php')) + glob.glob(os.path.join(a.fonte, 'servicos', '*.php')) + glob.glob(os.path.join(a.fonte, 'assets', 'js', '*.js'))
    for f in sorted(arquivos):
        if os.path.basename(f) == 'config_novidades.php':
            continue
        txt = ler(f)
        for m in TAG.finditer(txt):
            tag = m.group(0)
            if CLASSE_ICONE.search(tag) and 'aria-label' not in tag and not tem_texto_visivel(txt, m.end()):
                erros.append('%s:%d: botao so de icone sem aria-label' % (f, txt.count('\n', 0, m.start()) + 1))
    if erros:
        print('\n'.join(erros)); print('%d problema(s) de acessibilidade' % len(erros)); return 1
    print('OK: acessibilidade (outline, movimento reduzido, contraste forcado, foco global, botoes so de icone)'); return 0

if __name__ == '__main__':
    sys.exit(main())
