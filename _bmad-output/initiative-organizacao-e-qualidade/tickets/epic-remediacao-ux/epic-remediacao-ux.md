---
tracker_id: ""
type: epic
title: "Remediação de UX, Responsividade e Consistência Visual"
parent: "initiative-organizacao-e-qualidade"
covers: ["CAP-6"]
okrs: ["OKR-6"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
sources:
  - _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
  - sistema/documentacao/PADROES_INTERFACE.md
companions:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
  - sistema/documentacao/PADROES_INTERFACE.md
after: []
refined: true
risk: medium
status: done
---

# Remediação de UX, Responsividade e Consistência Visual

## Description

Adota integralmente as 4 fatias de remediação da auditoria de UX (`ux-audit-sistema-financeiro.md`), eliminando quebras responsivas no mobile, sobreposição de sufixos, atritos de usabilidade em categorias e cenário, vazamentos visuais em `.modo-leitura`, estados vazios/loading/erro legados e desvios de tokens em relação a `PADROES_INTERFACE.md`.

## Outcome

O usuário navega, preenche formulários, visualiza estados vazios e opera em mobile ou perfil leitor com interface consistente, sem overflow horizontal, sem ações indevidas e 100% aderente a `PADROES_INTERFACE.md`.

## OKRs

| ID | Measure | Baseline | Passable | Good | Excellent | How Measured | Owning Stories |
| --- | --- | --- | --- | --- | --- | --- | --- |
| OKR-6 | Remediação dos achados da auditoria de UX | Veredicto `Friction` em 4 fatias | Fatias 1 e 2 (`High`) entregues sem overflow mobile ou vazamento em `.modo-leitura` | + Fatia 3 (`.erp-empty-state`, `ERP.btnLoading`, erro explícito) entregue | Todas as 4 fatias entregues com lint PHP/JS verde e registro em `VALIDACOES_FUNCIONALIDADES.md` | `ux-audit-sistema-financeiro.md` e `tools/ci/validar_*.sh` | 1, 2, 3, 4 |

## Invariants

- **INV-1 — Preservação da publicação em produção:** The system shall keep shared VM services running without altering the `Caddy -> fin_app -> fin_db` architecture.
- **INV-2 — Compatibilidade de runtime:** All PHP and SQL code shall remain compatible with PHP 7.4+ and MariaDB 10.5.
- **INV-3 — Isolamento por perfil:** All business data queries and mutations shall remain scoped by `perfil_id()`.
- **INV-4 — Portão de testes antes de refatorar:** All structural changes shall pass the corresponding `tools/ci/testes_*.php` suites before and after edits.

## Requirements

- **E06-REQ-01 — Espaçamento de `.fin-field-suffix`:** WHEN a suffix like `% do CDI` or `% a.a.` renders inside `.fin-field-suffix`, `financeiro.css` shall reserve right padding preventing overlap with input text.
- **E06-REQ-02 — Tabelas e larguras responsivas mobile:** WHEN `index.php`, `usuarios.php`, `lancamentos.php`, `cenario.php`, `perfil.php`, `login.php`, or `cadastro.php` renders at `<= 640px`, the UI shall avoid horizontal overflow.
- **E06-REQ-03 — Fluxo e hierarquia em Categorias:** WHEN a user opens the category modal in `categorias.php`, the UI shall preselect `tipo`, filter `pai_id`, and preserve parent-child grouping.
- **E06-REQ-04 — Bloqueio visual em `.modo-leitura` e Cenário:** IF the user holds read-only permission, THEN the UI shall hide edit CTAs and omit `#c-atualizar` hints for non-admins.
- **E06-REQ-05 — Aviso em importações para leitores:** IF a read-only user accesses `importar_extrato.php` or `importar_fatura.php`, THEN the page shall display an explicit permission warning and block import actions.
- **E06-REQ-06 — Estados vazios canônicos (`.erp-empty-state`):** WHEN lists, panels, or dashboard charts (`ch-rd`, `ch-proj`) have zero records, the UI shall render `.erp-empty-state` instead of `.vazio` or empty axes.
- **E06-REQ-07 — Loading padronizado e recuperação de erros:** IF async actions run or fail in JS, THEN the UI shall use `ERP.btnLoading` and show retry alerts or `ERP.toast.error`.
- **E06-REQ-08 — Padronização de altura `38px` e paginação:** WHEN filter bars and pagination render, controls shall use `38px` height, `.form-control`, `data-pp-inicial="10"`, and truncation notice.
- **E06-REQ-09 — KPIs, switches e badges canônicos:** WHEN KPIs, toggles, and badges render, the UI shall include `.kpi-icone`, balanced grids, `.erp-switch`, `.erp-checkbox`, and `.erp-badge`.
- **E06-REQ-10 — Consistência de modais, cards e backdrop:** WHEN modals or cards render, the UI shall enforce `#0f172a` headers, `.card-tools`, `.form-grid`, and `ERP.confirm` backdrop protection.
- **E06-REQ-11 (OKR-6) — Validação contínua e registro de entrega:** WHEN any remediation slice finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, and `testes_dominio.php`, updating `config_versao.php`, `config_novidades.php`, and `VALIDACOES_FUNCIONALIDADES.md`.

## Story Coverage Matrix

| Story | Chunky Vertical Slice | Requirements Covered | Binding Invariants | OKRs Moved |
| --- | --- | --- | --- | --- |
| **1** | Slice 1 — Responsividade mobile e sobreposição de `.fin-field-suffix` | E06-REQ-01, E06-REQ-02, E06-REQ-11 | INV-1, INV-2, INV-3, INV-4 | OKR-6 |
| **2** | Slice 2 — Fluxo de Categorias, permissões em `.modo-leitura` e microcopy de Cenário | E06-REQ-03, E06-REQ-04, E06-REQ-05, E06-REQ-11 | INV-1, INV-2, INV-3, INV-4 | OKR-6 |
| **3** | Slice 3 — Estados vazios canônicos (`.erp-empty-state`), loading e tratamento de erro | E06-REQ-06, E06-REQ-07, E06-REQ-11 | INV-1, INV-2, INV-3, INV-4 | OKR-6 |
| **4** | Slice 4 — Padronização de tokens (`38px`, KPIs, `.erp-switch`, `.erp-badge`, modais e paginação) | E06-REQ-08, E06-REQ-09, E06-REQ-10, E06-REQ-11 | INV-1, INV-2, INV-3, INV-4 | OKR-6 |

## Done when

- As 4 histórias (Slices 1 a 4) entregues e validadas sem overflow horizontal em `375x812` e sem sobreposição de `.fin-field-suffix` (`OKR-6`).
- Categorias, `.modo-leitura`, Cenário, estados vazios (`.erp-empty-state`), `ERP.btnLoading`, tratamento de erros e tokens (`38px`, `.erp-switch`, `.erp-badge`, modais `#0f172a`, paginação `10`) aderentes a `PADROES_INTERFACE.md`.
- `validar_php.sh`, `validar_js_embutido.sh` e `testes_dominio.php` verdes após a entrega final, com registro em `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md` (`INV-1`..`INV-4`).

## Boundaries

- Non-goal: Alterar o tema base em `sistema/assets/css/admin_layout.css` ou `sistema/assets/css/erp_design_system.css` (ajustes devem ser aplicados via `sistema/assets/css/financeiro.css` e templates/JS de `sistema/`).
- Non-goal: Conformidade formal de acessibilidade WCAG AA, ARIA ou navegação por teclado (explicitamente fora do escopo da auditoria).
- Touch point: `sistema/documentacao/PADROES_INTERFACE.md` — contrato visual de referência; owner: `epic-ui-e-pendencias-p3`.

## References

- [parent — _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md, section Capabilities]
- [ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog]
- [design — sistema/documentacao/PADROES_INTERFACE.md]
