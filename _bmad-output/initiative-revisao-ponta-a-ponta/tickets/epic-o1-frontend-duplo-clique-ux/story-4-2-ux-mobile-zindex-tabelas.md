---
id: "4.2"
epic: "epic-o1-frontend-duplo-clique-ux"
title: "UX Desktop/Mobile: z-index/focus trap entre modais, badge/dropdown de notificações, ordem CSS, categorias responsiva, dataBR/brl seguros e gráfico mobile"
status: "ready"
severity: "alto"
wave: "Onda 1"
---

# Story 4.2 — Correções de UX Desktop/Mobile, z-index, Notificações, CSS e Formatação JS

## Origem
- Onda 0 — Frontend/UX Achados 4 (`alto`), 5 (`alto`), 6 (`médio`), 7 (`médio`), 9 (`médio`), 10 (`médio`) e 11 (`baixo` — `window.alert` → `ERP.toast`).

## Escopo
1. **Badge de notificações visível no mobile (`<= 640px`) e dropdown dentro da viewport `360px` (Achados 4 e 7):**
   - `sistema/assets/css/financeiro.css`: excluir `.notif-badge` da regra `.main-header .navbar-nav .nav-link span:not(.badge):not(.notif-badge)` em `@media (max-width: 640px)`.
   - Em `<= 640px`, posicionar `.notif-menu` como `position: fixed; left: 10px; right: 10px; width: auto; top: 52px;` para nunca vazar fora da borda esquerda em `360px`.
2. **`z-index` e focus trap entre `.fin-modal` e `ERP.confirm`/`ERP.alert` (Achado 5 — Alto):**
   - `sistema/assets/css/erp_design_system.css`: manter `.modal.fin-modal { z-index: 2050 !important; }` e elevar `.modal.erp-modal { z-index: 2700 !important; }` (com backdrop compatível) para que `ERP.confirm`/`ERP.alert` sempre fiquem acima de `.fin-modal`.
   - `sistema/assets/js/app.js`: no handler de `Escape` e focus trap de `Tab`, verificar se há `.modal.erp-modal.in, .modal.erp-modal.show` aberto antes de agir sobre `.fin-modal.show` (evitando fechar o modal de fundo ao pressionar `Escape` em `ERP.confirm`).
3. **Ordem de carregamento CSS (`LayoutService.php`, Achado 6):**
   - Carregar `erp_design_system.css` **antes** de `financeiro.css` em `LayoutService.php` para que as regras responsivas mobile de `financeiro.css` prevaleçam sobre os defaults desktop de `erp_design_system.css`.
4. **`sistema/categorias.php` responsiva e com estado vazio (Achado 9):**
   - Envolver a `<table>` em `<div class="table-responsive">` e renderizar `.erp-empty-state` quando não houver categorias.
5. **Valores limite em JS (`app.js`, `projecao.js`, `cenario.js`, `inv_painel.js`, `dashboard.js`, `lancamentos.js`, Achados 10 e 11):**
   - `brl(v)` em `app.js`: proteger com `isFinite(Number(v)) ? Number(v) : 0` (nunca renderizar `R$ NaN`).
   - `dataBR(iso)` em `projecao.js`, `cenario.js`, `inv_painel.js`: validar formato `YYYY-MM-DD` retornando `'—'` se nulo/inválido.
   - `dashboard.js`: usar legenda `bottom` em viewports `< 640px` no gráfico de rosca `#ch-cat`.
   - `lancamentos.js`: substituir `window.alert(...)` por `ERP.toast.show(..., 'warning')`.

## Critérios de Aceite
- [ ] Testes automatizados (lint JS `node --check`, `validar_js_embutido.sh`, `validar_php.sh` e checks em `testes_seguranca.php` / `testes_revisao.php`) que falham antes da correção.
- [ ] 15/15 suítes PHP 7.4 verdes + revisão independente sem achados críticos/altos.
