---
tracker_id: ""
type: epic
title: "Tema Escuro e Acessibilidade AA"
parent: "initiative-organizacao-e-qualidade"
covers: ["CAP-7"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5", "INV-6"]
sources:
  - _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/ux-system-tema-escuro-e-design.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - sistema/documentacao/PADROES_INTERFACE.md
companions:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/ux-system-tema-escuro-e-design.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
after: []
refined: true
risk: high
---

# Tema Escuro e Acessibilidade AA

## Description

Entrega o tema **Automático/Claro/Escuro** em todo o sistema (telas autenticadas, telas públicas, modais, gráficos, PWA e impressão), com visual ardósia azulado, preferência gravada na conta do usuário e acessibilidade **WCAG 2.x AA**. Adota integralmente os slices 5 a 10 da auditoria de UX v1.1.0 e os contratos `DESIGN.md` e `EXPERIENCE.md`, já aprovados. Nenhuma regra de negócio muda: o tema altera só cor, borda e sombra.

## Outcome

O usuário escolhe Automático, Claro ou Escuro, a escolha o acompanha em qualquer dispositivo sem piscar na abertura, e todas as telas, gráficos e categorias ficam legíveis nos dois temas, com foco de teclado visível, movimento reduzido respeitado e impressão sempre clara (`OKR-7`).

## OKRs

| ID | Measure | Baseline | Passable | Good | Excellent | How Measured | Owning Stories |
| --- | --- | --- | --- | --- | --- | --- | --- |
| OKR-7 | Prontidão e entrega do tema escuro com acessibilidade AA | 0 `var(--...)`, ~560 hex em 3 folhas CSS, 28 cores em JS, 8 estilos inline de cor; sem tema escuro; acessibilidade `Friction` | Tokens de cor em 100% das 3 folhas com gate de CI, contraste do claro em AA e seletor com persistência na conta (histórias 1 a 3) | + tema escuro completo nos componentes, estados e impressão, e gráficos e cores de categoria nos dois temas (histórias 4 a 6) | + acessibilidade AA (foco, movimento, contraste forçado, ARIA) e resíduos da v1.0.0 fechados (histórias 7 e 8), com as 14 telas conferidas nos dois temas e todos os pares de `DESIGN.md` com razão calculada | Contagem por `grep` de hex fora do bloco de tokens (gate de CI), cálculo de contraste WCAG dos pares de tokens, `ux-audit-sistema-financeiro.md` e `tools/ci/validar_*.sh` | 1, 2, 3, 4, 5, 6, 7, 8 |

## Invariants

- **INV-1 — Preservação da publicação em produção:** The system shall keep shared VM services running without altering the `Caddy -> fin_app -> fin_db` architecture.
- **INV-2 — Compatibilidade de runtime:** All PHP and SQL code shall remain compatible with PHP 7.4+ and MariaDB 10.5.
- **INV-3 — Isolamento por perfil:** All business data queries and mutations shall remain scoped by `perfil_id()`.
- **INV-4 — Portão de testes antes de refatorar:** All structural changes shall pass the corresponding `tools/ci/testes_*.php` suites before and after edits.
- **INV-5 — Tema só altera aparência:** The theme shall change only color, border and shadow, never measures, business rules or the data shown.
- **INV-6 — Cor de categoria intacta no banco:** The system shall never write a theme-adjusted color to `categorias.cor`.

## Requirements

- **E07-REQ-01 — Tokens nas folhas base:** WHEN `admin_layout.css` or `erp_design_system.css` loads, each shall reference colors only through `var(--...)`, with light-theme values declared once in `:root` per `DESIGN.md#colors`.
- **E07-REQ-02 — Tokens em `financeiro.css`:** WHEN `financeiro.css` loads, it shall reference colors only through `var(--...)` tokens declared in `:root`.
- **E07-REQ-03 — Estilos inline por classes:** WHEN a screen listed in audit finding D-3 renders, it shall apply color through CSS classes, with no inline `style` color.
- **E07-REQ-04 — Contraste do tema claro em AA:** WHEN the light theme renders muted text, primary text, success/warning text and field borders, they shall meet the ratios of `DESIGN.md#contraste-verificado-wcag-2x-calculado`.
- **E07-REQ-05 — Gate de CI contra hex novo:** IF a color literal appears outside the token block in the three stylesheets, THEN the CI gate shall fail.
- **E07-REQ-06 — Preferência na conta:** WHEN a user saves a theme choice, the system shall store `auto`, `claro` or `escuro` in a new `usuarios` column with default `auto`.
- **E07-REQ-07 — Seletor e troca ao vivo:** WHEN the user picks `Automático`, `Claro` or `Escuro` in the selector, the screen shall switch without reloading, per `EXPERIENCE.md#component-patterns`.
- **E07-REQ-08 — Primeira pintura, offline e falha de gravação:** WHEN a page loads, the server shall render `data-tema` before first paint; IF saving fails, THEN the system shall keep the theme locally and show the toast of `EXPERIENCE.md#state-patterns`.
- **E07-REQ-09 — Telas públicas:** WHEN `login.php` or `cadastro.php` renders, it shall follow the operating-system theme and offer the compact selector.
- **E07-REQ-10 — Tema escuro na base:** WHEN the dark theme is active, the base stylesheets shall render layout, navigation, cards, tables, fields and buttons with the `-dark` values of `DESIGN.md#colors`.
- **E07-REQ-11 — Tema escuro em modais, módulos e estados:** WHEN the dark theme is active, modals, `financeiro.css` modules and the empty, loading, error, read-only and disabled states shall render with `-dark` values.
- **E07-REQ-12 — Impressão sempre clara:** WHEN the user prints or exports a page, the output shall render in the light theme in any chosen theme.
- **E07-REQ-13 — Verificação nas 14 telas:** WHEN story 5 finishes, the 14 authenticated screens shall be checked in both themes, and every `DESIGN.md` pair shall carry a calculated ratio meeting its target.
- **E07-REQ-14 — Gráficos por tokens:** WHEN a chart renders or the theme changes, it shall read series, grid, axis and tooltip colors from the active tokens and recreate its instance.
- **E07-REQ-15 — Cores de categoria no escuro:** WHEN the dark theme shows a category color below 3:1 over `{colors.surface-dark}`, the UI shall raise its lightness until 3:1, keeping hue and saturation.
- **E07-REQ-16 — Foco visível:** WHEN a control receives keyboard focus, it shall show a 2px ring from `{colors.focus-ring}` or `{colors.focus-ring-dark}`, with no `outline` removed without a substitute.
- **E07-REQ-17 — Movimento reduzido e contraste forçado:** WHEN `prefers-reduced-motion: reduce` or `forced-colors: active` applies, the system shall skip theme transitions and keep user border and focus colors.
- **E07-REQ-18 — Semântica ARIA:** WHEN icon-only buttons, menus, modals and sortable tables render, each shall expose an accessible name and role.
- **E07-REQ-19 — Resíduos da v1.0.0:** WHEN the public screens, notice list or `ERP.confirm` render, they shall show password hints, block double submit, use the canonical empty state and protect the backdrop.
- **E07-REQ-20 (OKR-7) — Validação e registro de entrega:** WHEN any story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh` and the affected `testes_*.php`, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Story Coverage Matrix

| Story | Chunky Vertical Slice | Requirements Covered | Binding Invariants | OKRs Moved |
| --- | --- | --- | --- | --- |
| **1** | Slice 5a — Tokens nas folhas `admin_layout` e `erp_design_system`, sem mudança visual | E07-REQ-01, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5 | OKR-7 |
| **2** | Slice 5b — Tokens em `financeiro.css`, inline D-3, contraste do claro e gate de CI | E07-REQ-02, E07-REQ-03, E07-REQ-04, E07-REQ-05, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5 | OKR-7 |
| **3** | Slice 6 — Seletor de tema e persistência na conta | E07-REQ-06, E07-REQ-07, E07-REQ-08, E07-REQ-09, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5 | OKR-7 |
| **4** | Slice 7a — Tema escuro na base (layout, navegação, cartões, tabelas, campos, botões) | E07-REQ-10, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5 | OKR-7 |
| **5** | Slice 7b — Tema escuro em modais, estados e `financeiro.css`; impressão clara; 14 telas | E07-REQ-11, E07-REQ-12, E07-REQ-13, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5 | OKR-7 |
| **6** | Slice 8 — Gráficos e cores de categoria | E07-REQ-14, E07-REQ-15, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 | OKR-7 |
| **7** | Slice 9 — Acessibilidade AA | E07-REQ-16, E07-REQ-17, E07-REQ-18, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5 | OKR-7 |
| **8** | Slice 10 — Resíduos da v1.0.0 | E07-REQ-19, E07-REQ-20 | INV-1, INV-2, INV-3, INV-4, INV-5 | OKR-7 |

## Done when

- Zero cor literal fora do bloco de tokens nas três folhas CSS, com o gate de CI ativo, e os 4 pares de contraste do claro em AA (`OKR-7`, `INV-5`).
- Seletor Automático/Claro/Escuro grava na conta, vale em outro dispositivo, abre sem piscar e avisa por toast quando a gravação falha (`OKR-7`).
- As 14 telas autenticadas, os modais, os seis gráficos e as telas públicas conferidos nos dois temas, com impressão sempre clara e `categorias.cor` inalterado no banco (`INV-5`, `INV-6`).
- Navegação só por teclado, movimento reduzido, contraste forçado e nomes acessíveis verificados, e todos os pares de `DESIGN.md` com razão calculada (`OKR-7`).
- `validar_php.sh`, `validar_js_embutido.sh` e as suítes `testes_*.php` afetadas verdes, com versão, novidades, `ALTERACOES_DE_BANCO.md`, `DICIONARIO_DADOS.md` e `VALIDACOES_FUNCIONALIDADES.md` atualizados (`INV-1` a `INV-4`).

## Boundaries

- Non-goal: Mudar regras de negócio, medidas, tipografia, breakpoints ou criar telas novas; o tema é uma camada transversal.
- Non-goal: Conformidade AAA ou temas além de Automático/Claro/Escuro; ícones PWA (`assets/icons/*.png`), `theme-color` e `background_color` de `#0f172a` seguem como estão (D-7, D-9).
- Non-goal: Corrigir achados fora dos slices 5 a 10 da auditoria v1.1.0; registrar e perguntar.
- Touch point: `sql/schema.sql` e `sql/alteracoes/` — coluna nova em `usuarios`; owner: `epic-banco-e-documentacao`.
- Touch point: `sistema/documentacao/PADROES_INTERFACE.md` — contrato visual que passa a descrever tokens e tema; owner: `epic-ui-e-pendencias-p3`.
- Touch point: `sistema/assets/css/admin_layout.css` e `erp_design_system.css` — este épico os altera, o que supera o non-goal de `epic-remediacao-ux`.

## References

- [parent — _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md, section Capabilities]
- [ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog]
- [design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md]
- [design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md]
- [design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html]
- [standards — sistema/documentacao/PADROES_INTERFACE.md]

## Notes

- Decision (2026-12-11): O usuário decidiu tema Automático/Claro/Escuro com padrão Automático; visual ardósia azulada; meta WCAG 2.x AA; preferência gravada no banco, em coluna nova de `usuarios`; cores de `categorias.cor` ajustadas no escuro até 3:1 sem alterar o banco; impressão sempre clara.
- Decision (2026-12-11): Sofia fatiou os slices 5 a 10 da auditoria v1.1.0 em 8 histórias. O slice 5 (centenas de trocas de hex) e o slice 7 (14 telas nos dois temas) foram divididos em duas histórias cada, por serem grandes demais para uma conversa de build. Os slices 6, 8, 9 e 10 viraram uma história cada. Ordem linear 1 → 8, que respeita 5 → 6 → 7 → 8 e depois 9 e 10; a história 8 vem depois da 7 porque as duas tocam `app.js` e `erp_dialogs.js`.
- Decision (2026-12-11): A meta WCAG AA supera o non-goal de acessibilidade do `epic-remediacao-ux` (já concluído); este épico é o dono dessa meta.
- Assumption: A atribuição das 4 correções de contraste do claro pertence à história 2, não à 1. A história 1 cria tokens por papel (texto atenuado, borda de campo etc.) com o valor atual, e a história 2 só muda esses valores.
- Assumption: A coluna de preferência fica em `usuarios` (tabela global de autenticação, sem `perfil_id`), por decisão do usuário. O nome da coluna e o service dono da leitura e gravação ficam para o plano da história 3.
- Decision (2026-12-11): O contrato `DESIGN.md#colors` fala em "três ajustes de contraste" no claro, mas a tabela da auditoria e do próprio `DESIGN.md` lista quatro (texto atenuado, primário como texto, verde e laranja como texto, borda de campo). Sofia adotou os quatro, sem impacto de regra de negócio.
- Parked: Reconferir o padrão inicial de paginação de Lançamentos (audit U-7: 25 vs `data-pp-inicial="10"` do épico 6) é só conferência na história 8. Se houver divergência real, registrar e perguntar; não corrigir.
