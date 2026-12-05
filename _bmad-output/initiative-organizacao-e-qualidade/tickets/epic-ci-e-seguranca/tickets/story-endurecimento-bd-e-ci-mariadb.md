---
id: 3
type: story
title: "Endurecimento de bd.php e validação MariaDB 10.5 no CI"
parent: "epic-ci-e-seguranca"
covers: ["E01-REQ-08", "E01-REQ-09", "E01-REQ-10"]
okrs: ["OKR-1"]
invariants: ["INV-1", "INV-2", "INV-4"]
context:
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/bd.php
  - .github/workflows/ci.yml
  - sql/schema.sql
after: [1]
refined: true
hitl: false
risk: medium
---

# Endurecimento de bd.php e validação MariaDB 10.5 no CI

## Description

Endurece a conexão PDO em `sistema/bd.php` (`AD-3`: timeout curto de 2s, timezone `-03:00` apenas para `mysql` e resposta HTTP `503` segura) e adiciona um job `mariadb:10.5` no `.github/workflows/ci.yml` para validar `sql/schema.sql` e a idempotência de `sql/alteracoes/*.sql`.

## Requirements

- **E01-REQ-08 — Endurecimento de `sistema/bd.php` (`AD-3`):** WHEN `db()` connects with driver `mysql`, the function shall set `PDO::ATTR_TIMEOUT => 2` and execute `SET time_zone = '-03:00'` without affecting the `sqlite` driver.
- **E01-REQ-09 — Falha segura de conexão no `bd.php`:** IF `db()` fails to connect to MariaDB, THEN `db()` shall rethrow in CLI, return JSON HTTP `503` when `$API_JSON` is true, and return HTML HTTP `503` on web requests.
- **E01-REQ-10 (OKR-1) — Validação MariaDB 10.5 no CI:** WHEN `.github/workflows/ci.yml` runs, a MariaDB 10.5 service job with healthcheck shall load `sql/schema.sql` and execute every `sql/alteracoes/*.sql` file twice to prove idempotency.

## Invariants & Boundaries

- Binding invariants: `INV-1` (preservação da publicação em produção), `INV-2` (compatibilidade PHP 7.4+ / MariaDB 10.5), `INV-4` (portão de testes antes de refatorar).
- Must not change: Nenhuma alteração nos dados ou contêineres de produção (`fin_app`, `fin_db`, Caddy); todas as 14 suítes SQLite em memória devem continuar passando integralmente.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E01-REQ-08 | `db()` com `DB_DRIVER=sqlite` (14 suítes CI) vs `DB_DRIVER=mysql` | SQLite não executa `SET time_zone`; MySQL configura `ATTR_TIMEOUT => 2` e `SET time_zone = '-03:00'` | Testes unitários + CI MariaDB |
| E01-REQ-09 | Falha simulada de conexão em CLI, `$API_JSON = true` e web HTML | CLI lança `PDOException`; API retorna JSON com HTTP `503`; Web retorna HTML com HTTP `503` | Teste automatizado em `tools/ci/` |
| E01-REQ-10 | Job `mariadb:10.5` com `sql/schema.sql` + 2 execuções de `sql/alteracoes/*.sql` | Banco sobe saudável, schema e todas as alterações rodam 2x sem erro SQL | Job `.github/workflows/ci.yml` (ou teste local com `mariadb:10.5`) |

Verify: Rodar `validar_php.sh` e todas as 14 suítes `tools/ci/testes_*.php` em Docker `php:7.4-cli` com 0 falhas, e atualizar `PADROES_ARQUITETURA_E_CODIGO.md` §4 removendo a marcação de pendência de `AD-3` junto com `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md`.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-ci-e-seguranca/epic-ci-e-seguranca.md, section Requirements
- standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md, section 4
