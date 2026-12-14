#!/usr/bin/env bash
# Falha se admin_layout.css, erp_design_system.css ou financeiro.css tiverem literal de cor
# (#hex, rgb()/rgba(), hsl()/hsla(), color-mix() e nomes como white/black/red) fora do bloco :root de tokens. Comentarios sao ignorados.
# Uso: bash tools/ci/validar_cores_css.sh [diretorio_das_folhas]
set -euo pipefail

DIR="${1:-sistema/assets/css}"
FOLHAS=(admin_layout.css erp_design_system.css financeiro.css)
falhas=0

for nome in "${FOLHAS[@]}"; do
  arq="$DIR/$nome"
  if [ ! -f "$arq" ]; then
    echo "ERRO: folha de estilo nao encontrada: $arq" >&2
    falhas=$((falhas + 1))
    continue
  fi
  saida="$(awk -v arq="$arq" '
    { sub(/\r$/, "") }
    {
      linha = $0; limpa = ""
      while (length(linha) > 0) {
        if (emcom) {
          p = index(linha, "*/")
          if (p == 0) { linha = ""; break }
          linha = substr(linha, p + 2); emcom = 0
        } else {
          p = index(linha, "/*")
          if (p == 0) { limpa = limpa linha; linha = ""; break }
          limpa = limpa substr(linha, 1, p - 1); linha = substr(linha, p + 2); emcom = 1
        }
      }
      if (!emroot && limpa ~ /:root[^{]*\{/) { emroot = 1 }
      if (emroot) { if (limpa ~ /\}/) { emroot = 0 } ; next }
      if (limpa ~ /#[0-9a-fA-F]+([^0-9a-zA-Z_-]|$)/ || limpa ~ /(rgb|rgba|hsl|hsla|color-mix)\(/ || limpa ~ /:[^;{}]*[^-a-zA-Z0-9_](white|black|red|green|blue|gray|grey|silver|orange|yellow|purple|navy|teal|maroon)([^-a-zA-Z0-9_]|$)/) {
        t = limpa; gsub(/^[ \t]+/, "", t)
        printf "%s:%d: literal de cor fora de :root: %s\n", arq, NR, t
      }
    }
  ' "$arq")"
  if [ -n "$saida" ]; then
    echo "$saida" >&2
    falhas=$((falhas + $(printf '%s\n' "$saida" | wc -l)))
  fi
done

if [ "$falhas" -gt 0 ]; then
  echo "FALHA: $falhas literal(is) de cor fora do bloco :root. Use var(--token)." >&2
  exit 1
fi
echo "OK: nenhuma folha tem literal de cor fora de :root."
