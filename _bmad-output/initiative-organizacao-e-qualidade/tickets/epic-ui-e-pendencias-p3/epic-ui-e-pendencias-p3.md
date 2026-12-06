---
tracker_id: ""
type: epic
title: "Alinhamento de UI e Pendências P3"
parent: "initiative-organizacao-e-qualidade"
covers: ["CAP-4"]
okrs: ["OKR-4"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
sources:
  - _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - README.md
companions: []
after: ["epic-ci-e-seguranca", "epic-banco-e-documentacao"]
refined: true
status: done
risk: low
---

# Alinhamento de UI e Pendências P3

## Description

Conclui o alinhamento visual das telas a `PADROES_INTERFACE.md` (tooltips em KPIs, ordenação dinâmica por coluna, paginação tripartite nas listagens restantes e `erp-switch`/`erp-checkbox`). Também implementa as pendências P3 do `README.md` (atalho para adicionar despesa na conta, logos e cores das contas, favoritos de descrição, gráfico de rosca de receitas por categoria e "Meu desempenho").

## Outcome

Todas as telas compartilham os mesmos componentes de interação do design system e as funcionalidades P3 pendentes estão entregues e validadas.

## OKRs

- Contribui para **OKR-4** (definido em `initiative-organizacao-e-qualidade.md`): alinhamento de UI ao `PADROES_INTERFACE.md` e entrega dos 5 itens P3.

## Invariants

Aplica **INV-1**, **INV-2**, **INV-3** e **INV-4** definidos na iniciativa.

## Requirements

- **E04-REQ-01 — Tooltips em KPIs sem vazamento de popover:** WHEN KPI cards render or refresh dynamically, the UI shall attach `data-toggle="tooltip"` explanations and call `$('[data-toggle="tooltip"]').tooltip('dispose')` before re-rendering.
- **E04-REQ-02 — Ordenação dinâmica e paginação tripartite:** WHEN users interact with data tables in `contas.php`, `cartoes.php`, `categorias.php`, and `investimentos.php`, the UI shall support click-to-sort columns (`fa-sort*`) and tripartite pagination with a safety cap on `Todos` (max 1,000 rows with notice).
- **E04-REQ-03 — Adoção de `erp-switch` e `erp-checkbox`:** WHEN toggle or selection inputs render in forms and modals, the UI shall use `erp-switch` and `erp-checkbox` classes without altering `admin_layout.css` or `erp_design_system.css` base themes.
- **E04-REQ-04 (OKR-4) — Validação de UI e segurança XSS:** IF dynamic API data is rendered in tables, tooltips, or modals, THEN the frontend shall escape HTML text and attributes and pass `validar_php.sh` and `validar_js_embutido.sh`.
- **E04-REQ-05 — Atalho de despesa, logos/cores de contas e favoritos de descrição (P3):** WHEN a user manages accounts or creates transactions, the system shall offer a quick "adicionar despesa" shortcut per account, customizable account logos/colors, and saved description favorites scoped by `perfil_id()`.
- **E04-REQ-06 — Rosca de receitas por categoria e painel "Meu desempenho" (P3):** WHEN a user opens the dashboard (`sistema/index.php`), the system shall display a Chart.js doughnut chart of revenues by category (destroying prior instances before recreate) and a "Meu desempenho" summary scoped by `perfil_id()`.
- **E04-REQ-07 (OKR-4) — Sincronização de schema, testes e validação (P3):** IF any P3 feature requires a new column or table, THEN the builder shall provide idempotent MariaDB 10.5 SQL in `sql/alteracoes/`, mirror it in `sql/schema.sql`, update `ALTERACOES_DE_BANCO.md` and `DICIONARIO_DADOS.md`, and pass all affected `tools/ci/testes_*.php` suites.

## Story Coverage Matrix

| Story | Chunky Vertical Slice | Requirements Covered | Binding Invariants | OKRs Moved |
| --- | --- | --- | --- | --- |
| **1** | Alinhamento de UI ao `PADROES_INTERFACE.md` (tooltips, ordenação, paginação tripartite, switches) | E04-REQ-01, E04-REQ-02, E04-REQ-03, E04-REQ-04 | INV-1, INV-2, INV-3, INV-4 | OKR-4 |
| **2** | Funcionalidades P3: atalho despesa, logos/cores de contas, favoritos, rosca de receitas e "Meu desempenho" | E04-REQ-05, E04-REQ-06, E04-REQ-07 | INV-1, INV-2, INV-3, INV-4 | OKR-4 |

## Done when

- Tooltips em KPIs (`tooltip('dispose')`), ordenação de colunas, paginação tripartite (com limite de segurança em `Todos`) e `erp-switch`/`erp-checkbox` aplicados (`E04-REQ-01`..`E04-REQ-04`).
- Os 5 itens P3 entregues, validados com `validar_php.sh`, `validar_js_embutido.sh` e testes afetados, com schema/dicionário sincronizados (se aplicável) e registro em `VALIDACOES_FUNCIONALIDADES.md` (`E04-REQ-05`..`E04-REQ-07`).

## Boundaries

- Non-goal: Alterar o tema base (`sistema/assets/css/admin_layout.css` / `erp_design_system.css`).

## References

- [parent — _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md, section Capabilities]
- [design — sistema/documentacao/PADROES_INTERFACE.md]
