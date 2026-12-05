---
id: "7.3"
epic: "epic-o5-revisao-total-final"
title: "Debounce/sequência em fetch, duplo envio em lote, pageshow em confirmações, overflow mobile 360px e segurança JS"
status: "done"
severity: "médio"
wave: "Onda 5"
---

# Story 7.3 — UX Desktop/Mobile, JS e Resiliência de Formulários (Onda 5 Rodada 1)

## Origem
- Onda 5 Rodada 1 — Auditor Cego 3 (UX/Frontend/JS/CSS).

## Escopo
1. **Race condition e debounce em `fetch` (`sistema/investimentos.php`, `sistema/assets/js/projecao.js`):**
   - `investimentos.php`: debounce (200 ms) + contador de sequência (`++seqPrevia`) na prévia de resgate, descartando respostas antigas; não disparar `previa(false)` quando `#modal-resgatar` estiver fechando (`!modal.classList.contains('show')`).
   - `projecao.js`: controle de sequência (`++seqProj` / `++seqRisco`) em `carregar()` e `carregarRisco()`, restaurando `#p-carregando` ao iniciar nova carga.
2. **Duplo envio em lote e `pageshow` bfcache (`sistema/assets/js/lancamentos.js`, `sistema/assets/js/app.js`):**
   - `lancamentos.js`: em `#lote-aplicar-valor`, usar `f.requestSubmit ? f.requestSubmit() : ...` (ou chamar `travarFormularioPost` / disparar evento `submit` cancelável) e limpar inputs hidden antigos antes de adicionar novos, sem remover `name` permanentemente em caso de cancelamento.
   - `app.js`: no evento `pageshow`, limpar também `dataset.confirmado` dos botões `[data-confirmar-click]` (além dos `<form>`).
3. **Overflow horizontal mobile `<= 360px` (`sistema/investimentos.php`, `sistema/assets/css/financeiro.css`, `sistema/fatura.php`):**
   - `investimentos.php`: substituir `minmax(320px, 1fr)` por `minmax(min(100%, 300px), 1fr)`.
   - `financeiro.css`: em `.dim-grid`, usar `minmax(min(100%, 280px), 1fr)`; em `.filtros .opcao-caixa`, permitir quebra em telas `<= 640px` (`white-space: normal`).
   - `fatura.php`: adicionar `flex-wrap` no container de botões de ação em `.filtros .campo`.
4. **Ações destrutivas sem confirmação e `.chk-item:disabled` (`sistema/assets/js/lancamentos.js`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`):**
   - Adicionar `data-confirmar` / `ERP.confirm` ao remover anexo (`lancamentos.js`) e ao remover arquivo na revisão (`importar_extrato.php`).
   - `importar_fatura.php`: em `[data-sel]` e `#sel-todos`, respeitar `if (!c.disabled)` ao marcar/desmarcar `.chk-item`.
5. **Formatação numérica segura (`sistema/assets/js/projecao.js`, `sistema/assets/js/cenario.js`, `sistema/investimentos.php`):**
   - Proteger `pct()`, `num()`, `fmt()` contra `NaN`/`null` (`isFinite`) e adicionar fallback em `TOL[a.perfil.tolerancia] || '—'`.
