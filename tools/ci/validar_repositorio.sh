#!/usr/bin/env bash
# Valida arquivos rastreados pelo Git contra caminhos proibidos e padroes de segredos.
# Uso: bash tools/ci/validar_repositorio.sh
set -euo pipefail

if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  echo "ERRO: diretorio atual nao e um repositorio Git." >&2
  exit 1
fi

falhas=0
inspecionados=0

eh_caminho_proibido() {
  local f="$1"

  # Diretorio vendor/ versionado
  if [[ "$f" == vendor/* || "$f" == */vendor/* ]]; then
    echo "diretorio vendor/ versionado"
    return 0
  fi

  # Arquivos .env (exceto .env.example)
  if [[ "$f" =~ (^|/)\.env(\.[^/]+)?$ ]] && [[ ! "$f" =~ (^|/)\.env\.example$ ]]; then
    echo "arquivo .env versionado"
    return 0
  fi

  # Chaves privadas por extensao ou nome padrao SSH (case-insensitive)
  local f_lower="${f,,}"
  if [[ "$f_lower" =~ \.(key|p12|pfx)$ ]]; then
    echo "arquivo de chave privada versionado"
    return 0
  fi
  if [[ "$f_lower" =~ (^|/)(id_rsa|id_ed25519|id_ecdsa|id_dsa)([^/]*)?$ ]] && [[ ! "$f_lower" =~ \.pub$ ]]; then
    echo "chave privada SSH versionada"
    return 0
  fi

  return 1
}

deve_pular_conteudo() {
  local f="$1"

  case "$f" in
    .env.example|*/.env.example)
      return 0
      ;;
    tools/ci/validar_repositorio.sh)
      return 0
      ;;
    tools/ci/mocks_*.php)
      return 0
      ;;
  esac

  return 1
}

# Padroes de segredos (ERE)
readonly PADRAO_CHAVE_PRIVADA='-----BEGIN ([A-Z0-9 ]+ )?PRIVATE KEY-----'
readonly PADRAO_TOKENS='(AIza[0-9A-Za-z_-]{20,}|ghp_[0-9A-Za-z]{20,}|github_pat_[0-9A-Za-z_]{20,}|sk-(proj-)?[0-9A-Za-z_-]{20,}|AKIA[0-9A-Z]{16})'
readonly PADRAO_ENV_SEGREDO='^[[:space:]]*(export[[:space:]]+)?(GEMINI_API_KEY|PUSH_VAPID_PRIVATE|DB_PASS|ERP_DB_PASS|MYSQL_ROOT_PASSWORD|MYSQL_PASSWORD)[[:space:]]*=[[:space:]]*["'\'']?[A-Za-z0-9_./+=-]{8,}["'\'']?[[:space:]]*(#.*)?$'

while IFS= read -r -d '' f; do
  inspecionados=$((inspecionados + 1))

  if motivo="$(eh_caminho_proibido "$f")"; then
    echo "ERRO [caminho proibido]: $f ($motivo)"
    falhas=$((falhas + 1))
    continue
  fi

  if [ ! -f "$f" ] || deve_pular_conteudo "$f"; then
    continue
  fi

  if grep -IqE -e "$PADRAO_CHAVE_PRIVADA" -- "$f"; then
    echo "ERRO [segredo detectado]: $f (chave privada PEM)"
    falhas=$((falhas + 1))
    continue
  fi

  if grep -IqE -e "$PADRAO_TOKENS" -- "$f"; then
    echo "ERRO [segredo detectado]: $f (padrao de token/chave de API)"
    falhas=$((falhas + 1))
    continue
  fi

  if grep -IqE -e "$PADRAO_ENV_SEGREDO" -- "$f"; then
    echo "ERRO [segredo detectado]: $f (variavel sensivel preenchida)"
    falhas=$((falhas + 1))
    continue
  fi
done < <(git ls-files -z)

if [ "$falhas" -gt 0 ]; then
  echo "Falha na validacao do repositorio: $falhas ocorrencia(s) encontrada(s)." >&2
  exit 1
fi

echo "Repositorio OK ($inspecionados arquivo(s) rastreado(s) verificado(s))."
