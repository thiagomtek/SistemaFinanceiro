#!/usr/bin/env bash
# Extrai blocos <script> inline de arquivos PHP e valida sintaxe JS com `node --check`.
# Uso: bash tools/ci/validar_js_embutido.sh [arquivo1.php ...]
set -euo pipefail

if ! command -v node >/dev/null 2>&1; then
  echo "ERRO: 'node' nao encontrado no PATH." >&2
  exit 1
fi

tmp_dir="$(mktemp -d)"
trap 'rm -rf "$tmp_dir"' EXIT

if command -v php >/dev/null 2>&1; then
  php tools/ci/extrair_js_embutido.php "$tmp_dir" "$@"
else
  if ! command -v docker >/dev/null 2>&1; then
    echo "ERRO: nem 'php' nem 'docker' estao disponiveis para executar o extrator." >&2
    exit 1
  fi

  docker_args=(--rm -v "$PWD:/app" -v "$tmp_dir:$tmp_dir" -w /app)
  container_args=()
  for arg in "$@"; do
    if [ -f "$arg" ]; then
      abs_arg="$(cd "$(dirname "$arg")" && pwd)/$(basename "$arg")"
      case "$abs_arg" in
        "$PWD"/*)
          container_args+=("/app/${abs_arg#"$PWD"/}")
          ;;
        "$tmp_dir"/*)
          container_args+=("$abs_arg")
          ;;
        *)
          docker_args+=(-v "$abs_arg:$abs_arg:ro")
          container_args+=("$abs_arg")
          ;;
      esac
    else
      container_args+=("$arg")
    fi
  done

  docker run "${docker_args[@]}" php:7.4-cli php tools/ci/extrair_js_embutido.php "$tmp_dir" ${container_args[@]+"${container_args[@]}"}
fi

manifest="$tmp_dir/manifest.tsv"
if [ ! -f "$manifest" ]; then
  echo "ERRO: manifesto de extracao nao encontrado." >&2
  exit 1
fi

falhas=0
blocos=0
declare -A arquivos_vistos=()

while IFS=$'\t' read -r arquivo_js arquivo_php bloco_idx linha_inicio; do
  [ -n "$arquivo_js" ] || continue
  blocos=$((blocos + 1))
  arquivos_vistos["$arquivo_php"]=1

  if ! saida="$(node --check "$arquivo_js" 2>&1)"; then
    echo "ERRO de sintaxe JS em ${arquivo_php} (bloco ${bloco_idx}, linha ${linha_inicio}):"
    echo "$saida"
    falhas=$((falhas + 1))
  fi
done < "$manifest"

if [ "$falhas" -gt 0 ]; then
  echo "Falha na validacao de JS embutido: $falhas bloco(s) com erro." >&2
  exit 1
fi

if [ "$#" -eq 0 ]; then
  js_files=0
  for js_ext in sistema/assets/js/*.js; do
    [ -f "$js_ext" ] || continue
    js_files=$((js_files + 1))
    if ! saida="$(node --check "$js_ext" 2>&1)"; then
      echo "ERRO de sintaxe JS em ${js_ext}:"
      echo "$saida"
      falhas=$((falhas + 1))
    fi
  done
  if [ "$falhas" -gt 0 ]; then
    echo "Falha na validacao de JS embutido/assets: $falhas arquivo(s) com erro." >&2
    exit 1
  fi
fi

if [ "$#" -eq 0 ] && [ "$blocos" -eq 0 ]; then
  echo "ERRO: nenhum bloco <script> inline foi extraido." >&2
  exit 1
fi

echo "JS embutido OK ($blocos bloco(s) em ${#arquivos_vistos[@]} arquivo(s); assets JS validados)."
