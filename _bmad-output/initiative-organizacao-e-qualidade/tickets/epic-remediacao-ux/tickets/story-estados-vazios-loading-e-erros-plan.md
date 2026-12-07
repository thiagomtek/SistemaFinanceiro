---
title: 'Estados vazios canônicos (.erp-empty-state), loading e tratamento de erro'
type: feature
ticket: '3'
created: '2026-12-06'
status: done
baseline_revision: 'ffc3224808f6cc6e0c9f77c3b2025f2b8f32087f'
route: full
route_source: auto
risk: low
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
followup_review_recommended: false
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/contas.php
  - sistema/fatura.php
  - sistema/index.php
  - sistema/assets/js/dashboard.js
  - sistema/projecao.php
  - sistema/assets/js/projecao.js
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/investimentos.php
  - sistema/usuarios.php
  - sistema/importar_extrato.php
  - sistema/importar_fatura.php
  - sistema/assets/js/lancamentos.js
warnings: []
deferred: []
---

<intent-contract>

## Intent

**Traces:** E06-REQ-06, E06-REQ-07, E06-REQ-11, INV-1, INV-2, INV-3, INV-4, OKR-6

**Problem:** Telas e scripts JS ainda usam `.vazio`, parágrafos soltos ou eixos zerados de gráficos em vez do componente canônico `.erp-empty-state`, manipulam `disabled`/`innerHTML` manualmente no lugar de `ERP.btnLoading` e silenciam ou não oferecem recuperação em falhas de API (`api_favoritos.php` e `api_projecao_risco.php`).

**Approach:** Substituir todos os estados vazios/carregamento legados e gráficos zerados (`ch-rd`, `ch-proj`) pelo componente `.erp-empty-state`, migrar os submits assíncronos para `ERP.btnLoading`, adicionar botão de tentar novamente quando `api_projecao_risco.php` falhar e notificar falhas de `api_favoritos.php` via `ERP.toast.error`.

## Boundaries & Constraints

**Always:** `INV-1` (preservar publicação `Caddy -> fin_app -> fin_db` na VM compartilhada), `INV-2` (compatibilidade PHP 7.4+ e MariaDB 10.5), `INV-3` (escopo por `perfil_id()`), `INV-4` (suítes `tools/ci/testes_*.php`, `validar_php.sh` e `validar_js_embutido.sh` verdes). Seguir `sistema/documentacao/PADROES_INTERFACE.md`.

**Never:** Nunca alterar `sistema/assets/css/admin_layout.css` nem `sistema/assets/css/erp_design_system.css`. Não alterar contratos JSON das APIs nem regras de cálculo em `sistema/servicos/*Service.php`. Não adiantar trabalho do ticket 6.4 (alturas `38px`, `.kpi-icone`, `.erp-switch`, `.erp-badge`, `#modal-excluir`, paginação `10`).

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
| --- | --- | --- | --- | --- |
| E06-REQ-06 | Listas e painéis sem registros | Perfil sem contas, fatura sem itens, usuário/cadastro vazio, revisão de importação vazia ou investimento sem composição/movimentação | Renderiza `.erp-empty-state` (ícone, título e descrição) sem `.vazio` | Sem erro esperado |
| E06-REQ-06 | Gráficos zerados no Dashboard | `D.rd` ou `D.proj` sem labels ou com todas as séries zeradas (`< 0.005`) | `dashboard.js` substitui o `.chart-box` por `.erp-empty-state` em vez de desenhar eixos vazios | Guardião contra `D` ou arrays ausentes |
| E06-REQ-07 | Loading com `ERP.btnLoading` | Submissão/atualização em `projecao.js`, `cenario.js`, `importar_extrato.php`, `importar_fatura.php` | Botão entra em estado `.erp-btn-loading` com spinner via `ERP.btnLoading` e restaura ao concluir | Fallback `btn.disabled` se `ERP.btnLoading` indisponível |
| E06-REQ-07 | Falha em `api_projecao_risco.php` | Erro HTTP 500 ou rede ao carregar cenários de risco | `projecao.js` exibe alerta de erro com botão *Tentar novamente* que reexecuta `carregarRisco(qs)` | Proteção contra corrida via `seqRisco` |
| E06-REQ-07 | Falha em `api_favoritos.php` | Erro HTTP 500 ou rede ao abrir `#modal-lanc` | `lancamentos.js` dispara `ERP.toast.error('Não foi possível carregar os favoritos.')` | Fallback seguro se `ERP.toast.error` indisponível |

</intent-contract>

## Code Map

- `sistema/contas.php` -- L122: `.vazio` quando `!$lista`.
- `sistema/fatura.php` -- L128: `.vazio` quando `!$itens`.
- `sistema/index.php` -- L87 (`!$porCat`), L92 (`!$proximos`), L103 (`!$porCatRec`) com `.vazio`; L85 (`#ch-rd`) e L90 (`#ch-proj`) alimentados por `window.DASH` (L136-141).
- `sistema/assets/js/dashboard.js` -- L19-29 (`ch-rd`) e L47-55 (`ch-proj`) criam gráficos sem verificar séries zeradas.
- `sistema/projecao.php` -- L31 (`#p-carregando` com `.vazio`) e L66 (`#p-risco-carregando` com `.text-muted`).
- `sistema/assets/js/projecao.js` -- L87/L160/L165 (`Sem investimentos ativos.`), L113/L126 (`btn.disabled`), L114/L136 (HTML de carregando), L169 (`.catch` de `api_projecao_risco.php` sem botão tentar novamente).
- `sistema/cenario.php` -- L13 (`#c-carregando` com `.vazio`).
- `sistema/assets/js/cenario.js` -- L145, L196, L201, L224, L232 (mensagens vazias em `<p class="text-muted">`, preservando `podeAtualizar`), L238 (HTML de carregando), L253-265 (`#c-atualizar` manipulando `disabled`/`innerHTML`).
- `sistema/investimentos.php` -- L195 (`#pn-comp-vazio`) e L213 (`#pn-movs-vazio`) como `div.text-muted.hidden`.
- `sistema/usuarios.php` -- L105 (`$ativos` vazio sem estado vazio), L139 (`$pendentes` vazio), L147 (`$aprovados` vazio).
- `sistema/importar_extrato.php` -- L386 (`!$semDestino && count($linhas) === 0` sem estado vazio) e L496-501 (`.form-envio` com `btn.disabled = true`).
- `sistema/importar_fatura.php` -- L174-177 (`#form-envio` com `btn-ler.disabled = true`) e L250-274 (revisão sem estado vazio quando `count($linhas) === 0`).
- `sistema/assets/js/lancamentos.js` -- L143: `.catch(function () {})` silencioso em `api_favoritos.php`.
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Registro obrigatório pós-alteração em `sistema/`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/contas.php`, `sistema/fatura.php`, `sistema/index.php`, `sistema/projecao.php`, `sistema/cenario.php` -- Substituir `.vazio` e `#p-risco-carregando` pelo componente `.erp-empty-state` (preservando IDs `#p-carregando`, `#p-risco-carregando`, `#c-carregando`) -- Padroniza estados vazios e de carregamento (`E06-REQ-06`).
- [x] `sistema/investimentos.php`, `sistema/usuarios.php`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php` -- Converter `#pn-comp-vazio`, `#pn-movs-vazio` e mensagens vazias de `usuarios.php` para `.erp-empty-state`; adicionar `.erp-empty-state` quando `$ativos` (usuários) ou `$linhas` (revisão de extrato/fatura) estiverem vazios; migrar `.form-envio` / `#form-envio` em `importar_extrato.php` e `importar_fatura.php` para `ERP.btnLoading(btn, true, 'Lendo...')` -- Cumpre `E06-REQ-06` e `E06-REQ-07`.
- [x] `sistema/assets/js/dashboard.js` -- Detectar ausência de pontos (`!labels.length` ou todos os valores `< 0.005`) em `D.rd` (`ch-rd`) e `D.proj` (`ch-proj`) e substituir o `.chart-box` por `.erp-empty-state` -- Evita gráficos zerados no dashboard (`E06-REQ-06`).
- [x] `sistema/assets/js/projecao.js` -- Usar `.erp-empty-state` nas linhas vazias (`#t-inv`, `#t-risco-idx`, `#t-risco-inst`) e nos indicadores `#p-carregando`/`#p-risco-carregando`; usar `ERP.btnLoading` em `#p-ok` (L113, L126); adicionar botão *Tentar novamente* (`carregarRisco(qs)`) no `.catch` de `api_projecao_risco.php` (L169) -- Cumpre `E06-REQ-06` e `E06-REQ-07`.
- [x] `sistema/assets/js/cenario.js`, `sistema/assets/js/lancamentos.js` -- Em `cenario.js`, substituir textos vazios em `renderDia`, `renderPercebida` e `renderHistorico` por `.erp-empty-state` (preservando `podeAtualizar`), atualizar `#c-carregando` para `.erp-empty-state` e usar `ERP.btnLoading` em `#c-atualizar` (L253-265); em `lancamentos.js:143`, exibir `ERP.toast.error` na falha de `api_favoritos.php` -- Cumpre `E06-REQ-06` e `E06-REQ-07`.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão/build, registrar entrada no topo de `config_novidades.php` (hora `America/Sao_Paulo`) e registrar validação -- Cumpre política do projeto e `E06-REQ-11`.

**Acceptance Criteria:**
- E06-REQ-06: WHEN `contas.php`, `fatura.php`, `index.php`, `projecao.php`, `cenario.php`, `investimentos.php`, `usuarios.php`, `importar_extrato.php`, or `importar_fatura.php` renders empty lists/panels or `ch-rd`/`ch-proj` has no data points, the UI shall display `.erp-empty-state` without `.vazio` or empty chart axes.
- E06-REQ-07: WHEN async submissions run in `projecao.js`, `cenario.js`, `importar_extrato.php`, or `importar_fatura.php`, the UI shall show loading state via `ERP.btnLoading`.
- E06-REQ-07: IF `api_projecao_risco.php` or `api_favoritos.php` fails, THEN `projecao.js` shall render an alert with a retry button and `lancamentos.js` shall trigger `ERP.toast.error`.
- E06-REQ-11: WHEN Slice 3 edits complete, `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php`, and `validar_repositorio.sh` shall exit `0` without errors.

## Implementation Notes

## Plan Change Log

## Review Triage Log

### 2026-12-06 — Review pass
- verdicts: 2 findings — high 0, medium 0, low 2, false 0, maybe-false 0
- findings:
  - `low` `patch` `sistema/projecao.php:31,66` — `#p-carregando` e `#p-risco-carregando` possuíam `class="erp-empty-state"`, duplicando o wrapper `.erp-empty-state` ao receber `emptyStateHtml(...)` de `projecao.js` e envolvendo `.alert-danger` com padding de 40px; corrigido movendo `class="erp-empty-state"` para uma `<div>` interna em `sistema/projecao.php`.
  - `low` `patch` `sistema/cenario.php:13` — `#c-carregando` possuía `class="erp-empty-state"`, duplicando o wrapper `.erp-empty-state` ao receber `emptyStateHtml(...)` de `cenario.js` e envolvendo `.alert-danger` com padding de 40px; corrigido movendo `class="erp-empty-state"` para uma `<div>` interna em `sistema/cenario.php`.

## Design Notes

- Em `importar_extrato.php` e `importar_fatura.php`, `app.js` já aplica `ERP.btnLoading(btn, true, 'Enviando...')` via `setTimeout(..., 0)` em formulários POST; chamar `ERP.btnLoading(btn, true, 'Lendo...')` diretamente no listener de `.form-envio` / `#form-envio` garante o rótulo específico e impede que `app.js` o sobrescreva (pois `btn.classList.contains('erp-btn-loading')` já é verdadeiro).
- Em `dashboard.js`, o wrapper `.chart-box` tem altura fixa; ao exibir `.erp-empty-state`, substituir o próprio `.chart-box` (via `el.parentNode.outerHTML = ...` ou `el.parentNode.replaceWith(...)`) evita espaço branco excessivo abaixo do estado vazio.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: `Sintaxe PHP OK.` (exit 0)
- `bash tools/ci/validar_js_embutido.sh` -- expected: `JS embutido OK` (exit 0)
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: `TODOS OS TESTES PASSARAM` (exit 0)
- `bash tools/ci/validar_repositorio.sh` -- expected: `Repositorio OK` (exit 0)

**Manual checks (if no CLI):**
- Abrir telas com perfil sem lançamentos/contas/cartões/usuários e simular erro `500` em `api_favoritos.php` e `api_projecao_risco.php`.

## Auto Run Result

Status: built

- **Summary:** Implementado o Slice 3 da auditoria de UX (`E06-REQ-06`, `E06-REQ-07`, `E06-REQ-11`) substituindo `.vazio`, textos soltos e gráficos zerados (`ch-rd`, `ch-proj`) pelo componente canônico `.erp-empty-state`, migrando ações assíncronas para `ERP.btnLoading`, adicionando botão *Tentar novamente* na falha de `api_projecao_risco.php` e `ERP.toast.error` na falha de `api_favoritos.php`, com release `v1.18.29` (`20261206.10`).
- **Files changed:**
  - `sistema/contas.php`, `sistema/fatura.php`, `sistema/index.php`, `sistema/projecao.php`, `sistema/cenario.php` -- Substituídos `.vazio` e indicadores de carregamento por `.erp-empty-state`.
  - `sistema/investimentos.php`, `sistema/usuarios.php` -- Convertidos `#pn-comp-vazio`, `#pn-movs-vazio` e listas/cadastros vazios para `.erp-empty-state`.
  - `sistema/importar_extrato.php`, `sistema/importar_fatura.php` -- Adicionado `.erp-empty-state` para revisão sem itens e migrado envio para `ERP.btnLoading(btn, true, 'Lendo...')`.
  - `sistema/assets/js/dashboard.js` -- Gráficos `ch-rd` e `ch-proj` sem pontos substituem `.chart-box` por `.erp-empty-state`.
  - `sistema/assets/js/projecao.js` -- Tabelas vazias e carregamento com `.erp-empty-state`, `#p-ok` com `ERP.btnLoading` e alerta com botão *Tentar novamente* em `api_projecao_risco.php`.
  - `sistema/assets/js/cenario.js`, `sistema/assets/js/lancamentos.js` -- Estados vazios/carregamento em `.erp-empty-state` e `#c-atualizar` com `ERP.btnLoading` (`cenario.js`); `ERP.toast.error` na falha de `api_favoritos.php` (`lancamentos.js`).
  - `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Release `1.18.29` (`20261206.10`) e registro de validação.
- **Review findings breakdown:** 2 achados no passe `quick` (`patched`: 0 high, 0 medium, 2 low; `deferred`: 0; `rejected`: 0).
- **Follow-up review recommendation:** `false` (`patched`: 0 high, 0 medium, 2 low).
- **Verification performed:**
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -> `Sintaxe PHP OK.` (exit `0`)
  - `bash tools/ci/validar_js_embutido.sh` -> `JS embutido OK (16 bloco(s) em 12 arquivo(s); assets JS validados).` (exit `0`)
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -> `TODOS OS TESTES PASSARAM` (exit `0`)
  - `bash tools/ci/validar_repositorio.sh` -> `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (exit `0`)
- **Residual risks:** Verificação interativa em navegador (telas vazias e simulação de HTTP `500` em `api_favoritos.php` e `api_projecao_risco.php`) não foi executada neste ambiente CLI sem browser headless.
