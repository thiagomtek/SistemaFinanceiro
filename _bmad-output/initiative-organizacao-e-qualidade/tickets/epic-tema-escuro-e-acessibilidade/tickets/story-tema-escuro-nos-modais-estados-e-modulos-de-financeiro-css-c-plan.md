---
title: 'Tema escuro nos modais, estados e módulos de financeiro.css, com impressão sempre clara'
type: feature
ticket: 'story-tema-escuro-nos-modais-estados-e-modulos-de-financeiro-css-c'
created: '2026-12-11'
status: built
baseline_revision: '7002d0a'
route: full
route_source: auto
risk: medium
review: none
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/assets/css/financeiro.css
  - sistema/assets/js/erp_dialogs.js
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E07-REQ-11, E07-REQ-12, E07-REQ-13, E07-REQ-20, OKR-7, INV-1, INV-2, INV-3, INV-4, INV-5

**Problem:** A base escura (história 4) já cobre layout, tabelas e campos, mas os badges não usam os pares de `DESIGN.md`, o véu do modal é `0.75`, `erp_dialogs.js` tem 3 cores fixas, a marca `.faixa-atual` quase some sobre a trilha e a impressão herdaria o escuro.

**Approach:** Tokens novos de badge e de marca (claro com o valor atual, escuro com `DESIGN.md`) trocados por `var()` nas regras, véu de modal ajustado só no bloco escuro, cores de `erp_dialogs.js` lidas de tokens e um bloco `@media print` que reafirma os tokens claros. O gate de cores e o validador de tema passam a conferir os blocos novos.

## Boundaries & Constraints

**Always:** INV-1 (sem Docker de produção, Caddy ou banco), INV-2 (PHP 7.4, CSS puro), INV-3, INV-4 (suítes e gates verdes), INV-5 (nenhuma medida muda entre temas). Valores de cor só em blocos `:root[...]`/`@media`; o claro resolvido fica idêntico ao da história 4.

**Never:** alterar o tema claro; mudar token ou par de `DESIGN.md` (parar e levar a Sally); gráficos e cores de categoria (história 6); foco, movimento, ARIA (história 7); `filter: invert()`; branco/preto puro no escuro.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E07-REQ-11 | Badge no escuro | `.erp-badge-*`, `.badge-*` | Par fundo/texto `badge-*-dark` de DESIGN.md | Validador falha se razão < 4,5 |
| E07-REQ-11 | Modal no escuro | `.erp-modal`/`.fin-modal` | Cabeçalho `#0b1220`, corpo `surface`, rodapé `surface-sunken`, véu `rgba(2, 6, 23, 0.7)` | n/a |
| E07-REQ-11 | Diálogo JS | `ERP.alert/confirm/modal` | Ícone e texto por `var()` (claro idêntico) | n/a |
| E07-REQ-11 | Vazio/loading/erro | `.erp-empty-state`, `.vazio`, `.alert-danger` | Par de tokens, ícone e texto | n/a |
| E07-REQ-11 | Leitura e desabilitado | `.modo-leitura`, `:disabled` | Distinguível por opacidade e cursor | n/a |
| E07-REQ-11 | Marca `.faixa-atual` | escuro | Razão ≥ 3,0 sobre trilha e faixa de referência | Validador falha |
| E07-REQ-12 | Impressão | `@media print` com escuro ativo | Tokens claros, `color-scheme: light` | n/a |
| E07-REQ-13 | Pares de DESIGN.md | blocos escuros | Todos ≥ meta | Parar e reportar |
| E07-REQ-20 | Gates | Docker `php:7.4-cli` | Todos com saída 0 | n/a |

</frozen-after-approval>

## Code Map

- `sistema/assets/css/admin_layout.css` -- `:root` claro (l. 13-157), blocos escuros (l. 166-340); `.badge-*` (l. ~1181); `.form-control:disabled` (l. ~1020); `.modal` (l. ~1303, usa `--overlay-slate-900-60`).
- `sistema/assets/css/erp_design_system.css` -- `.erp-badge-*` (l. ~907), modais (l. 94-190, véu `--overlay-slate-900-65`), `.erp-empty-state*`, `.erp-btn-loading`.
- `sistema/assets/css/financeiro.css` -- `.vazio`, `.modo-leitura`, `:disabled` de switch/checkbox, `.faixa-atual` (l. 326), bloco de tema (l. 335).
- `sistema/assets/js/erp_dialogs.js` -- hex em l. 31, 97, 124.
- `tools/ci/validar_cores_css.sh`, `tools/ci/validar_tema_escuro.py` -- gate e validador (reconhecer bloco `@media print`, pares novos).
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`, `PADROES_INTERFACE.md`.

## Tasks & Acceptance

**Execution:**
- [x] `admin_layout.css` -- tokens `--badge-{success,danger,warning,info,neutral}-{bg,text}` e `--faixa-marca` (claro = valor atual; escuro = DESIGN.md), véu escuro `0.7`, bloco `@media print` -- base da história
- [x] `erp_design_system.css`, `admin_layout.css`, `financeiro.css` -- trocar `var()` de badges e `.faixa-atual`; reforçar leitura/desabilitado se necessário
- [x] `erp_dialogs.js` -- cores por `var()`
- [x] validadores -- pares novos, paridade com o bloco de impressão
- [x] versão, novidades, validações, padrões

**Acceptance Criteria:**
- E07-REQ-11: WHEN dark renders a badge, its colors shall equal the `badge-*-dark` pair of DESIGN.md.
- E07-REQ-11: WHEN dark renders an `erp-modal`/`fin-modal`, the backdrop shall be `rgba(2, 6, 23, 0.7)`.
- E07-REQ-11: WHEN `erp_dialogs.js` renders, it shall contain no hex color.
- E07-REQ-12: WHEN printing in any theme, the page shall resolve the light tokens.
- E07-REQ-13: WHEN the story finishes, every DESIGN.md pair shall have a calculated ratio ≥ target, recorded in `VALIDACOES_FUNCIONALIDADES.md`.
- E07-REQ-20: WHEN the story finishes, the gates and suites shall exit 0 and version, novidades and validações shall be updated.

## Implementation Notes

- Implementado direto (sem subagente), sem revisão formal (`review: none`); plano aprovado via sessão coordenadora (modo autônomo).
- 11 tokens novos (`--badge-*`, `--faixa-marca`) mais `--disabled-opacity`; véu `--overlay-slate-900-65` escuro de 0.75 para 0.7 (só nos blocos escuros); bloco `@media print` com os 155 tokens claros e seletor `html:root:not(#impressao)` (especificidade vence os dois blocos escuros).
- `erp_dialogs.js`: 3 hex trocados por `var(--sky-400-text)` e `var(--slate-800-text)` (valor claro idêntico).
- `validar_tema_escuro.py`: 44 pares (antes 26), paridade do bloco de impressão e tolerância a `opacity: 1` na equivalência do claro.
- Arquivos `.css`/`.js` do repositório usam CRLF (exceto `financeiro.css`); preservado.
- Evidência e pendências em `VALIDACOES_FUNCIONALIDADES.md` v1.18.36.

## Plan Change Log

## Review Triage Log

## Design Notes

- Decisão conservadora: bloco de impressão duplica os tokens claros (CSS não compartilha declarações); o validador confere a paridade com o `:root`.
- Tokens novos em vez de regras novas: mantém a contagem de regras do claro igual à da história 4.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_js_embutido.sh` -- expected: 0
- `bash tools/ci/validar_cores_css.sh` -- expected: 0
- `python3 tools/ci/validar_tema_escuro.py --base-claro <folhas de 7002d0a>` -- expected: 0
- `testes_dominio.php`, `testes_seguranca.php`, `testes_http.php`, `testes_ci_gates.sh` -- expected: 0 falhas

**Manual checks (if no CLI):**
- 6+ telas nos dois temas, modal aberto, estado vazio, modo leitura, tabela com badges, emulação `print`.
