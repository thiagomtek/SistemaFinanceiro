---
id: 1
type: story
title: "Alinhamento de UI ao padrão de interface"
parent: "epic-ui-e-pendencias-p3"
covers: ["E04-REQ-01", "E04-REQ-02", "E04-REQ-03", "E04-REQ-04"]
okrs: ["OKR-4"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/contas.php
  - sistema/cartoes.php
  - sistema/categorias.php
  - sistema/investimentos.php
after: ["epic-ci-e-seguranca", "epic-banco-e-documentacao"]
refined: true
hitl: false
risk: low
---

# Alinhamento de UI ao padrão de interface

## Description

Conclui o alinhamento de interação das telas ao `PADROES_INTERFACE.md`, adicionando tooltips em KPIs, ordenação dinâmica por coluna, paginação tripartite segura nas demais listagens e controles `erp-switch`/`erp-checkbox`.

## Requirements

- **E04-REQ-01 — Tooltips em KPIs sem vazamento de popover:** WHEN KPI cards render or refresh dynamically, the UI shall attach `data-toggle="tooltip"` explanations and call `$('[data-toggle="tooltip"]').tooltip('dispose')` before re-rendering.
- **E04-REQ-02 — Ordenação dinâmica e paginação tripartite:** WHEN users interact with data tables in `contas.php`, `cartoes.php`, `categorias.php`, and `investimentos.php`, the UI shall support click-to-sort columns (`fa-sort*`) and tripartite pagination with a safety cap on `Todos` (max 1,000 rows with notice).
- **E04-REQ-03 — Adoção de `erp-switch` e `erp-checkbox`:** WHEN toggle or selection inputs render in forms and modals, the UI shall use `erp-switch` and `erp-checkbox` classes without altering `admin_layout.css` or `erp_design_system.css` base themes.
- **E04-REQ-04 (OKR-4) — Validação de UI e segurança XSS:** IF dynamic API data is rendered in tables, tooltips, or modals, THEN the frontend shall escape HTML text and attributes and pass `validar_php.sh` and `validar_js_embutido.sh`.

## Invariants & Boundaries

- Binding invariants: `INV-1` (VM compartilhada), `INV-2` (PHP 7.4+), `INV-3` (`perfil_id()`), `INV-4` (validação antes e depois).
- Must not change: Tema base `sistema/assets/css/admin_layout.css` e `erp_design_system.css`; regras de negócio nos serviços.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E04-REQ-01 | Render e re-render de KPIs com `data-toggle="tooltip"` | Tooltips aparecem sem popovers órfãos após atualização | Inspeção de código + teste visual |
| E04-REQ-02 | Clique em cabeçalhos de tabela e seletor de itens/página (`10..100, Todos`) | Ordenação alterna asc/desc e `Todos` respeita limite de 1.000 itens | Teste funcional/visual |
| E04-REQ-03 | Formulários e modais com toggles/checkboxes | Classes `erp-switch`/`erp-checkbox` aplicadas corretamente | Inspeção de markup/CSS |
| E04-REQ-04 | `validar_php.sh` + `validar_js_embutido.sh` | Saída `0` e escape XSS presente em atributos/textos dinâmicos | CLI + revisão de diff |

Verify: Rodar `validar_php.sh`, `validar_js_embutido.sh` e `testes_dominio.php` com saída 0, e registrar versão/validação em `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md`.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-ui-e-pendencias-p3/epic-ui-e-pendencias-p3.md, section Requirements
- design — sistema/documentacao/PADROES_INTERFACE.md
