# Retrospectiva BMAD — Epic 4 (`epic-o1-frontend-duplo-clique-ux`)

**Data:** 2026-12-05  
**Iniciativa:** `initiative-revisao-ponta-a-ponta`  
**Decisão de aceitação:** **ACEITO** (2/2 histórias concluídas, revisadas independentemente e integradas em `feat/revisao-ponta-a-ponta`; **Onda 1 encerrada 100%**).

## Entregas Verificadas
- **Story 4.1 (`v1.18.6`, crítico):** Anti-duplo clique global em formulários POST (adiando `disabled`/`ERP.btnLoading` para `setTimeout(..., 0)` preservando `name=value` do submitter) e em `ERP.confirm`, wrapper `window.finFetchJson` tratando 401/419/redirect HTML com flag única, `urlNotificacaoSegura` sem `esc()` duplicado e Service Worker dinâmico sem URL hardcoded Tailscale (`DEC-004`).
- **Story 4.2 (`v1.18.13`, alto):** Badge e dropdown de notificações no mobile (`<= 640px`), `.modal.erp-modal` em `z-index: 2700` acima de `.fin-modal` com focus trap e `Escape` seguros, ordem CSS `erp_design_system.css` antes de `financeiro.css` com especificidade correta de `.modal-dialog` no mobile, `categorias.php` responsiva + `.erp-empty-state`, `brl()`/`dataBR()` seguros, legenda mobile em `#ch-cat` e remoção de `window.alert()`.

## Lições Aprendidas
1. **Revisão independente na Story 4.1 evitou bug gravíssimo:** desabilitar `submitter` sincronamente no evento `submit` omitiria `name=value` em `importar_fatura.php`, `importar_extrato.php` e `lancamentos.php`.
2. **Ordem de CSS + especificidade:** mudar a ordem de `<link>` ajuda, mas regras com `!important` em seletores compostos (`.fin-modal .modal-dialog`) ainda exigem especificidade equivalente nas media queries de `financeiro.css`.
