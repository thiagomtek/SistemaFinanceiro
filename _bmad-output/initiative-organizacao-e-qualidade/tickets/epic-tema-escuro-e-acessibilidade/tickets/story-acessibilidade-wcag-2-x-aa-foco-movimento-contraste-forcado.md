---
id: 7
type: story
title: "Acessibilidade WCAG 2.x AA: foco, movimento, contraste forçado e ARIA"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-16", "E07-REQ-17", "E07-REQ-18", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/assets/css/financeiro.css
  - sistema/servicos/LayoutService.php
  - sistema/assets/js/app.js
  - sistema/assets/js/erp_dialogs.js
  - sistema/fatura_modais.php
  - tools/ci/validar_repositorio.sh
after: [6]
refined: true
hitl: false
risk: medium
---

# Acessibilidade WCAG 2.x AA: foco, movimento, contraste forçado e ARIA

## Description

Executa o **Slice 9** da auditoria v1.1.0 (achados A-1 a A-5): foco visível global, movimento reduzido, contraste forçado e semântica ARIA em botões só de ícone, menus, modais e tabelas ordenáveis.

## Requirements

- **E07-REQ-16 — Foco global:** WHEN a control receives keyboard focus, `:focus-visible` shall draw a 2px ring using `{colors.focus-ring}` in the light theme and `{colors.focus-ring-dark}` in the dark theme.
- **E07-REQ-16 — Regras `outline`:** WHEN the story finishes, each of the 9 rules that remove `outline` shall either keep a visible substitute or be removed, with the decision recorded.
- **E07-REQ-16 — Contraste do anel:** WHEN the focus ring renders, its ratio over the surface shall be at least 3:1 in both themes.
- **E07-REQ-17 — Movimento reduzido:** WHEN `prefers-reduced-motion: reduce` applies, the three stylesheets shall disable theme and component transitions.
- **E07-REQ-17 — Transição normal:** WHEN motion is not reduced, the theme change shall animate only background and color in up to 150ms.
- **E07-REQ-17 — Contraste forçado:** WHEN `forced-colors: active` applies, the stylesheets shall not override user colors on borders and focus.
- **E07-REQ-18 — Botões só de ícone:** WHEN an `erp-btn-acao` or other icon-only button renders, it shall expose an `aria-label` and not rely on `title`.
- **E07-REQ-18 — Menus e modais:** WHEN the user menu, the theme selector or a modal renders, it shall expose its role, state and label, and a modal shall return focus on close.
- **E07-REQ-18 — Tabelas ordenáveis:** WHEN a sortable table header renders, it shall expose `aria-sort`.
- **E07-REQ-18 — Verificador de contraste:** WHEN CI runs, an automated check shall compute the ratio of every token pair of `DESIGN.md` against its target.
- **E07-REQ-18 — Par abaixo da meta:** IF a token pair misses its target, THEN the automated check shall fail naming the pair.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` and the gate of story 2, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1`, `INV-2`, `INV-3`, `INV-4`, `INV-5`.
- Must not change: aparência fora do foco e das transições; regras de negócio; tokens de `DESIGN.md` (par abaixo da meta: reportar e parar, não editar o contrato).
- Fora de escopo: AAA e leitura de tela completa de relatórios; o foco aqui é o piso AA de `EXPERIENCE.md#accessibility-floor`.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-16 | Tab por uma tela de cada tipo (lista, formulário, modal, pública) | Anel de 2px visível em todo controle, nos dois temas | Teste manual só com teclado |
| E07-REQ-16 | Revisão das 9 regras `outline` | Cada uma com substituto ou removida, em lista | Revisão de código registrada |
| E07-REQ-17 | Emular `prefers-reduced-motion` e `forced-colors` | Sem transição; bordas e foco com cores do sistema | Emulação do navegador |
| E07-REQ-18 | Leitor de tela ou árvore de acessibilidade em botões de ícone, menus, modais, tabelas | Nome, papel e `aria-sort` presentes | Inspeção da árvore de acessibilidade |
| E07-REQ-18 | Par de tokens abaixo da meta inserido de propósito | Verificador falha nomeando o par | Teste em `tools/ci/` |
| E07-REQ-20 | Validadores e gate | Saída `0` | CLI Docker `php:7.4-cli` |

Verify: Navegar só com Tab/Enter/Esc em `lancamentos.php`, no modal de novo lançamento e em `login.php`, nos dois temas, vendo sempre o foco; o verificador de contraste passa e falha ao inserir um par ruim.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Accessibility and keyboard (A-1 a A-5) e Remediation backlog (Slice 9)
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#accessibility-floor
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#contraste-verificado-wcag-2x-calculado
- standards — sistema/documentacao/PADROES_INTERFACE.md

## Notes

- Assumption: O verificador automatizado reaproveita o cálculo de contraste da história 2 e roda como script em `tools/ci/` chamado pelo CI.
- Assumption: "Impressão e `forced-colors`" (A-5): a impressão fica na história 5; aqui só `forced-colors`.
- Risco: remover `outline` sem substituto quebra navegação por teclado; cada regra das 9 precisa de decisão explícita no plano.
