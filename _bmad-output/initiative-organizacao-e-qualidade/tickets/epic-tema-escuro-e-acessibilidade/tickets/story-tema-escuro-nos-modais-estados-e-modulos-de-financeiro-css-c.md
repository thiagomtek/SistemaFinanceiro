---
id: 5
type: story
title: "Tema escuro nos modais, estados e módulos de financeiro.css, com impressão sempre clara"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-11", "E07-REQ-12", "E07-REQ-13", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/financeiro.css
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/assets/js/erp_dialogs.js
  - sistema/assets/js/app.js
  - sistema/fatura_modais.php
  - sistema/offline.html
after: [4]
refined: true
hitl: false
risk: medium
---

# Tema escuro nos modais, estados e módulos de financeiro.css, com impressão sempre clara

## Description

Executa a segunda metade do **Slice 7**: tema escuro em `financeiro.css`, modais, `erp_dialogs.js` e nos estados vazio, loading, erro, leitura e desabilitado; impressão sempre clara; conferência das 14 telas e de todos os pares de `DESIGN.md` nos dois temas.

## Requirements

- **E07-REQ-11 — `financeiro.css` no escuro:** WHEN the dark theme is active, the modules of `financeiro.css` (KPIs, switches, badges, sufixos, filtros, paginação) shall use the `-dark` tokens.
- **E07-REQ-11 — Badges:** WHEN the dark theme renders `.erp-badge`, background and text shall follow the `badge-*-dark` pairs of `DESIGN.md`.
- **E07-REQ-11 — Modais:** WHEN the dark theme renders a modal, the header shall stay `#0f172a`-family dark, body and footer shall follow the dark surface, and the backdrop shall be `rgba(2, 6, 23, 0.7)`.
- **E07-REQ-11 — Diálogos em JS:** WHEN `erp_dialogs.js` renders an icon or text color, it shall read it from the active tokens.
- **E07-REQ-11 — Vazio, loading e erro:** WHEN the empty, loading or error state renders in either theme, it shall use a token pair and show icon and text, never color alone.
- **E07-REQ-11 — Leitura e desabilitado:** WHEN `.modo-leitura` or `:disabled` renders in the dark theme, the control shall stay distinguishable through reduced opacity and cursor.
- **E07-REQ-12 — Impressão clara:** WHEN the user prints or exports a page in any theme, `@media print` shall render the light theme.
- **E07-REQ-12 — PDFs e exportações:** WHEN the system renders an invoice, extract or report view for print, it shall not spend dark backgrounds on paper.
- **E07-REQ-13 — 14 telas nos dois temas:** WHEN the story finishes, the builder shall record a check of the 14 authenticated screens in both themes, including their modals and states.
- **E07-REQ-13 — Todos os pares:** WHEN the story finishes, every pair of `DESIGN.md#contraste-verificado-wcag-2x-calculado` shall have a calculated ratio meeting its target, recorded in `VALIDACOES_FUNCIONALIDADES.md`.
- **E07-REQ-13 — Par abaixo da meta:** IF a pair misses its target, THEN the builder shall report it and stop before changing the token set.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` and the gate of story 2, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1`, `INV-2`, `INV-3`, `INV-4`, `INV-5`.
- Must not change: gráficos e cores de categoria (história 6); foco, movimento e ARIA (história 7); tema claro (exceto o `@media print`, que o reafirma).
- IF um par ou token de `DESIGN.md` precisar mudar, parar e levar a Sally; os contratos são decididos.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-11 | Modais de lançamento, fatura e confirmação no escuro | Cabeçalho escuro, corpo e rodapé na superfície escura, véu `rgba(2, 6, 23, 0.7)` | Teste manual |
| E07-REQ-11 | Telas com lista vazia, loading e erro 500 simulado, nos dois temas | Par de cores com ícone e texto | Teste manual |
| E07-REQ-11 | `.modo-leitura` e `:disabled` no escuro | Distinguíveis do fundo | Teste manual |
| E07-REQ-12 | Imprimir/gerar PDF no escuro | Saída clara sem fundo escuro | Emulação de mídia `print` |
| E07-REQ-13 | 14 telas × 2 temas | Todas legíveis, sem hex solto aparente | Roteiro registrado na validação |
| E07-REQ-13 | Pares de `DESIGN.md` | Razão calculada ≥ meta em todos | Cálculo WCAG anexado |
| E07-REQ-20 | Validadores e gate | Saída `0` | CLI Docker `php:7.4-cli` |

Verify: Percorrer as 14 telas em `Claro` e `Escuro`, abrir um modal e um estado vazio em cada, e imprimir uma tela com o escuro ativo: tudo legível e a impressão sai clara.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 7)
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#components
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#elevation--depth
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#state-patterns
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#key-flows
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html

## Notes

- Assumption: Cores de JavaScript dos gráficos ficam na história 6; aqui `erp_dialogs.js` só ganha leitura de tokens para ícone e texto dos diálogos (D-2, 3 hex).
- Risco: história com mais superfície visual do épico. Checagem além dos critérios: registrar o roteiro das 14 telas com data, usuário de teste e tema, para o retro não depender de memória.
