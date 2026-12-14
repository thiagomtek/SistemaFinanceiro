---
id: 4
type: story
title: "Tema escuro na base: layout, navegação, cartões, tabelas, campos e botões"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-10", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/servicos/LayoutService.php
after: [3]
refined: true
hitl: false
risk: medium
---

# Tema escuro na base: layout, navegação, cartões, tabelas, campos e botões

## Description

Executa a primeira metade do **Slice 7**: bloco `[data-tema="escuro"]` (e o equivalente por `prefers-color-scheme` no modo Automático) em `admin_layout.css` e `erp_design_system.css`, com os valores `-dark` de `DESIGN.md`.

## Requirements

- **E07-REQ-10 — Valores escuros:** WHEN `data-tema` is `escuro`, the base stylesheets shall override the semantic tokens with the `-dark` values of `DESIGN.md#colors`.
- **E07-REQ-10 — Modo Automático:** WHEN the choice is `auto` and the system prefers dark, the page shall render the same dark values.
- **E07-REQ-10 — Sem JS:** IF JavaScript is off and the system prefers dark, THEN the CSS shall still render the dark theme through `prefers-color-scheme`.
- **E07-REQ-10 — Navbar e sidebar:** WHEN the dark theme is active, the navbar shall use `{colors.surface-dark}` and the sidebar `{colors.surface-inverse-dark}`.
- **E07-REQ-10 — Profundidade por tom:** WHEN the dark theme renders cards, they shall use `{colors.surface-dark}` with border `{colors.border-dark}` and no decorative shadow.
- **E07-REQ-10 — Campos:** WHEN the dark theme renders fields, they shall use `{colors.surface-sunken-dark}` and border `{colors.border-control-dark}`.
- **E07-REQ-10 — Botão primário:** WHEN the dark theme renders the primary button, its text shall be `{colors.primary-text-on-dark}` over `{colors.primary-dark}`.
- **E07-REQ-10 — Texto e tabelas:** WHEN the dark theme renders text and tables, text shall use `{colors.text-dark}` and header, stripes and hover shall follow `DESIGN.md#components`.
- **E07-REQ-10 — `color-scheme`:** WHEN the dark theme is active, the page shall declare `color-scheme: dark` for scrollbars, native controls and autofill.
- **E07-REQ-10 — Contraste:** WHEN a dark pair of `DESIGN.md#contraste-verificado-wcag-2x-calculado` renders, its calculated ratio shall meet the target of its row.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh` and the gate of story 2, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1`, `INV-2`, `INV-3`, `INV-4`, `INV-5` (nenhuma medida muda entre temas).
- Must not change: tema claro; `financeiro.css`, modais, estados e impressão (história 5); gráficos (história 6); nenhum `filter: invert()` nem branco puro como texto.
- O gate de CI da história 2 continua verde: valores escuros entram só no bloco de tokens.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-10 | Tema `Escuro` em dashboard, lançamentos e usuários | Navbar, sidebar, cartões, tabelas, campos e botões com os valores `-dark` | Teste manual e inspeção de estilos computados |
| E07-REQ-10 | `Automático` com sistema escuro, e JS desligado | Mesmo resultado do tema `Escuro` | Emulação de `prefers-color-scheme` |
| E07-REQ-10 | Pares escuros de `DESIGN.md` usados nesta história | Razão calculada ≥ meta de cada linha | Cálculo WCAG anexado à validação |
| E07-REQ-10 | Tema claro após a mudança | Nenhuma diferença visual | Comparação de capturas |
| E07-REQ-20 | Validadores e gate de hex | Saída `0` | CLI Docker `php:7.4-cli` |

Verify: Em `Escuro`, abrir dashboard, lançamentos e usuários: nenhum bloco branco ou texto cinza-escuro sobre fundo escuro na navbar, sidebar, cartões, tabelas, campos e botões, e o claro segue idêntico.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 7)
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#colors
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#components
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#elevation--depth
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#component-patterns
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html

## Notes

- Assumption: O bloco escuro é escrito uma vez e reaproveitado para `[data-tema="escuro"]` e para `@media (prefers-color-scheme: dark)` com `:root:not([data-tema="claro"])`, sem duplicar valores à mão.
- Assumption: A transição de cor de até 150ms (`EXPERIENCE.md#accessibility-floor`) só é ligada na história 7, junto com `prefers-reduced-motion`.
- Risco: a navbar hoje é branca e passa a `{colors.surface-dark}`; conferir o que depende do branco em `LayoutService.php` (ícones D-6).
