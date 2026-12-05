---
id: 1
type: story
title: "Portões de CI para segredos e JS embutido"
parent: "epic-ci-e-seguranca"
covers: ["E01-REQ-01", "E01-REQ-02", "E01-REQ-03", "E01-REQ-04"]
okrs: ["OKR-1"]
invariants: ["INV-1", "INV-2", "INV-4"]
context:
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - .github/workflows/ci.yml
  - tools/ci/validar_php.sh
after: []
refined: true
hitl: false
risk: low
---

# Portões de CI para segredos e JS embutido

## Description

Cria os scripts `tools/ci/validar_repositorio.sh` e `tools/ci/validar_js_embutido.sh` (com extrator PHP) e integra ambos ao `.github/workflows/ci.yml` para proteger o repositório contra segredos versionados e erros de sintaxe JS em telas PHP.

## Requirements

- **E01-REQ-01 — Validação de repositório e segredos:** WHEN `bash tools/ci/validar_repositorio.sh` executes, the script shall inspect only Git-tracked files (`git ls-files`) and fail on tracked `vendor/`, `.env`, private keys, or secret patterns while allowing `.env.example` and test fixtures.
- **E01-REQ-02 — Falha explícita de repositório:** IF `validar_repositorio.sh` detects a prohibited file or secret pattern, THEN the script shall print the offending path and exit non-zero.
- **E01-REQ-03 — Validação de JS embutido em PHP:** WHEN `bash tools/ci/validar_js_embutido.sh` executes, the script shall extract inline `<script>` blocks from `sistema/*.php` (skipping `<script src=...>` and non-JS types), neutralize PHP tags (`<?= ... ?>`, `<?php ... ?>`), and validate syntax with `node --check`.
- **E01-REQ-04 (OKR-1) — Integração CI de repositório e JS:** WHEN `.github/workflows/ci.yml` runs on push or pull request, the workflow shall execute `validar_repositorio.sh` and `validar_js_embutido.sh` as required checks.

## Invariants & Boundaries

- Binding invariants: `INV-1` (preservação da publicação em produção), `INV-2` (compatibilidade PHP 7.4+ / MariaDB 10.5), `INV-4` (portão de testes antes de refatorar).
- Must not change: Nenhuma alteração em `docker-compose.yml`, `Dockerfile`, Caddy ou arquivos de runtime em `sistema/`.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E01-REQ-01 | Repositório atual limpo de segredos rastreados | `validar_repositorio.sh` retorna código `0` e ignora `.env` local não rastreado | CLI `bash tools/ci/validar_repositorio.sh` |
| E01-REQ-02 | Arquivo rastreado de teste contendo padrão proibido (simulado em subshell/tmp) | Script imprime caminho infrator e retorna código `!= 0` | Teste negativo CLI |
| E01-REQ-03 | Todas as telas `sistema/*.php` com `<script>` inline (8 arquivos) | `validar_js_embutido.sh` extrai blocos e passa em `node --check` com saída `0` | CLI `bash tools/ci/validar_js_embutido.sh` |
| E01-REQ-04 | `.github/workflows/ci.yml` atualizado | Passos de `validar_repositorio.sh` e `validar_js_embutido.sh` presentes no job | Inspeção do YAML + execução local |

Verify: Rodar `bash tools/ci/validar_repositorio.sh`, `bash tools/ci/validar_js_embutido.sh` e `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh`, todos saindo com código 0.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-ci-e-seguranca/epic-ci-e-seguranca.md, section Requirements
- standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md, section 6
