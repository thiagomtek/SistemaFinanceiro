---
tracker_id: ""
type: epic
title: "CI, Segurança e Endurecimento de Banco"
parent: "initiative-organizacao-e-qualidade"
covers: ["CAP-1"]
okrs: ["OKR-1"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
sources:
  - _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md
  - _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
companions: []
after: []
refined: true
status: done
risk: medium
---

# CI, Segurança e Endurecimento de Banco

## Description

Automatiza no CI as verificações de repositório e segredos, sintaxe de `<script>` inline em telas PHP, segurança estrutural de `api_*.php` e validação real contra MariaDB 10.5. Além disso, endurece `sistema/bd.php` (`AD-3`) e `json_out()` (`Cache-Control: no-store`).

## Outcome

Todo push ou PR executa portões automáticos de segurança, JS, PHP 7.4 e MariaDB 10.5 antes de qualquer alteração chegar à VM compartilhada.

## OKRs

- Contribui para **OKR-1** (definido em `initiative-organizacao-e-qualidade.md`): portões automáticos de CI (`validar_repositorio.sh`, `validar_js_embutido.sh`, `testes_seguranca.php`, MariaDB 10.5) e endurecimento de `bd.php`/`json_out()`.

## Invariants

Aplica **INV-1**, **INV-2**, **INV-3** e **INV-4** definidos na iniciativa.

## Requirements

- **E01-REQ-01 — Validação de repositório e segredos:** WHEN `bash tools/ci/validar_repositorio.sh` executes, the script shall inspect only Git-tracked files (`git ls-files`) and fail on tracked `vendor/`, `.env`, private keys, or secret patterns while allowing `.env.example` and test fixtures.
- **E01-REQ-02 — Falha explícita de repositório:** IF `validar_repositorio.sh` detects a prohibited file or secret pattern, THEN the script shall print the offending path and exit non-zero.
- **E01-REQ-03 — Validação de JS embutido em PHP:** WHEN `bash tools/ci/validar_js_embutido.sh` executes, the script shall extract inline `<script>` blocks from `sistema/*.php` (skipping `<script src=...>` and non-JS types), neutralize PHP tags (`<?= ... ?>`, `<?php ... ?>`), and validate syntax with `node --check`.
- **E01-REQ-04 (OKR-1) — Integração CI de repositório e JS:** WHEN `.github/workflows/ci.yml` runs on push or pull request, the workflow shall execute `validar_repositorio.sh` and `validar_js_embutido.sh` as required checks.
- **E01-REQ-05 — Cache-Control no-store em APIs:** WHEN `json_out()` in `sistema/servicos/FormatoService.php` sends a response, the function shall emit `Cache-Control: no-store` alongside `Content-Type: application/json; charset=utf-8`.
- **E01-REQ-06 — Regressão estrutural de `api_*.php`:** WHEN `tools/ci/testes_seguranca.php` runs, the suite shall verify every `sistema/api_*.php` defines `$API_JSON = true` before `auth_check.php` and every mutating endpoint (`POST`/`PUT`/`PATCH`/`DELETE`) calls `csrf_exigir()` before any write.
- **E01-REQ-07 (OKR-1) — Falha de regressão estrutural:** IF any `sistema/api_*.php` omits `$API_JSON = true` or mutates state before `csrf_exigir()`, THEN `tools/ci/testes_seguranca.php` shall fail with the offending file path.
- **E01-REQ-08 — Endurecimento de `sistema/bd.php` (`AD-3`):** WHEN `db()` connects with driver `mysql`, the function shall set `PDO::ATTR_TIMEOUT => 2` and execute `SET time_zone = '-03:00'` without affecting the `sqlite` driver.
- **E01-REQ-09 — Falha segura de conexão no `bd.php`:** IF `db()` fails to connect to MariaDB, THEN `db()` shall rethrow in CLI, return JSON HTTP `503` when `$API_JSON` is true, and return HTML HTTP `503` on web requests.
- **E01-REQ-10 (OKR-1) — Validação MariaDB 10.5 no CI:** WHEN `.github/workflows/ci.yml` runs, a MariaDB 10.5 service job with healthcheck shall load `sql/schema.sql` and execute every `sql/alteracoes/*.sql` file twice to prove idempotency.

## Story Coverage Matrix

| Story | Chunky Vertical Slice | Requirements Covered | Binding Invariants | OKRs Moved |
| --- | --- | --- | --- | --- |
| **1** | Portões de CI para segredos (`validar_repositorio.sh`) e JS embutido (`validar_js_embutido.sh`) | E01-REQ-01, E01-REQ-02, E01-REQ-03, E01-REQ-04 | INV-1, INV-2, INV-4 | OKR-1 |
| **2** | `Cache-Control: no-store` em `json_out()` e regressão estrutural de `api_*.php` em `testes_seguranca.php` | E01-REQ-05, E01-REQ-06, E01-REQ-07 | INV-2, INV-3, INV-4 | OKR-1 |
| **3** | Endurecimento de `sistema/bd.php` (`AD-3`) e job MariaDB 10.5 no CI validando schema e idempotência | E01-REQ-08, E01-REQ-09, E01-REQ-10 | INV-1, INV-2, INV-4 | OKR-1 |

## Done when

- `tools/ci/validar_repositorio.sh` e `tools/ci/validar_js_embutido.sh` rodando verdes no `.github/workflows/ci.yml` (`E01-REQ-01`..`E01-REQ-04`).
- `json_out()` emitindo `Cache-Control: no-store` e `tools/ci/testes_seguranca.php` validando `$API_JSON` e `csrf_exigir()` nos `sistema/api_*.php` (`E01-REQ-05`..`E01-REQ-07`).
- `sistema/bd.php` aplicando `AD-3` e job `mariadb:10.5` no CI validando `sql/schema.sql` e idempotência de `sql/alteracoes/*.sql` (`E01-REQ-08`..`E01-REQ-10`), com todas as 14 suítes `tools/ci/testes_*.php` verdes.

## Boundaries

- Non-goal: Criar workflows de deploy automático que substituam ou alterem o modelo manual/Caddy da VM compartilhada (`INV-1`).

## References

- [parent — _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md, section Capabilities]
- [companion — _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md, section Feedback loops and guardrails]
- [standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md, section 2]
