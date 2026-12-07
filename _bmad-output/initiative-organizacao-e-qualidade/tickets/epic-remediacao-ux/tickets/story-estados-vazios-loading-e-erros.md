---
id: 3
type: story
title: "Estados vazios canônicos (.erp-empty-state), loading e tratamento de erro"
parent: "epic-remediacao-ux"
covers: ["E06-REQ-06", "E06-REQ-07", "E06-REQ-11"]
okrs: ["OKR-6"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/contas.php
  - sistema/fatura.php
  - sistema/index.php
  - sistema/assets/js/dashboard.js
  - sistema/projecao.php
  - sistema/assets/js/projecao.js
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/investimentos.php
  - sistema/usuarios.php
  - sistema/importar_extrato.php
  - sistema/importar_fatura.php
  - sistema/assets/js/lancamentos.js
after: [2]
refined: true
hitl: false
risk: low
---

# Estados vazios canônicos (.erp-empty-state), loading e tratamento de erro

## Description

Executa o **Slice 3** da auditoria de UX: substitui `.vazio`, textos soltos e gráficos zerados pelo componente canônico `.erp-empty-state`, adota `ERP.btnLoading` nas ações assíncronas e garante feedback e recuperação explícita de falhas de API (`U-8`).

## Requirements

- **E06-REQ-06 — Substituição de `.vazio` e mensagens soltas:** WHEN `contas.php`, `fatura.php`, `index.php`, `projecao.php`, `cenario.php`, `investimentos.php`, `usuarios.php`, `importar_extrato.php`, or `importar_fatura.php` has zero items, the UI shall render `.erp-empty-state`.
- **E06-REQ-06 — Estado vazio em gráficos do dashboard:** IF `ch-rd` (*Receitas × despesas*) or `ch-proj` (*Patrimônio projetado*) has no data points, THEN `dashboard.js` shall render `.erp-empty-state` instead of empty chart axes.
- **E06-REQ-07 — Loading canônico com `ERP.btnLoading`:** WHEN async submissions run in `projecao.js`, `cenario.js`, `importar_extrato.php`, or `importar_fatura.php`, the script shall use `ERP.btnLoading` instead of manual `disabled`/`innerHTML` toggles.
- **E06-REQ-07 — Recuperação e alerta de falhas de API:** IF `api_projecao_risco.php` fails, THEN `projecao.js` shall show a retry alert button.
- **E06-REQ-07 — Notificação de falha em favoritos:** IF `api_favoritos.php` fails, THEN `lancamentos.js` shall notify the user via `ERP.toast.error`.
- **E06-REQ-11 (OKR-6) — Validação de sintaxe e domínio:** WHEN Slice 3 edits complete, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, and `testes_dominio.php`.

## Invariants & Boundaries

- Binding invariants: `INV-1` (VM compartilhada), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (suítes verdes antes e depois).
- Must not change: Contratos JSON das APIs; regras de cálculo financeiro em `*Service.php`.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E06-REQ-06 | Perfil sem lançamentos, contas, cartões, usuários ou gráficos zerados | Todas as seções vazias exibem `.erp-empty-state` (sem `.vazio` nem eixos zerados) | Teste visual com perfil vazio |
| E06-REQ-07 | Submit em `projecao.php`, `cenario.php`, `importar_extrato.php`, `importar_fatura.php` | Botão exibe estado de carregamento via `ERP.btnLoading` | Teste funcional na UI |
| E06-REQ-07 | Simulação de erro `500` em `api_favoritos.php` e `api_projecao_risco.php` | `lancamentos.js` dispara `ERP.toast.error`; `projecao.js` exibe alerta com botão tentar novamente | Teste com mock/network fail |
| E06-REQ-11 | `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` | Saída `0` sem erros | CLI Docker `php:7.4-cli` |

Verify: Abrir telas com perfil vazio e simular erro `500` em `api_favoritos.php` e `api_projecao_risco.php`, confirmando `.erp-empty-state`, `ERP.btnLoading` e alertas de erro.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-remediacao-ux/epic-remediacao-ux.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 3)
- design — sistema/documentacao/PADROES_INTERFACE.md
