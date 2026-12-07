---
id: 1
type: story
title: "Responsividade mobile e sobreposição de .fin-field-suffix"
parent: "epic-remediacao-ux"
covers: ["E06-REQ-01", "E06-REQ-02", "E06-REQ-11"]
okrs: ["OKR-6"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/financeiro.css
  - sistema/index.php
  - sistema/usuarios.php
  - sistema/lancamentos.php
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/assets/js/dashboard.js
  - sistema/perfil.php
  - sistema/login.php
  - sistema/cadastro.php
  - sistema/projecao.php
after: []
refined: true
hitl: false
risk: medium
---

# Responsividade mobile e sobreposição de .fin-field-suffix

## Description

Executa o **Slice 1** da auditoria de UX: resolve a sobreposição de sufixos multi-palavra em `.fin-field-suffix` (`V-1`) e elimina as quebras de responsividade mobile em `<= 640px` (`R-1` a `R-7`).

## Requirements

- **E06-REQ-01 — Espaçamento de `.fin-field-suffix`:** WHEN `.fin-field-suffix` renders multi-word suffixes (`% do CDI`, `% a.a.`) in `projecao.php`, `financeiro.css` shall provide right padding preventing overlap with input text.
- **E06-REQ-02 — Tabelas responsivas no dashboard e usuários:** WHEN `index.php` (*Próximos vencimentos*, *Meu desempenho*) or `usuarios.php` (`#us-matriz`) renders tables, the markup shall wrap them in `.table-responsive` without inline `200px` widths.
- **E06-REQ-02 — Campos fluidos e painéis mobile:** WHEN `lancamentos.php`, `cenario.php`, `cenario.js`, or `perfil.php` renders at `<= 640px`, CSS classes shall replace inline fixed widths (`180px`, `90px`), wrap `.painel > h4`, and add `8px` button gaps.
- **E06-REQ-02 — Padding em telas públicas e legenda responsiva:** WHEN `login.php` or `cadastro.php` renders, `body.login-page` shall apply `16px` horizontal padding.
- **E06-REQ-02 — Legenda responsiva nos gráficos:** WHEN `dashboard.js` doughnut charts resize, Chart.js shall reposition legends dynamically between `bottom` and `right`.
- **E06-REQ-11 (OKR-6) — Validação de sintaxe e domínio:** WHEN Slice 1 edits complete, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, and `testes_dominio.php`.

## Invariants & Boundaries

- Binding invariants: `INV-1` (VM compartilhada), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (suítes verdes antes e depois).
- Must not change: Tema base em `sistema/assets/css/admin_layout.css` e `sistema/assets/css/erp_design_system.css`; regras de negócio dos serviços.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E06-REQ-01 | `projecao.php` com sufixos `% do CDI` e `% a.a.` | Sufixo não cobre texto digitado nem placeholder | Inspeção CSS/DOM em `375x812` e desktop |
| E06-REQ-02 | Viewport `375x812` em `index.php`, `usuarios.php`, `lancamentos.php`, `cenario.php`, `perfil.php`, `login.php`, `cadastro.php` | Ausência de overflow horizontal no `body`, cards e modais; botões com `gap` | Teste visual responsivo (`375x812`) |
| E06-REQ-02 | Redimensionamento/rotação em `index.php` (`dashboard.js`) | Legenda dos gráficos de rosca ajusta entre `bottom` e `right` | Teste de resize no navegador |
| E06-REQ-11 | `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` | Saída `0` sem erros | CLI Docker `php:7.4-cli` |

Verify: Confirmar em viewport `375x812` ausência de overflow horizontal e sufixos legíveis em `projecao.php`, com `validar_php.sh` e `validar_js_embutido.sh` verdes.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-remediacao-ux/epic-remediacao-ux.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 1)
- design — sistema/documentacao/PADROES_INTERFACE.md
