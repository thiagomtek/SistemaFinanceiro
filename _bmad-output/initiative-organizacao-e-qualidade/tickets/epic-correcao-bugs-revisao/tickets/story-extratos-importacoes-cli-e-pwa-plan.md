---
title: 'Integridade de extratos, importações, crons CLI e PWA'
type: bugfix
ticket: '3'
created: '2026-12-06'
status: done
baseline_revision: '6c91d0272849ec1af485ce5ea0a5c61cadb7782b'
route: full
route_source: auto
risk: high
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/revisao-bugs-sistema-financeiro.md
  - sistema/documentacao/PWA_E_NOTIFICACOES_20261101.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E05-REQ-07, E05-REQ-08, INV-2, INV-3, OKR-5

**Problem:** Operações de extrato (`fatura`, `resgatar` sem conta, `rendimento` e o segundo hash de pares) não persistem `hash_unico`, `extrato_aplicar_posicoes()` cria investimentos sem transação, `ImportacaoService` diverge a contagem de `$ocorr` entre análise e aplicação, crons CLI leem `$_SESSION` sem guarda e `manifest.php`/`sw.php` possuem domínio Tailscale hardcoded e fallback offline que pode resolver para `undefined`.

**Approach:** Indexar todos os hashes de `extrato_executar()` em `extrato_hashes` (além de `lancamentos.hash_unico` quando houver lançamento, incluindo `fatura`), envolver criação + posição inicial em transação PDO, alinhar `$ocorr` no topo do loop de `importar_aplicar()`, proteger `$_SESSION` em `PushService`/`RiscoService`, derivar `$base` dinamicamente em `manifest.php` e garantir `Response` válida no `sw.php`.

## Boundaries & Constraints

**Always:** INV-2, INV-3. Manter compatibilidade com PHP 7.4+ e MariaDB 10.5. Escopar todas as consultas e chaves únicas por `perfil_id()`. Atualizar `sql/schema.sql`, `sql/alteracoes/`, `tools/ci/sqlite_schema.php` e `sistema/documentacao/ALTERACOES_DE_BANCO.md` ao adicionar tabela. Incrementar `sistema/config_versao.php`, `sistema/config_novidades.php` e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

**Never:** Não alterar arquivos fora do escopo da História 5.3 (demais achados médios pertencem à História 5.4). Não versionar credenciais nem manter domínio Tailscale hardcoded.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E05-REQ-07 | Par entre arquivos em `extrato_executar()` | `$r['hashes'] = [h0, h1]` em transferência/aplicação/resgate | Ambos `h0` e `h1` persistidos em `extrato_hashes` e detectados por `extrato_hashes_existentes()` | Reimportar apenas o 2º arquivo falha na inserção duplicada e faz rollback |
| E05-REQ-07 | `fatura`, `resgatar` sem conta e `rendimento` | `extrato_executar()` com cada operação | `fatura` grava `hash_unico` no lançamento e em `extrato_hashes`; `resgatar` sem conta e `rendimento` gravam em `extrato_hashes` | Duplicidade dispara rollback sem deixar registro órfão |
| E05-REQ-07 | Falha em `rf_posicao_inicial()` | `extrato_aplicar_posicoes()` com `inv = 'novo'` e erro em `rf_posicao_inicial()` | Transação PDO revertida; nenhum registro órfão em `investimentos` | Erro registrado em `$res['erros']` |
| E05-REQ-07 | Divergência de `$ocorr` em `ImportacaoService` | Lote com linhas puladas por `$apartirDe`, ignoradas ou com `$cartaoForcado` | `importar_analisar()` e `importar_aplicar()` geram os mesmos hashes na mesma ordem de `$ocorr` | Linhas duplicadas são detectadas igualmente nas duas funções |
| E05-REQ-08 | Crons CLI com `$_SESSION` indefinido | `push_notificar_pendentes()` e `risco_snapshot_todos()` com `unset($_SESSION)` | Executam sem Notice/Warning; restauram `$_SESSION` em `try...finally` | Exceção interna não vaza `$_SESSION` de outro usuário |
| E05-REQ-08 | `manifest.php` dinâmico e `sw.php` offline | Requisição com `HTTP_HOST` customizado e `sw.php` offline sem cache | `manifest.php` reflete esquema/host/caminho da requisição; `sw.php` sempre retorna `Response` válida (503 se ausente) | Sem `TypeError` no `respondWith` offline |

</frozen-after-approval>

## Code Map

- `sistema/servicos/ExtratoService.php` -- `extrato_hashes_existentes()` (L840-850), `extrato_marcar_hash()` (L995-1000), `extrato_executar()` (L1003-1082), `extrato_aplicar_posicoes()` (L1146-1172)
- `sistema/servicos/CartaoService.php` -- `pagar_fatura()` (L126-170): retornar `int` com ID do lançamento criado
- `sql/schema.sql`, `sql/alteracoes/20261206_extrato_hashes.sql`, `tools/ci/sqlite_schema.php`, `sistema/documentacao/ALTERACOES_DE_BANCO.md` -- Tabela `extrato_hashes` (`perfil_id`, `hash_unico` único)
- `sistema/servicos/ImportacaoService.php` -- `importar_analisar()` (L239-247) e `importar_aplicar()` (L352-429)
- `sistema/servicos/PushService.php` -- `push_notificar_pendentes()` (L211-241)
- `sistema/servicos/RiscoService.php` -- `risco_snapshot_todos()` (L397-411)
- `sistema/manifest.php` -- Montagem dinâmica de `$base` (L7) usando `requisicao_https()` de `bootstrap.php`
- `sistema/sw.php` -- Fallbacks offline em `fetch` (L32-44)
- `tools/ci/testes_extrato.php`, `tools/ci/testes_fatura_import.php`, `tools/ci/testes_push.php`, `tools/ci/testes_risco.php`, `tools/ci/testes_seguranca.php` -- Cobertura automatizada dos novos cenários

## Tasks & Acceptance

**Execution:**
- [x] `sql/schema.sql`, `sql/alteracoes/20261206_extrato_hashes.sql`, `tools/ci/sqlite_schema.php`, `sistema/documentacao/ALTERACOES_DE_BANCO.md` -- Criar tabela `extrato_hashes` idempotente (MariaDB 10.5 + SQLite) com índice único `(perfil_id, hash_unico)` -- Permitir indexar múltiplos hashes por operação e operações sem linha em `lancamentos`
- [x] `sistema/servicos/CartaoService.php` -- Fazer `pagar_fatura()` retornar o `int` `$lancId` criado -- Permitir que `extrato_executar()` grave `hash_unico` no pagamento de fatura sem query frágil
- [x] `sistema/servicos/ExtratoService.php` -- Atualizar `extrato_marcar_hashes()`, `extrato_hashes_existentes()`, `extrato_executar()` (gravar todos os itens de `$r['hashes']` em `extrato_hashes` e `lancamentos.hash_unico` quando houver `$lancId`, inclusive `fatura`, `resgatar` sem conta e `rendimento`) e envolver `extrato_aplicar_posicoes()` (`'novo'`) em transação PDO -- Garantir deduplicação completa e atomicidade
- [x] `sistema/servicos/ImportacaoService.php` -- Calcular `$base`, `$ocorr[$base]` e `$hash` no início do loop de `importar_aplicar()` sobre `$l` original antes de filtros/mutações -- Alinhar contagem e base de hash com `importar_analisar()`
- [x] `sistema/servicos/PushService.php`, `sistema/servicos/RiscoService.php` -- Usar `$guarda = $_SESSION ?? []` e garantir `try...finally { $_SESSION = $guarda; }` em `risco_snapshot_todos()` -- Eliminar notices em CLI e vazamento de sessão
- [x] `sistema/manifest.php`, `sistema/sw.php` -- Derivar `$base` dinamicamente da requisição em `manifest.php` e retornar `Response` fallback 503 em `sw.php` quando cache/rede falharem -- Remover URL Tailscale hardcoded (DEC-004) e evitar `TypeError` offline
- [x] `tools/ci/testes_extrato.php`, `tools/ci/testes_fatura_import.php`, `tools/ci/testes_push.php`, `tools/ci/testes_risco.php`, `tools/ci/testes_seguranca.php` -- Adicionar testes para todos os cenários da Matriz I/O (hashes de pares/fatura/rendimento/resgate, rollback de posição, `$ocorr` com `$apartirDe`/`$cartaoForcado`, CLI sem `$_SESSION`, e validação estática/HTTP de `manifest.php`) -- Garantir cobertura e regressão zero
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão, registrar novidades e documentar validações com evidência -- Cumprir política de entrega do projeto

**Acceptance Criteria:**
- E05-REQ-07: WHEN `extrato_executar()` conclui operação com 1 ou 2 hashes, the system shall persistir todos os hashes em `extrato_hashes` e marcar `lancamentos.hash_unico` quando houver lançamento vinculado.
- E05-REQ-07: WHEN `rf_posicao_inicial()` falha dentro de `extrato_aplicar_posicoes()`, the system shall reverter a criação do investimento na mesma transação PDO.
- E05-REQ-07: WHEN `importar_analisar()` e `importar_aplicar()` processam o mesmo lote com linhas filtradas ou `$cartaoForcado`, the system shall gerar hashes idênticos para cada linha original.
- E05-REQ-08: WHEN crons CLI executam `push_notificar_pendentes()` ou `risco_snapshot_todos()` sem sessão ativa, the system shall executar sem erro de `$_SESSION` indefinido e restaurar o estado anterior em `finally`.
- E05-REQ-08: WHEN `manifest.php` responde a qualquer host/porta ou `sw.php` trata falha offline sem cache, the system shall emitir URLs baseadas na requisição atual e retornar objeto `Response` válido.

## Implementation Notes

## Plan Change Log

## Review Triage Log

- Pass 1 (`quick`): 0 high, 0 medium, 0 low, 0 false, 0 maybe-false — nenhum achado reportado na inspeção do diff.

## Design Notes

- **`extrato_hashes` + `lancamentos.hash_unico`:** Manter `lancamentos.hash_unico` preenchido para compatibilidade com consultas existentes e usar `extrato_hashes` (`INSERT INTO extrato_hashes (perfil_id, hash_unico) VALUES (?, ?)`) para indexar ambos os hashes de pares (`$r['hashes'][0]` e `[1]`) e operações sem lançamento (`resgatar` sem conta, `aplicar` sem conta, `rendimento`). Inserção direta sem `IGNORE` garante erro de chave duplicada e rollback automático em reexecução.
- **Alinhamento de `$ocorr` em `ImportacaoService`:** Calcular `$base = importar_hash($l, 0)`, incrementar `$ocorr[$base]` e gerar `$hash = importar_hash($l, $ocorr[$base])` antes do `if ($apartirDe ...)` e antes de `$cartaoForcadoRow` sobrescrever `$l['conta']`/`$l['tipo']`.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0 erros de sintaxe
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_extrato.php` -- expected: exit 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_fatura_import.php` -- expected: exit 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_push.php` -- expected: exit 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_risco.php` -- expected: exit 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_seguranca.php` -- expected: exit 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: exit 0
