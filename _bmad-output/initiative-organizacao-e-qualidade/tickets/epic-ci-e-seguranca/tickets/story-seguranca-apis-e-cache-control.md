---
id: 2
type: story
title: "Cache-Control no-store e regressão estrutural de APIs"
parent: "epic-ci-e-seguranca"
covers: ["E01-REQ-05", "E01-REQ-06", "E01-REQ-07"]
okrs: ["OKR-1"]
invariants: ["INV-2", "INV-3", "INV-4"]
context:
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/servicos/FormatoService.php
  - tools/ci/testes_seguranca.php
after: []
refined: true
hitl: false
risk: low
---

# Cache-Control no-store e regressão estrutural de APIs

## Description

Adiciona o header `Cache-Control: no-store` em `json_out()` e amplia `tools/ci/testes_seguranca.php` para garantir que todo `sistema/api_*.php` cumpra o contrato `AD-2` (`$API_JSON = true` antes de `auth_check.php` e `csrf_exigir()` antes de escrita em mutações).

## Requirements

- **E01-REQ-05 — Cache-Control no-store em APIs:** WHEN `json_out()` in `sistema/servicos/FormatoService.php` sends a response, the function shall emit `Cache-Control: no-store` alongside `Content-Type: application/json; charset=utf-8`.
- **E01-REQ-06 — Regressão estrutural de `api_*.php`:** WHEN `tools/ci/testes_seguranca.php` runs, the suite shall verify every `sistema/api_*.php` defines `$API_JSON = true` before `auth_check.php` and every mutating endpoint (`POST`/`PUT`/`PATCH`/`DELETE`) calls `csrf_exigir()` before any write.
- **E01-REQ-07 (OKR-1) — Falha de regressão estrutural:** IF any `sistema/api_*.php` omits `$API_JSON = true` or mutates state before `csrf_exigir()`, THEN `tools/ci/testes_seguranca.php` shall fail with the offending file path.

## Invariants & Boundaries

- Binding invariants: `INV-2` (compatibilidade PHP 7.4+), `INV-3` (isolamento por `perfil_id()`), `INV-4` (portão de testes antes de refatorar).
- Must not change: Formato de payload JSON retornado pelos 5 endpoints `GET` e pelos 4 endpoints `POST` existentes, nem o código HTTP `419` de `csrf_exigir()`.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E01-REQ-05 | Chamada a `json_out()` em `sistema/servicos/FormatoService.php` | Header `Cache-Control: no-store` presente no código/saída de `json_out()` | Teste automatizado em `testes_seguranca.php` |
| E01-REQ-06 | Todos os 9 arquivos `sistema/api_*.php` atuais | `testes_seguranca.php` valida `$API_JSON = true` antes de `auth_check.php` e `csrf_exigir()` nos 4 endpoints mutantes | Docker `php:7.4-cli php tools/ci/testes_seguranca.php` |
| E01-REQ-07 | Fixture de código API sem `$API_JSON` ou com escrita antes de `csrf_exigir()` | Função de validação estrutural retorna erro citando o arquivo | Teste unitário negativo em `testes_seguranca.php` |

Verify: Rodar `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` e `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_seguranca.php` com 0 falhas, e registrar versão/validação (`config_versao.php`, `config_novidades.php`, `VALIDACOES_FUNCIONALIDADES.md`).

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-ci-e-seguranca/epic-ci-e-seguranca.md, section Requirements
- standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md, section 2
