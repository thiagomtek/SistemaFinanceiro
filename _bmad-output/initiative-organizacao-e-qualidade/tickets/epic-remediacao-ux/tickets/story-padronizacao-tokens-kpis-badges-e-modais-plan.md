---
title: 'Padronização de tokens (38px, KPIs, .erp-switch, .erp-badge, modais e paginação)'
type: feature
ticket: '4'
created: '2026-12-06'
status: done
baseline_revision: '90e882016b06a51ab223721d45fa0a2287b2436b'
route: full
route_source: auto
risk: medium
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
followup_review_recommended: false
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/index.php
  - sistema/projecao.php
  - sistema/assets/js/projecao.js
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/lancamentos.php
  - sistema/fatura.php
  - sistema/fatura_modais.php
  - sistema/categorias.php
  - sistema/cartoes.php
  - sistema/importar_extrato.php
  - sistema/importar_fatura.php
  - sistema/usuarios.php
  - sistema/assets/js/app.js
warnings: []
deferred: []
---

<intent-contract>

## Intent

**Traces:** E06-REQ-08, E06-REQ-09, E06-REQ-10, E06-REQ-11, INV-1, INV-2, INV-3, INV-4, OKR-6

**Problem:** Telas e modais ainda possuem controles fora da altura padrão de `38px`, paginação inicial em `25` sem aviso de truncamento acima de `5000` em `lancamentos.php`, KPIs sem `.kpi-icone` ou com grades de 5 cards desbalanceadas, checkboxes/badges legados, cabeçalho `#dc2626` em `#modal-excluir`, tabela clonada/wrappers mortos em `cartoes.php` e vazamento de clique no backdrop sobre `ERP.confirm`.

**Approach:** Padronizar todas as barras, selects de paginação, KPIs (incluindo `.kpi-grid-5`), `.erp-switch`/`.erp-checkbox`, `.erp-badge`, `.erp-btn-acao`, modais (`#0f172a`, `.form-grid`, `.card-tools`) e proteção de backdrop em `app.js`, sem alterar `admin_layout.css` ou `erp_design_system.css`.

## Boundaries & Constraints

**Always:** `INV-1` (preservar publicação `Caddy -> fin_app -> fin_db` na VM compartilhada), `INV-2` (compatibilidade PHP 7.4+ e MariaDB 10.5), `INV-3` (escopo por `perfil_id()`), `INV-4` (suítes `tools/ci/testes_dominio.php`, `validar_php.sh` e `validar_js_embutido.sh` verdes). Seguir `sistema/documentacao/PADROES_INTERFACE.md`.

**Never:** Nunca alterar `sistema/assets/css/admin_layout.css` nem `sistema/assets/css/erp_design_system.css`. Não alterar regras de cálculo nos `*Service.php`. Não reintroduzir `.small-box`, `.vazio` ou tabelas clonadas com `.fat-extra`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
| --- | --- | --- | --- | --- |
| E06-REQ-08 | Paginação em `lancamentos.php` | Acesso sem `?pp=` ou com `?pp=todos` e `$tot['n'] > 5000` | Inicia em `10` itens por página; com `todos` e `> 5000`, exibe alerta explícito de limite de 5.000 registros | Fallback seguro para `'10'` em `pp` inválido |
| E06-REQ-08 | Controles de filtro e paginação | `.filtros` e `<select>` de paginação em `app.js` | Controles em `38px` e `<select>` com `.form-control` | Sem erro esperado |
| E06-REQ-09 | KPIs, switches e badges | `index.php`, `fatura.php`, `cenario.php`, `projecao.js`, `importar_*`, `lancamentos.php`, `cartoes.php`, `usuarios.php`, `login.php` | `.kpi-icone` presente, `.kpi-grid-5` equilibrado, `.erp-switch`/`.erp-checkbox` e `.erp-badge` sem `.badge` legado | Fallback `neutral` no lugar de `secondary` |
| E06-REQ-10 | Modais, tabelas e backdrop | `#modal-excluir`, `categorias.php`, `fatura_modais.php`, `cartoes.php`, `usuarios.php`, `ERP.confirm` sobre `.modal` | `#modal-excluir` com `#0f172a`, `.card-tools`, `.form-grid`, sem `#modal-faturas` clonado, `table-hover` e clique no backdrop ignorado quando `.erp-modal` está visível | Sem fechamento acidental do modal subjacente |

</intent-contract>

## Code Map

- `sistema/assets/css/financeiro.css` -- L100: `.kpi-grid`; adicionar `.kpi-grid-5` (5 colunas em desktop, responsivo abaixo de 1200px) e ajuste de `.filtros .erp-checkbox`.
- `sistema/assets/js/app.js` -- L55-58 (proteção de clique no backdrop quando `.modal.erp-modal.in, .modal.erp-modal.show` está aberto) e L380 (`<select class="form-control" ...>` na paginação).
- `sistema/index.php` -- L65 (`height:32px` -> `38px`) e L129-132 (KPIs de saldo por conta com `.kpi-icone` e sem `font-size:18px`).
- `sistema/projecao.php` & `sistema/assets/js/projecao.js` -- `projecao.php:13,15` (`.erp-checkbox`, remover `height:36px`); `projecao.js:35` (remover `fontSize = '17px'` em `#k-final`).
- `sistema/cenario.php` & `sistema/assets/js/cenario.js` -- `cenario.php:10,15,50` (remover `height:36px`, usar `.kpi-grid-5`, migrar `#pf-padrao` para `.erp-switch`).
- `sistema/lancamentos.php` -- L67-70 (`pp` padrão `'10'` e aviso de truncamento quando `$tot['n'] > 5000`), L225 (`height:36px`), L266/307/394/429-433 (`.erp-checkbox`/`.erp-switch`), L286/309-311 (`.erp-badge`), L292/329-334 (`.erp-btn-acao`), L414 (remover `style="background:#dc2626"` de `#modal-excluir`).
- `sistema/fatura.php` & `sistema/fatura_modais.php` -- `fatura.php:108-125` (remover `height:36px`, usar `.kpi-grid-5`); `fatura_modais.php:8-27` (`.form-grid` nos modais).
- `sistema/categorias.php` -- L89 (`.card-tools` em `+ Nova categoria`), L107-109 (`.erp-btn-acao`), L126-134 (`.form-grid` em `#modal-cat`).
- `sistema/cartoes.php` -- L139-147 (remover card vazio só com header), L164-178 (remover `$visiveis`/`$ultimaPaga` mortos), L188-191/226-230 (`.erp-btn-acao`), L199/224 (`.erp-badge`), L241/250-281 (remover `#modal-faturas` clonado), L287-295 (`Nome` dentro de `.form-grid.span-2`).
- `sistema/importar_extrato.php` & `sistema/importar_fatura.php` -- KPIs com `.kpi-icone` e sem `font-size` inline, `.erp-badge` (`neutral` em vez de `secondary`), `.erp-checkbox`, remover `height:32px` inline, `.erp-btn-acao.btn-acao-excluir` em `importar_extrato.php:346`.
- `sistema/usuarios.php`, `sistema/login.php`, `sistema/contas.php`, `sistema/investimentos.php` -- `usuarios.php`: `.erp-checkbox`/`.erp-switch`, `table-hover`, remover `height:32px`/`38px` inline, `.erp-btn-acao`; `login.php:82`: `.erp-checkbox`; `contas.php:130-136` e `investimentos.php:161-169`: unificar `.erp-btn-acao`.
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Registro obrigatório da entrega.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/assets/css/financeiro.css`, `sistema/assets/js/app.js` -- Adicionar `.kpi-grid-5` responsivo e suporte a `.erp-checkbox` em `.filtros` (`financeiro.css`); proteger clique de backdrop em `app.js:55-58` quando `.erp-modal` estiver visível e adicionar `.form-control` ao `<select>` de paginação em `app.js:380` -- Base de tokens, paginação e proteção de `ERP.confirm` (`E06-REQ-08`, `E06-REQ-09`, `E06-REQ-10`).
- [x] `sistema/index.php`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `sistema/cenario.php` -- Padronizar alturas `38px` (removendo `height:32px`/`36px`), completar `.kpi-icone` em `index.php:129-132`, remover `fontSize = '17px'` em `projecao.js:35`, aplicar `.kpi-grid-5` em `cenario.php:15` e migrar checkboxes (`#p-media`, `#pf-padrao`) para `.erp-checkbox`/`.erp-switch` -- Cumpre `E06-REQ-08` e `E06-REQ-09`.
- [x] `sistema/lancamentos.php` -- Alterar `pp` padrão para `'10'` e adicionar alerta de truncamento quando `$pp === 'todos'` e `$tot['n'] > 5000`; remover `height:36px` (L225) e `style="background:#dc2626"` em `#modal-excluir` (L414); migrar `.badge` -> `.erp-badge`, checkboxes -> `.erp-checkbox`/`.erp-switch` e `.cli-btn-acao` -> `.erp-btn-acao` -- Cumpre `E06-REQ-08`, `E06-REQ-09` e `E06-REQ-10`.
- [x] `sistema/fatura.php`, `sistema/fatura_modais.php`, `sistema/categorias.php`, `sistema/cartoes.php` -- Remover `height:36px` e aplicar `.kpi-grid-5` em `fatura.php`; usar `.form-grid` em `fatura_modais.php`, `categorias.php` e `cartoes.php`; adicionar `.card-tools` em `categorias.php:89`; remover card vazio, `$visiveis` morto e `#modal-faturas` clonado em `cartoes.php`; migrar `.badge` -> `.erp-badge` e `.cli-btn-acao` -> `.erp-btn-acao` -- Cumpre `E06-REQ-08`, `E06-REQ-09` e `E06-REQ-10`.
- [x] `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/usuarios.php`, `sistema/login.php`, `sistema/contas.php`, `sistema/investimentos.php` -- Adicionar `.kpi-icone` e remover `font-size` inline dos KPIs de importação; remover `height:32px` inline; migrar `.badge` (`secondary` -> `neutral`) para `.erp-badge`, checkboxes para `.erp-checkbox`/`.erp-switch`; adicionar `table-hover` em `usuarios.php`; unificar ações em `.erp-btn-acao` -- Cumpre `E06-REQ-08`, `E06-REQ-09` e `E06-REQ-10`.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão/build, registrar entrada no topo de `config_novidades.php` (`America/Sao_Paulo`) e registrar validação -- Cumpre política do projeto e `E06-REQ-11`.

**Acceptance Criteria:**
- E06-REQ-08: WHEN filter bars and table pagination render across the target screens, controls shall align at `38px` without `height:32px`/`36px` overrides, `<select>` shall carry `.form-control`, and `lancamentos.php` shall default to `10` items and warn when `todos` exceeds `5000`.
- E06-REQ-09: WHEN KPIs, checkboxes, toggles, and badges render, cards shall include `.kpi-icone` at uniform `20px` values, 5-KPI rows shall use `.kpi-grid-5`, and legacy `.badge`/raw checkboxes shall be replaced by `.erp-badge`, `.erp-switch`, and `.erp-checkbox`.
- E06-REQ-10: WHEN modals, cards, and tables render in `lancamentos.php`, `categorias.php`, `fatura_modais.php`, `cartoes.php`, and `usuarios.php`, `#modal-excluir` shall use `#0f172a`, forms/cards shall use `.form-grid`/`.card-tools`, `cartoes.php` shall omit dead wrappers and cloned `#modal-faturas`, `usuarios.php` shall use `table-hover`, and `app.js` shall ignore backdrop clicks while `.erp-modal` is open.
- E06-REQ-11: WHEN Slice 4 completes, `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php`, and `validar_repositorio.sh` shall exit `0`.

## Implementation Notes

## Plan Change Log

## Review Triage Log

### 2026-12-06 — Review pass
- verdicts: 1 findings — high 0, medium 0, low 1, false 0, maybe-false 0
- findings:
  - `low` `patch` `sistema/fatura.php:121-124`, `sistema/cartoes.php:134` — Cinco `.kpi-valor` mantinham `style="font-size:18px"` inline em vez do token padrão de `20px` (`E06-REQ-09` / `PADROES_INTERFACE.md` § 2); removido `style="font-size:18px"` em ambos os arquivos.

## Design Notes

- **`.kpi-grid-5` em `financeiro.css`:** Definir `.kpi-grid-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }` com fallback `@media (max-width: 1199px)` para `repeat(auto-fit, minmax(220px, 1fr))`, mantendo 5 cards na mesma linha em desktop sem quebrar o padrão de 4 colunas das demais telas.
- **`app.js` backdrop vs `ERP.confirm`:** Em `app.js:55`, antes de fechar `alvo`, verificar `if (document.querySelector('.modal.erp-modal.in, .modal.erp-modal.show')) { return; }` (espelhando a proteção já existente em `keydown` `Escape` na linha 63).

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: `Sintaxe PHP OK.` (exit 0)
- `bash tools/ci/validar_js_embutido.sh` -- expected: `JS embutido OK` (exit 0)
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: `TODOS OS TESTES PASSARAM` (exit 0)
- `bash tools/ci/validar_repositorio.sh` -- expected: `Repositorio OK` (exit 0)

**Manual checks (if no CLI):**
- Conferir alinhamento de `.filtros` (`38px`), KPIs (`.kpi-icone`, 5 colunas), `#modal-excluir` (`#0f172a`), `ERP.confirm` sobre `.fin-modal` e paginação em `lancamentos.php`.

## Auto Run Result

Status: built

- **Summary:** Implementado o Slice 4 da auditoria de UX (`E06-REQ-08`, `E06-REQ-09`, `E06-REQ-10`, `E06-REQ-11`) padronizando controles em `38px`, paginação inicial em `10` com alerta acima de `5000` em `lancamentos.php`, `.kpi-icone` e `.kpi-grid-5`, `.erp-switch`/`.erp-checkbox`/`.erp-badge`/`.erp-btn-acao`, `#modal-excluir` (`#0f172a`), `.card-tools`/`.form-grid`, limpeza de `cartoes.php`, `table-hover` em `usuarios.php` e proteção de backdrop sobre `ERP.confirm` em `app.js`, com release `v1.18.30` (`20261206.11`).
- **Files changed:**
  - `sistema/assets/css/financeiro.css` -- Adicionado `.kpi-grid-5` responsivo, `.filtros .erp-checkbox` e regras `.modo-leitura` para `.erp-btn-acao` e checkboxes de `#t-lanc`.
  - `sistema/assets/js/app.js` -- Proteção de clique no backdrop quando `.modal.erp-modal` está visível, `.erp-btn-acao` em `travarFormularioPost` e `.form-control` no `<select>` de paginação.
  - `sistema/index.php`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `sistema/cenario.php`, `sistema/assets/js/cenario.js` -- Alturas `38px`, `.kpi-icone`, `.kpi-grid-5`, `.erp-checkbox`/`.erp-switch` e remoção de `fontSize = '17px'` e `secondary`.
  - `sistema/lancamentos.php` -- Padrão `pp=10`, alerta `> 5000` em `todos`, `#modal-excluir` com `#0f172a`, `.erp-badge`, `.erp-checkbox`/`.erp-switch` e `.erp-btn-acao`.
  - `sistema/fatura.php`, `sistema/fatura_modais.php`, `sistema/categorias.php`, `sistema/cartoes.php` -- Alturas `38px`, `.kpi-grid-5`, `.form-grid`, `.card-tools`, remoção de card vazio/`$visiveis`/`#modal-faturas` clonado, `.erp-badge` e `.erp-btn-acao`.
  - `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/usuarios.php`, `sistema/login.php`, `sistema/contas.php`, `sistema/investimentos.php` -- `.kpi-icone`, remoção de `height:32px`/`font-size` inline, `.erp-badge` (`neutral`), `.erp-checkbox`/`.erp-switch`, `table-hover` e `.erp-btn-acao`.
  - `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Release `1.18.30` (`20261206.11`) e registro de validação.
- **Review findings breakdown:** 1 achado no passe `quick` (`patched`: 0 high, 0 medium, 1 low; `deferred`: 0; `rejected`: 0).
- **Follow-up review recommendation:** `false` (`patched`: 0 high, 0 medium, 1 low).
- **Verification performed:**
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -> `Sintaxe PHP OK.` (exit `0`)
  - `bash tools/ci/validar_js_embutido.sh` -> `JS embutido OK (15 bloco(s) em 11 arquivo(s); assets JS validados).` (exit `0`)
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -> `TODOS OS TESTES PASSARAM` (exit `0`)
  - `bash tools/ci/validar_repositorio.sh` -> `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (exit `0`)
- **Residual risks:** Verificação visual/interativa em navegador (`38px`, `.kpi-grid-5`, `#modal-excluir` em `#0f172a` e clique de backdrop com `ERP.confirm`) não executada neste ambiente CLI sem browser.
