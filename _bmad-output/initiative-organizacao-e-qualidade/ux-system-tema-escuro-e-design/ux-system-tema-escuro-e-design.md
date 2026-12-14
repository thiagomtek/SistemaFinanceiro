---
title: "Sistema de UX — Tema escuro e revisão de design"
template: ux-system
label: "System UX Design"
version: 1.0.0
category: ux-product
description: "Initiative UX system: DESIGN.md visual tokens and EXPERIENCE.md shared IA, components, and accessibility."
not_for: "One epic's screen flows and mockups under an existing design system (`ux-epic`); corporate brand kit and logo (`brand-identity`); public marketing site (`website-design`); single-flow tool (`ux-quick`); single story fitting existing patterns (`bmad-build`)."
agents: [bmad-agent-ux-designer]
companions: [DESIGN.md, EXPERIENCE.md]
facilitation_order: [design-brief-and-foundation, visual-identity-and-tokens, information-architecture, component-and-state-patterns, interaction-and-accessibility, key-system-flows, artifacts-and-handoffs, open-questions]
guidance: /home/thiago/git/sistemaFinanceiro/.agents/skills/bmod-method/doc-templates/guidance-method.md
rubric: /home/thiago/git/sistemaFinanceiro/.agents/skills/bmod-method/doc-templates/rubric-ux.md
status: final
created: "2026-12-11"
updated: "2026-12-11"
view: offer
mode: freeform
---

<!-- The template, from /home/thiago/git/sistemaFinanceiro/.claude/skills/bmod-method/doc-templates/template-ux-system.md. -->

<!-- purpose: Shared UX contract across epics: DESIGN.md visual identity tokens and EXPERIENCE.md global navigation, behavioral rules, state patterns, accessibility floor, and cross-epic flows. -->

<!-- stance: Elicit and capture the user's design direction — never impose a house style or volunteer colors unless a brand/system is already confirmed. Coach non-UX users by showing concrete options via caller-supplied creative tools (or direct interactive HTML/SVG when invoked standalone) or dissecting real examples rather than asking UX theory questions. Read caller-supplied UX references and examples (`design-md-spec.md`, `DESIGN.md` and `EXPERIENCE.md` examples, and `external-design-tools.md` when external tools or imports are used; falling back to `bmad-agent-ux-designer`'s installed references if present, otherwise following the writing rules below directly). Apply the Coupling Test: system tokens, shared chrome, global interaction primitives, and accessibility floor live here; per-epic screen details, field microcopy, and epic mockups wait for `ux-epic`. -->

<!-- opening: When the user brings an existing `DESIGN.md` or `EXPERIENCE.md`, read it first and surface any broken hex colors, token mismatches, contrast concerns, or missing state rules early. Read any active ticket (`initiative-*.md` or `program-*.md`), `trigger-map`, `branding/DESIGN.md`, `design-direction`, PRD, or existing codebase/design system before asking anything. Confirm form-factor, which design-system posture applies (ad-hoc, organic growth, component-library delta like shadcn, or inherited org brand kit), whether any formal accessibility standard should apply (opt-in — keep only basic human legibility if none is requested), whether to explore lo-fi structure/flows first or go straight to styled visual explorations, and where external design tools help. -->

<!-- inputs: Ticket Requirements, `trigger-map` / `design-direction`, PRD journeys and invariants, existing `branding/` kit or `imports/`, and user-confirmed aesthetic, typography, and behavioral trade-offs. -->

<!-- writing:
  - Write the two peer contracts directly into `{run}/DESIGN.md` (Google Labs YAML frontmatter tokens + canonical sections) and `{run}/EXPERIENCE.md` (clean linkable `##` sections so tickets and `bmad-build` cite `EXPERIENCE.md#<section>` directly). Keep `{doc}` concise as the run router/index linking both companions and promoted artifacts rather than duplicating tables.
  - Keep three-tier token discipline (`Raw -> Semantic -> Component`), and record only deltas and references when inheriting a brand package or UI system.
  - Lock a consistent product-wide Tone of Voice in `EXPERIENCE.md` for UI microcopy (labels, buttons, errors, empty states, toasts), distinct from page-level persuasive copy.
  - In prose, backtick `{path.to.token}` and UI interpolation tokens such as `` `{name}` ``; inside `DESIGN.md` YAML frontmatter, ensure every `{path.to.token}` points to a key defined in that frontmatter or an inherited parent.
  - If starting from Stitch, Claude Design, Figma, or v0 exports, distill visuals into `DESIGN.md` and run a Missing-States & Behavior Pass to settle empty, loading, error, offline, permission, and accessibility rules in `EXPERIENCE.md`.
  - Render visual options into `{run}/.working/`, confirm mock coverage across IA surfaces before Review, promote keepers to `{run}/mockups/` or `{run}/wireframes/`, link inline at the relevant spine section, and state once that `DESIGN.md` and `EXPERIENCE.md` win on conflict with any mock or import.
  - Set `status: final` and `updated` on both `{run}/DESIGN.md` and `{run}/EXPERIENCE.md` alongside `{doc}` at Close.
-->

<!-- done when: Form-factor and UI-system inheritance are settled; every `DESIGN.md` token referenced in components or prose resolves cleanly with verified contrast; every cross-epic surface, state pattern, and stated user need closes through a named-protagonist flow; kept visuals are promoted and linked inline; and `EXPERIENCE.md` headings form stable `#<section>` anchors. -->

# Sistema de UX — Tema escuro e revisão de design

## Table of Contents

- [Design brief and foundation](#design-brief-and-foundation)
- [Visual identity and tokens](#visual-identity-and-tokens)
- [Information architecture](#information-architecture)
- [Component and state patterns](#component-and-state-patterns)
- [Interaction and accessibility](#interaction-and-accessibility)
- [Key system flows](#key-system-flows)
- [Artifacts and handoffs](#artifacts-and-handoffs)
- [Open questions](#open-questions)

## Design brief and foundation

Contratos: [DESIGN.md](DESIGN.md) e [EXPERIENCE.md](EXPERIENCE.md). Fontes: iniciativa `initiative-organizacao-e-qualidade`, [auditoria de UX](../ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md), [PADROES_INTERFACE.md](../../../sistema/documentacao/PADROES_INTERFACE.md) e o CSS atual (`admin_layout.css`, `erp_design_system.css`, `financeiro.css`). Formato: web responsivo e PWA. O sistema **estende** o design atual, sem criar nova marca. Hoje não existe nenhuma variável CSS (0 `var(--...)`) e há cerca de 560 cores hex fixas, 28 em JavaScript (gráficos) e 8 estilos inline de cor em PHP, então o primeiro passo técnico é extrair tokens.

## Visual identity and tokens

Direção escolhida: **ardósia azulada**, continuando a sidebar e os modais atuais. Papéis de cor em claro e escuro, com contraste WCAG AA calculado; ajustes necessários no claro (texto atenuado, primário, verde e laranja como texto, bordas de campo) estão em `DESIGN.md#colors`.

## Information architecture

Sem tela nova. Seletor de tema (Automático, Claro, Escuro) na navbar e nas telas públicas; padrão Automático. Ver `EXPERIENCE.md#information-architecture`.

## Component and state patterns

Seletor com três opções, troca ao vivo sem recarregar, gráficos recriados com tokens, impressão sempre clara, aplicação do tema antes da primeira pintura. Estados vazio, loading, erro, somente leitura e offline cobertos nos dois temas. Ver `EXPERIENCE.md#component-patterns` e `#state-patterns`.

## Interaction and accessibility

Meta formal **WCAG 2.x AA** (escolha do usuário). Foco visível, movimento reduzido, contraste forçado e teclado no seletor. Ver `EXPERIENCE.md#accessibility-floor`.

## Key system flows

Três fluxos: Marina troca o tema à noite; Rafael confere lançamentos no PWA; Ana imprime em tema claro. Ver `EXPERIENCE.md#key-flows`.

## Artifacts and handoffs

Prévia interativa: [previa-tema-escuro.html](mockups/previa-tema-escuro.html) (Dashboard, tabela, gráfico, modal com erro, seletor Automático/Claro/Escuro). A validar com o usuário antes de fatiar. Entrega seguinte: Sofia fatia em histórias (extração de tokens, tema escuro por área, gráficos, seletor e persistência, revisão final).

## Open questions

**Decisões do usuário (2026-12-11):**

- **Persistência no banco, na conta do usuário.** Exige coluna nova em `usuarios` (preferência de tema: `auto`, `claro` ou `escuro`, padrão `auto`). Segue o `AGENTS.md`: backup antes, SQL idempotente compatível com MariaDB 10.5 em `sql/alteracoes/AAAAMMDD_descricao.sql`, espelho em `sql/schema.sql`, registro em `sistema/documentacao/ALTERACOES_DE_BANCO.md`. A leitura vai no `Service` e a gravação em endpoint `api_*.php` com CSRF. Para evitar piscar na primeira pintura, o tema vem renderizado pelo servidor (`data-tema` no `<html>`), com cópia em `localStorage` para o PWA offline e telas públicas.
- **Reauditar a UI atual antes de fatiar.** A nova auditoria (UX Audit pós-v1.18.31) vem antes de Sofia fatiar em histórias.

**Aprovado em 2026-12-11:** a paleta e a prévia ([previa-tema-escuro.html](mockups/previa-tema-escuro.html)).

**Decidido em 2026-12-11:** cores de categoria escolhidas pelo usuário (`categorias.cor`) são **ajustadas automaticamente** no tema escuro (luminosidade elevada até o contraste mínimo de 3:1 sobre a superfície escura), sem alterar o valor guardado no banco nem exigir que o usuário refaça as cores.

**Sem questões abertas.**
