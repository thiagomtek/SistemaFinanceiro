---
title: 'Cache-Control no-store e regressão estrutural de APIs'
type: feature
ticket: '2'
created: '2026-12-05'
status: built
baseline_revision: 'f233ed95ef245197627e8e7c21ca9ea8b8090fbe'
route: oneshot
route_source: auto
risk: low
review: quick
review_source: pinned
lenses_ran:
  - quick
review_loop_iteration: 0
context:
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/servicos/FormatoService.php
  - tools/ci/testes_seguranca.php
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E01-REQ-05, E01-REQ-06, E01-REQ-07, INV-2, INV-3, INV-4, OKR-1

**Problem:** `json_out()` em `sistema/servicos/FormatoService.php` não envia `Cache-Control: no-store`, e `tools/ci/testes_seguranca.php` não verifica estruturalmente se todos os endpoints `sistema/api_*.php` cumprem o contrato `AD-2` (`$API_JSON = true` antes de `auth_check.php` e `csrf_exigir()` antes de qualquer escrita em mutações).

**Approach:** Adicionar `header('Cache-Control: no-store');` em `json_out()` (preservando payload JSON e o HTTP `419` de `csrf_exigir()`), ampliar `tools/ci/testes_seguranca.php` com validação estrutural sobre todos os `sistema/api_*.php` e testes negativos citando o arquivo ofensor, além de atualizar versão, novidades e validação.

</frozen-after-approval>

## Implementation Notes

Rota `oneshot` selecionada automaticamente: alteração focada (< 100 linhas úteis em 2 arquivos de código + 3 arquivos mecânicos de fechamento/versão), baixo risco e requisitos totalmente definidos na story 1.2.

- `sistema/servicos/FormatoService.php`: adicionado `header('Cache-Control: no-store');` em `json_out()`, mantendo intactos payload JSON e `csrf_exigir()` (HTTP `419`).
- `tools/ci/testes_seguranca.php`: adicionadas `corpo_funcao_php()` e `validar_estrutura_api()` (análise via `token_get_all`, compatível com PHP 7.4), cobrindo `E01-REQ-05`, os 9 `sistema/api_*.php` (`E01-REQ-06`) e 4 fixtures negativas citando o arquivo ofensor (`E01-REQ-07`).
- Fechamento: incrementada versão `1.18.2` (`20261205.1`) em `sistema/config_versao.php`, adicionada entrada no topo de `sistema/config_novidades.php` (horário de Brasília `05/12/2026 10:58`) e registrada validação em `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Plan Change Log

## Review Triage Log

Passagem 1 (`quick`) — vereditos: `high: 0`, `medium: 2`, `low: 0`, `false: 0`, `maybe-false: 0`.
- `medium` (`patch`): `tools/ci/testes_seguranca.php` (`validar_estrutura_api`) — regex de verbos de escrita ancorada apenas no fim (`$`) deixava passar funções de domínio prefixadas como `criar_lancamento()` e `excluir_lancamento()`; corrigido para `($|_)` e coberto por fixture negativa.
- `medium` (`patch`): `tools/ci/testes_seguranca.php` (`validar_estrutura_api`) — comparação linear de índice contra o primeiro `csrf_exigir()` aceitava escritas sem CSRF em ramos `elseif` posteriores; corrigido com pilha de escopo de chaves (`$pilhaCsrf`) e coberto por fixture negativa.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0 erros de sintaxe PHP 7.4
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_seguranca.php` -- expected: `TODOS OS TESTES PASSARAM` (exit 0)
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: `TODOS OS TESTES PASSARAM` (exit 0)
