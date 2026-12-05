---
title: 'Portões de CI para segredos e JS embutido'
type: feature
ticket: '1'
created: '2026-12-05'
status: built
baseline_revision: 'd9b6e36250f49e34918a873c5d82667c65cbcbf6'
route: full
route_source: auto
risk: low
review: quick
review_source: pinned
lenses_ran:
  - quick
review_loop_iteration: 0
context:
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - .github/workflows/ci.yml
  - tools/ci/validar_php.sh
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E01-REQ-01, E01-REQ-02, E01-REQ-03, E01-REQ-04, INV-1, INV-2, INV-4, OKR-1

**Problem:** O pipeline de CI atual valida apenas sintaxe PHP e testes de domínio, sem barrar segredos ou artefatos proibidos versionados por engano no Git nem detectar erros de sintaxe JavaScript nos blocos `<script>` embutidos nas telas `sistema/*.php`.

**Approach:** Criar `tools/ci/validar_repositorio.sh` (inspeção de arquivos rastreados pelo Git) e `tools/ci/validar_js_embutido.sh` com extrator PHP 7.4+ (`tools/ci/extrair_js_embutido.php`) validando com `node --check`, integrando ambos como verificações obrigatórias no `.github/workflows/ci.yml`.

## Boundaries & Constraints

**Always:**
- `INV-1`: preservar integralmente a arquitetura atual de publicação em produção (Caddy, Docker, VM compartilhada).
- `INV-2`: manter compatibilidade estrita com PHP 7.4+ (`composer.json` platform `7.4.33`) no extrator PHP e no código validado.
- `INV-4`: garantir portões verdes antes de qualquer refatoração posterior.
- Inspecionar exclusivamente arquivos rastreados pelo Git (`git ls-files`), preservando `.env.example`, certificados públicos (`sistema/certs/globalsign_root_r46.pem`) e fixtures de teste (`tools/ci/testes_*.php`, `tools/ci/mocks_*.php`).

**Never:**
- Alterar `docker-compose.yml`, `Dockerfile`, `Caddyfile` ou qualquer arquivo de runtime em `sistema/`, `sql/` ou `docker/`.
- Antecipar escopo da story `1.2` (`Cache-Control: no-store` em `json_out()` ou regressão estrutural de `api_*.php` em `testes_seguranca.php`) ou da story `1.3` (endurecimento de `sistema/bd.php` e job MariaDB 10.5).

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E01-REQ-01 | Repositório limpo com `.env` local não rastreado | Repo atual (`.env.example`, `globalsign_root_r46.pem` e fixtures rastreados; `.env` local fora do Git) | `validar_repositorio.sh` sai com código `0` e mensagem de sucesso | Sem erro |
| E01-REQ-02 | Caminho proibido rastreado (`vendor/`, `.env`, `.key`, `id_rsa`) | Repo Git temporário com arquivo proibido adicionado ao índice | Imprime o caminho infrator e sai com código `!= 0` | Falha explícita com código `1` |
| E01-REQ-02 | Padrão de segredo em arquivo rastreado | Repo Git temporário contendo `BEGIN PRIVATE KEY`, `AIza...`, `ghp_...`, `sk-...`, `AKIA...` ou `GEMINI_API_KEY=<valor>` | Imprime o caminho infrator e sai com código `!= 0` | Falha explícita com código `1` |
| E01-REQ-03 | Extração e validação de `<script>` inline em `sistema/*.php` | 8 telas `sistema/*.php` (10 blocos inline, incluindo `<?= json_encode(...) ?>` em `index.php` e `investimentos.php`); tags `<script src=...>` e `type` não-JS | Extrai blocos inline, neutraliza tags PHP e passa em `node --check` com código `0` | Sem erro |
| E01-REQ-03 | Erro de sintaxe JS em bloco `<script>` inline | Arquivo PHP temporário com JS sintaticamente inválido em `<script>` inline | Imprime arquivo/bloco infrator e saída do `node --check`, saindo com código `!= 0` | Falha explícita com código `1` |
| E01-REQ-04 | Integração no GitHub Actions | `.github/workflows/ci.yml` em `push` ou `pull_request` para `main` | Job `sintaxe-e-testes` executa `validar_repositorio.sh` e `validar_js_embutido.sh` | Falha no step quebra o job |

</frozen-after-approval>

## Code Map

- `.github/workflows/ci.yml` (linhas 16–37) -- job `sintaxe-e-testes` em `ubuntu-latest`; adicionar os dois novos steps antes ou junto ao `validar_php.sh`.
- `tools/ci/validar_php.sh` (linhas 1–15) -- convenção de script bash (`#!/usr/bin/env bash`, `set -euo pipefail`, mensagens objetivas em PT-BR).
- `sistema/cartoes.php`, `sistema/contas.php`, `sistema/fatura_modais.php`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/index.php`, `sistema/investimentos.php`, `sistema/usuarios.php` -- 8 telas com 10 blocos `<script>` inline (`index.php` e `investimentos.php` contêm `<?= json_encode(...) ?>`). Somente leitura; não alterar.
- `.env.example` e `sistema/certs/globalsign_root_r46.pem` -- arquivos rastreados legítimos (`.pem` contém `BEGIN CERTIFICATE`, não chave privada). Somente leitura; não alterar.

## Tasks & Acceptance

**Execution:**
- [x] `tools/ci/validar_repositorio.sh` -- criar script executável (`chmod +x`) que inspeciona apenas `git ls-files` para caminhos proibidos (`vendor/`, `.env`, `.env.*` exceto `.env.example`, chaves privadas `.key`/`id_rsa`/`id_ed25519`/etc.) e padrões de segredos, ignorando `.env.example`, o próprio script e fixtures de teste (`tools/ci/testes_*.php`, `tools/ci/mocks_*.php`) -- implementa `E01-REQ-01` e `E01-REQ-02`.
- [x] `tools/ci/extrair_js_embutido.php` -- criar extrator compatível com PHP 7.4+ que recebe diretório de saída (e lista opcional de arquivos, padrão `sistema/*.php`), extrai blocos `<script>` inline pulando `src=` e `type` não-JS, neutraliza `<?= ... ?>` e `<?php ... ?>` preservando quebras de linha, e grava arquivos `.js` nomeados por origem e índice -- base de `E01-REQ-03`.
- [x] `tools/ci/validar_js_embutido.sh` -- criar script executável (`chmod +x`) que cria diretório temporário com `trap` de limpeza, executa `extrair_js_embutido.php` (via `php` local ou fallback `docker run --rm -v ... php:7.4-cli`), valida todos os blocos com `node --check` e reporta claramente arquivo/bloco em falha -- implementa `E01-REQ-03`.
- [x] `.github/workflows/ci.yml` -- adicionar steps executando `bash tools/ci/validar_repositorio.sh` e `bash tools/ci/validar_js_embutido.sh` no job `sintaxe-e-testes` -- implementa `E01-REQ-04`.
- [x] Validação positiva e negativa -- executar os checks no repositório real e testes negativos isolados em `/tmp` (repo Git com arquivo/segredo proibido e PHP com JS inválido) -- comprova todos os cenários da matriz I/O.

**Acceptance Criteria:**
- E01-REQ-01: WHEN `bash tools/ci/validar_repositorio.sh` executa no repositório limpo (mesmo com `.env` local não rastreado), o script inspeciona apenas `git ls-files` e encerra com código `0`.
- E01-REQ-02: IF `validar_repositorio.sh` detecta arquivo proibido ou padrão de segredo rastreado, THEN imprime o caminho infrator e encerra com código `!= 0`.
- E01-REQ-03: WHEN `bash tools/ci/validar_js_embutido.sh` executa sobre `sistema/*.php`, o script extrai os blocos `<script>` inline (pulando `src=` e tipos não-JS), neutraliza tags PHP e valida sintaxe com `node --check`, encerrando com código `0` (ou `!= 0` indicando o arquivo em caso de erro).
- E01-REQ-04 (OKR-1): WHEN `.github/workflows/ci.yml` roda em `push` ou `pull_request`, o job `sintaxe-e-testes` executa `validar_repositorio.sh` e `validar_js_embutido.sh` como checks obrigatórios.

## Implementation Notes

- Criados `tools/ci/validar_repositorio.sh`, `tools/ci/extrair_js_embutido.php` e `tools/ci/validar_js_embutido.sh`, e atualizado `.github/workflows/ci.yml` (job `sintaxe-e-testes`).
- Verificações positivas e negativas concluídas com sucesso (repo limpo: 659 arquivos; JS embutido: 10 blocos em 8 arquivos; `validar_php.sh`: OK; testes negativos em `/tmp` falhando com saída `1` e caminhos infratores).

## Plan Change Log

## Review Triage Log

### Pass 1 (`quick`) — high: 0, medium: 2, low: 0, false: 0, maybe-false: 0

| Finding | Verdict | Route | Evidence |
|---------|---------|-------|----------|
| `tools/ci/extrair_js_embutido.php` — `[^>]*` em `<script>` interrompe em `?>` dentro de atributos PHP (`E01-REQ-03`) | medium | patch | Verificado em `tools/ci/extrair_js_embutido.php`: `[^>]*` para no `>` de tags PHP nos atributos (padrão `asset_url()` do projeto). Corrigido via regex `(?:<\?.*?\?>\|[^>])*`. |
| `tools/ci/validar_js_embutido.sh` — fallback Docker repassa `"$@"` sem mapear caminhos para o container | medium | patch | Verificado em `tools/ci/validar_js_embutido.sh`: caminho absoluto dentro de `$PWD` ou relativo fora de `$PWD` falha no container `-w /app`. Corrigido traduzindo argumentos para caminhos válidos no container. |

## Design Notes

- **Execução do extrator PHP sem `php` no host:** `validar_js_embutido.sh` usa `php` local se disponível no `PATH`; caso contrário, executa via `docker run --rm -v "$PWD:/app" -v "$tmp_dir:$tmp_dir" -w /app php:7.4-cli php tools/ci/extrair_js_embutido.php "$tmp_dir" "$@"`. Assim funciona tanto no host de desenvolvimento (sem PHP) quanto no GitHub Actions `ubuntu-latest` (que tem `node` e `docker`).
- **Neutralização de tags PHP no JS:** `extrair_js_embutido.php` substitui `<?= ... ?>` por `null` + mesmo número de `\n` internos (mantendo expressões como `const X = <?= json_encode(...) ?>;` válidas) e `<?php ... ?>` por `/*php*/` + mesmo número de `\n` internos. Blocos `<script>` com atributo `src=` ou com `type` diferente de vazio, `text/javascript`, `application/javascript` ou `module` são ignorados.
- **Prevenção de falsos positivos em `validar_repositorio.sh`:** o script lê caminhos via `git ls-files -z`, bloqueia `vendor/`, `.env` (exceto `.env.example`), `.key`, `.p12`, `.pfx`, `id_rsa*`, `id_ed25519*`, e escaneia conteúdo de arquivos de texto rastreados (pulando `.env.example`, `tools/ci/validar_repositorio.sh`, `tools/ci/testes_*.php` e `tools/ci/mocks_*.php`) contra chaves privadas (`BEGIN ... PRIVATE KEY`) e padrões de tokens/credenciais (`AIza...`, `ghp_...`, `github_pat_...`, `sk-...`, `AKIA...`, `GEMINI_API_KEY` / `PUSH_VAPID_PRIVATE` preenchidos).

## Verification

**Commands:**
- `bash tools/ci/validar_repositorio.sh` -- expected: saída `0` no repositório limpo.
- `bash tools/ci/validar_js_embutido.sh` -- expected: saída `0`, validando os 10 blocos `<script>` inline dos 8 arquivos `sistema/*.php`.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: saída `0` (`Sintaxe PHP OK.`), incluindo `tools/ci/extrair_js_embutido.php`.
- Teste negativo `validar_repositorio.sh` em repo Git temporário (`/tmp`) com `.env` rastreado e arquivo com `BEGIN PRIVATE KEY` -- expected: imprime caminho infrator e retorna código `!= 0`.
- Teste negativo `validar_js_embutido.sh` com arquivo PHP temporário contendo `<script>function ( {</script>` -- expected: imprime arquivo infrator e retorna código `!= 0`.
