#!/usr/bin/env bash
# Testes automatizados (positivos e negativos) dos portoes de CI:
# - tools/ci/validar_repositorio.sh
# - tools/ci/validar_js_embutido.sh + tools/ci/extrair_js_embutido.php
# - tools/ci/validar_cores_css.sh
# - tools/ci/validar_acessibilidade.py
# Uso: bash tools/ci/testes_ci_gates.sh
set -euo pipefail

REPO_ROOT="$(pwd)"
TMP_BASE="$(mktemp -d)"
trap 'rm -rf "$TMP_BASE"' EXIT

falhas=0
ok() {
  local cond="$1"
  local msg="$2"
  if [ "$cond" -eq 1 ]; then
    echo "  [ok] $msg"
  else
    echo "  [FALHA] $msg"
    falhas=$((falhas + 1))
  fi
}

echo "== validar_repositorio.sh (positivos e negativos)"

# 1. Repo limpo com .env.example (deve passar) e .env nao rastreado (ignorado)
r_limpo="$TMP_BASE/repo_limpo"
mkdir -p "$r_limpo"
(
  cd "$r_limpo"
  git init -q
  printf 'DB_PASS=\nGEMINI_API_KEY=\n' > .env.example
  printf 'DB_PASS=segredo_local_nao_rastreado\n' > .env
  git add .env.example
)
if (cd "$r_limpo" && bash "$REPO_ROOT/tools/ci/validar_repositorio.sh" >/dev/null 2>&1); then
  ok 1 "repo limpo com .env.example rastreado e .env local ignorado passa"
else
  ok 0 "repo limpo com .env.example rastreado e .env local ignorado passa"
fi

# 2. Arquivo .env rastreado deve falhar citando o caminho
r_env="$TMP_BASE/repo_env"
mkdir -p "$r_env"
(cd "$r_env" && git init -q && echo "X=1" > .env && git add -f .env)
saida="$(cd "$r_env" && bash "$REPO_ROOT/tools/ci/validar_repositorio.sh" 2>&1 || true)"
rc=0
(cd "$r_env" && bash "$REPO_ROOT/tools/ci/validar_repositorio.sh" >/dev/null 2>&1) || rc=$?
ok "$([ "$rc" -ne 0 ] && [[ "$saida" == *".env"* ]] && echo 1 || echo 0)" ".env rastreado falha citando .env"

# 3. Diretorio vendor/ e chave privada em maiusculas (.KEY) devem falhar
r_caminhos="$TMP_BASE/repo_caminhos"
mkdir -p "$r_caminhos/vendor"
(cd "$r_caminhos" && git init -q && echo "ok" > vendor/a.php && echo "ok" > CERT.KEY && git add -f vendor/a.php CERT.KEY)
saida="$(cd "$r_caminhos" && bash "$REPO_ROOT/tools/ci/validar_repositorio.sh" 2>&1 || true)"
rc=0
(cd "$r_caminhos" && bash "$REPO_ROOT/tools/ci/validar_repositorio.sh" >/dev/null 2>&1) || rc=$?
ok "$([ "$rc" -ne 0 ] && [[ "$saida" == *"vendor/a.php"* ]] && [[ "$saida" == *"CERT.KEY"* ]] && echo 1 || echo 0)" "vendor/ e extensao .KEY maiuscula falham citando os caminhos"

# 4. Segredos em conteudo (PEM, token, DB_PASS preenchido) devem falhar
r_seg="$TMP_BASE/repo_segredos"
mkdir -p "$r_seg"
(
  cd "$r_seg"
  git init -q
  printf '%s%s\n' '-----BEGIN ' 'PRIVATE KEY-----' > a.txt
  printf '%s%s\n' 'AIza' '0123456789abcdefghij012345' > b.txt
  printf '%s%s\n' 'DB_PASS=' 'SenhaSecreta12345' > c.conf
  git add a.txt b.txt c.conf
)
saida="$(cd "$r_seg" && bash "$REPO_ROOT/tools/ci/validar_repositorio.sh" 2>&1 || true)"
rc=0
(cd "$r_seg" && bash "$REPO_ROOT/tools/ci/validar_repositorio.sh" >/dev/null 2>&1) || rc=$?
ok "$([ "$rc" -ne 0 ] && [[ "$saida" == *"a.txt"* ]] && [[ "$saida" == *"b.txt"* ]] && [[ "$saida" == *"c.conf"* ]] && echo 1 || echo 0)" "chave PEM, token API e DB_PASS preenchido falham citando os arquivos"

echo "== validar_js_embutido.sh (positivos e negativos)"

# 5. Fixture PHP valida com <?= ?>, <script src>, <script type="application/json"> e <script data-src>
php_ok="$TMP_BASE/tela_valida.php"
cat > "$php_ok" <<'PHP'
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
<script type="application/json">{ invalido js mas nao-js }</script>
<script data-src="ignorar-nao">
const dados = <?= json_encode(['ok' => true]) ?>;
<?php if (true): ?>
console.log(dados);
<?php endif; ?>
</script>
PHP
saida="$(bash "$REPO_ROOT/tools/ci/validar_js_embutido.sh" "$php_ok" 2>&1 || true)"
rc=0
bash "$REPO_ROOT/tools/ci/validar_js_embutido.sh" "$php_ok" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -eq 0 ] && [[ "$saida" == *"1 bloco(s)"* ]] && echo 1 || echo 0)" "fixture PHP valida (com data-src, tags PHP e script src/json ignorados) valida exatamente 1 bloco"

# 6. Fixture PHP com erro de sintaxe JS deve falhar citando o arquivo
php_err="$TMP_BASE/tela_invalida.php"
cat > "$php_err" <<'PHP'
<script>
const quebrado = ;
</script>
PHP
saida="$(bash "$REPO_ROOT/tools/ci/validar_js_embutido.sh" "$php_err" 2>&1 || true)"
rc=0
bash "$REPO_ROOT/tools/ci/validar_js_embutido.sh" "$php_err" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -ne 0 ] && [[ "$saida" == *"tela_invalida.php"* ]] && echo 1 || echo 0)" "fixture PHP com JS invalido falha citando o arquivo"

echo ""
echo "== validar_cores_css.sh (positivos e negativos)"

# 7. Folhas reais do repositorio passam (sem literal de cor fora de :root)
saida="$(bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$REPO_ROOT/sistema/assets/css" 2>&1 || true)"
rc=0
bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$REPO_ROOT/sistema/assets/css" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -eq 0 ] && echo 1 || echo 0)" "folhas reais do repositorio passam no gate de cores"

# 8. Hex fora de :root em financeiro.css falha citando arquivo e linha; hex em :root e em comentario passa
css_dir="$TMP_BASE/css"
mkdir -p "$css_dir"
for f in admin_layout.css erp_design_system.css financeiro.css; do
  printf '/* cor em comentario #123456 */\n:root {\n  --x: #112233;\n}\n.a { color: var(--x); }\n' > "$css_dir/$f"
done
rc=0
bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$css_dir" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -eq 0 ] && echo 1 || echo 0)" "hex dentro de :root e de comentario nao falha"
printf '/* ok */\n.a { color: var(--x); }\n.b { border: 1px solid #123456; }\n' > "$css_dir/financeiro.css"
saida="$(bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$css_dir" 2>&1 || true)"
rc=0
bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$css_dir" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -ne 0 ] && [[ "$saida" == *"financeiro.css:3:"* ]] && echo 1 || echo 0)" "hex #123456 fora de :root falha citando financeiro.css e a linha 3"
printf '.b { background: rgba(0, 0, 0, .1); }\n' > "$css_dir/erp_design_system.css"
saida="$(bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$css_dir" 2>&1 || true)"
ok "$([[ "$saida" == *"erp_design_system.css:1:"* ]] && echo 1 || echo 0)" "rgba() fora de :root falha citando erp_design_system.css:1"
printf '.b { background: white; }\n' > "$css_dir/erp_design_system.css"
saida="$(bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$css_dir" 2>&1 || true)"
ok "$([[ "$saida" == *"erp_design_system.css:1:"* ]] && echo 1 || echo 0)" "cor nomeada (white) fora de :root falha citando erp_design_system.css:1"
printf '.b { color: color-mix(in srgb, red, blue); }\n' > "$css_dir/erp_design_system.css"
saida="$(bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$css_dir" 2>&1 || true)"
ok "$([[ "$saida" == *"erp_design_system.css:1:"* ]] && echo 1 || echo 0)" "color-mix() fora de :root falha citando erp_design_system.css:1"
printf '.a { color: var(--x); }\n' > "$css_dir/financeiro.css"
printf '.b { color: var(--x); transition: color .2s; background: transparent; }\n.red-alert { margin: 0; }\n' > "$css_dir/erp_design_system.css"
rc=0
bash "$REPO_ROOT/tools/ci/validar_cores_css.sh" "$css_dir" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -eq 0 ] && echo 1 || echo 0)" "transparent, var() e classes com nome de cor nao falham"

echo ""
echo "== validar_acessibilidade.py (positivos e negativos)"

rc=0
python3 "$REPO_ROOT/tools/ci/validar_acessibilidade.py" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -eq 0 ] && echo 1 || echo 0)" "repositorio real passa no gate de acessibilidade"

a11y="$TMP_BASE/a11y"
mkdir -p "$a11y/css" "$a11y/src/servicos" "$a11y/src/assets/js"
for f in admin_layout.css erp_design_system.css financeiro.css; do
  printf '@media (prefers-reduced-motion: reduce) { * { transition: none; } }\n@media (forced-colors: active) { :focus-visible { outline: 2px solid Highlight; } }\n' > "$a11y/css/$f"
done
printf ':focus-visible, a:focus-visible { outline: 2px solid var(--focus-ring); }\n' >> "$a11y/css/admin_layout.css"
printf '<a class="erp-btn-acao" title="Editar" aria-label="Editar"><i class="fa fa-pencil"></i></a>\n<a class="btn-icone"><i class="fa fa-check"></i> Pagar</a>\n' > "$a11y/src/ok.php"
rc=0
python3 "$REPO_ROOT/tools/ci/validar_acessibilidade.py" --css "$a11y/css" --fonte "$a11y/src" >/dev/null 2>&1 || rc=$?
ok "$([ "$rc" -eq 0 ] && echo 1 || echo 0)" "fixture com foco, movimento, contraste forcado e botoes nomeados passa"

printf '.x:focus { outline: none; }\n' >> "$a11y/css/erp_design_system.css"
saida="$(python3 "$REPO_ROOT/tools/ci/validar_acessibilidade.py" --css "$a11y/css" --fonte "$a11y/src" 2>&1 || true)"
ok "$([[ "$saida" == *"erp_design_system.css:3:"* && "$saida" == *"outline"* ]] && echo 1 || echo 0)" "outline: none sem substituto falha citando arquivo e linha"

printf '<button class="erp-btn-acao" title="Excluir"><i class="fa fa-trash"></i></button>\n' > "$a11y/src/ruim.php"
saida="$(python3 "$REPO_ROOT/tools/ci/validar_acessibilidade.py" --css "$a11y/css" --fonte "$a11y/src" 2>&1 || true)"
ok "$([[ "$saida" == *"ruim.php:1:"* ]] && echo 1 || echo 0)" "botao so de icone sem aria-label falha citando arquivo e linha"

printf '<a href="x" class="btn btn-sm"><i class="fa fa-print"></i></a>\n' > "$a11y/src/ruim.php"
saida="$(python3 "$REPO_ROOT/tools/ci/validar_acessibilidade.py" --css "$a11y/css" --fonte "$a11y/src" 2>&1 || true)"
ok "$([[ "$saida" == *"ruim.php:1:"* ]] && echo 1 || echo 0)" "link so de icone com outra classe (btn btn-sm) sem aria-label falha"
printf '<a href="x" class="btn"><i class="fa fa-print"></i> Imprimir</a>\n<a href="x" aria-label="Imprimir"><i class="fa fa-print"></i></a>\n' > "$a11y/src/ruim.php"
saida="$(python3 "$REPO_ROOT/tools/ci/validar_acessibilidade.py" --css "$a11y/css" --fonte "$a11y/src" 2>&1 || true)"
ok "$([[ "$saida" != *"ruim.php"* ]] && echo 1 || echo 0)" "icone com texto ou com aria-label passa"

d="$TMP_BASE/contraste"
mkdir -p "$d"
cp "$REPO_ROOT"/sistema/assets/css/*.css "$d/"
saida="$(python3 "$REPO_ROOT/tools/ci/validar_tema_escuro.py" --css "$d" 2>&1 || true)"
ok "$([[ "$saida" != *"FALHA"* ]] && echo 1 || echo 0)" "verificador de contraste passa nas folhas reais"
sed -i '0,/--focus-ring: #7dd3fc/s//--focus-ring: #1e293b/' "$d/admin_layout.css"
saida="$(python3 "$REPO_ROOT/tools/ci/validar_tema_escuro.py" --css "$d" 2>&1 || true)"
ok "$([[ "$saida" == *"FALHA anel de foco sobre superficie"* ]] && echo 1 || echo 0)" "par de tokens abaixo da meta falha nomeando o par (anel de foco sobre superficie)"

echo ""
if [ "$falhas" -gt 0 ]; then
  echo "$falhas FALHA(S)"
  exit 1
fi
echo "TODOS OS TESTES PASSARAM"
exit 0
