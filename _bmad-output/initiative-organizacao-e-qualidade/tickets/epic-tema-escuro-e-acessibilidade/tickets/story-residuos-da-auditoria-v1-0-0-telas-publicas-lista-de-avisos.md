---
id: 8
type: story
title: "Resíduos da auditoria v1.0.0: telas públicas, lista de avisos e backdrop"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-19", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-v1.0.0-2026-12-06.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/login.php
  - sistema/cadastro.php
  - sistema/cartoes.php
  - sistema/assets/js/app.js
  - sistema/assets/js/erp_dialogs.js
  - sistema/projecao.php
  - sistema/lancamentos.php
after: [7]
refined: true
hitl: false
risk: low
---

# Resíduos da auditoria v1.0.0: telas públicas, lista de avisos e backdrop

## Description

Executa o **Slice 10** da auditoria v1.1.0: dicas dos critérios de senha e bloqueio de duplo envio em `login.php` e `cadastro.php`, `.notif-vazio` canônico, limpeza de código morto, proteção do backdrop com `ERP.confirm` aberto e reconferência de U-6 e U-7.

## Requirements

- **E07-REQ-19 — Dicas de senha:** WHEN `login.php` or `cadastro.php` renders a password field, it shall show the password criteria next to the field.
- **E07-REQ-19 — Duplo envio:** WHEN the user submits the form of `login.php` or `cadastro.php`, the page shall disable the submit button until the response arrives.
- **E07-REQ-19 — Falha de envio:** IF the submit fails or returns an error, THEN the page shall re-enable the button and keep the typed values.
- **E07-REQ-19 — Aviso vazio canônico:** WHEN the notice list has no items, `app.js` shall render `.erp-empty-state` instead of `.notif-vazio`.
- **E07-REQ-19 — Código morto:** WHEN the story finishes, the dead code of `cartoes.php` and `app.js` named by the audit shall be removed without changing behavior.
- **E07-REQ-19 — Backdrop:** WHEN `ERP.confirm` is open, a click on the backdrop shall not close any modal underneath.
- **E07-REQ-19 — Reconferência U-6 e U-7:** WHEN the story finishes, the builder shall report the current state of U-6 (Projeção) and U-7 (paginação de Lançamentos) against `PADROES_INTERFACE.md`.
- **E07-REQ-19 — Divergência:** IF U-6 or U-7 diverges from the standard, THEN the builder shall record it and ask before changing anything.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` and the gate of story 2, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1`, `INV-2`, `INV-3`, `INV-4`, `INV-5`.
- Must not change: regras de senha e de autenticação do servidor (só dicas e bloqueio de duplo envio no cliente); regras de paginação; qualquer achado fora de U-4, U-5, `.notif-vazio`, código morto e backdrop.
- As telas públicas usam só tokens e seguem os dois temas.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-19 | `login.php` e `cadastro.php` | Dicas de senha visíveis ao lado do campo | Teste manual |
| E07-REQ-19 | Duplo clique em enviar; envio com erro | Um só envio; botão reabilitado e valores mantidos no erro | Teste manual com rede lenta |
| E07-REQ-19 | Lista de avisos sem itens | `.erp-empty-state` | Teste manual |
| E07-REQ-19 | Clicar fora com `ERP.confirm` aberto sobre um modal | Nada fecha por baixo | Teste manual |
| E07-REQ-19 | U-6 e U-7 | Estado reportado e divergência registrada, sem correção | Relatório na validação |
| E07-REQ-20 | Validadores e gate | Saída `0` | CLI Docker `php:7.4-cli` |

Verify: Clicar duas vezes em "Entrar" com rede lenta gera uma só requisição, abrir os avisos sem itens mostra o estado canônico e clicar fora de um `ERP.confirm` não fecha o modal de baixo.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Status dos achados da v1.0.0 e Remediation backlog (Slice 10)
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-v1.0.0-2026-12-06.md
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#state-patterns
- standards — sistema/documentacao/PADROES_INTERFACE.md

## Notes

- Assumption: Os critérios de senha mostrados são os que o servidor já aplica (`login.php:81`, `cadastro.php:64,66` na auditoria); não se cria regra nova.
- Assumption: O bloqueio de duplo envio é feito por script próprio das duas telas públicas, já que elas não carregam `app.js` nem `erp_dialogs.js`.
- Parked: Qualquer divergência encontrada em U-6 ou U-7 vira pergunta ao usuário (política de escopo do `AGENTS.md`).
