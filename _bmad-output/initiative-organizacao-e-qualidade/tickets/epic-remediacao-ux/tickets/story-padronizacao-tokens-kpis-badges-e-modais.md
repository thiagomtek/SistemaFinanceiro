---
id: 4
type: story
title: "Padronização de tokens (38px, KPIs, .erp-switch, .erp-badge, modais e paginação)"
parent: "epic-remediacao-ux"
covers: ["E06-REQ-08", "E06-REQ-09", "E06-REQ-10", "E06-REQ-11"]
okrs: ["OKR-6"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/index.php
  - sistema/projecao.php
  - sistema/assets/js/projecao.js
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/lancamentos.php
  - sistema/fatura.php
  - sistema/fatura_modais.php
  - sistema/categorias.php
  - sistema/cartoes.php
  - sistema/importar_extrato.php
  - sistema/importar_fatura.php
  - sistema/usuarios.php
  - sistema/assets/js/app.js
after: [3]
refined: true
hitl: false
risk: medium
---

# Padronização de tokens (38px, KPIs, .erp-switch, .erp-badge, modais e paginação)

## Description

Executa o **Slice 4** da auditoria de UX: padroniza alturas em `38px` e paginação (`V-4`, `U-7`), completa `.kpi-icone` e grades de KPIs (`V-2`, `V-3`), migra checkboxes e badges legados (`V-5`, `V-6`) e alinha modais, cards, tabelas e proteção de backdrop (`V-7` e consistência estrutural).

## Requirements

- **E06-REQ-08 — Altura `38px` e paginação padrão:** WHEN filter bars and pagination render across screens, controls shall use `38px` height, `.form-control`, `data-pp-inicial="10"`, and truncation notice.
- **E06-REQ-09 — KPIs com `.kpi-icone` e grades equilibradas:** WHEN KPIs render across screens, cards shall include `.kpi-icone`, uniform `20px` values, and balanced grids.
- **E06-REQ-09 — Migração para `.erp-switch`, `.erp-checkbox` e `.erp-badge`:** WHEN toggles, checkboxes, and badges render across screens, markup shall replace legacy controls with `.erp-switch`, `.erp-checkbox`, and `.erp-badge`.
- **E06-REQ-10 — Padronização de modais e cards:** WHEN modals or cards render in `lancamentos.php`, `categorias.php`, `fatura_modais.php`, and `cartoes.php`, `#modal-excluir` shall use `#0f172a` header and `.card-tools`/`.form-grid`.
- **E06-REQ-10 — Consistência de tabelas em cartões e usuários:** WHEN `cartoes.php` or `usuarios.php` tables render, markup shall remove dead wrappers/cloned tables and apply `table-hover`.
- **E06-REQ-10 — Proteção de backdrop com `ERP.confirm`:** IF an `ERP.confirm` dialog is open above a `.modal`, THEN `app.js` shall ignore underlying backdrop clicks.
- **E06-REQ-11 (OKR-6) — Validação final e registro de versão:** WHEN Slice 4 completes, the builder shall pass PHP/JS lint and `testes_dominio.php`, updating `config_versao.php`, `config_novidades.php`, and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1` (VM compartilhada), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (suítes verdes antes e depois).
- Must not change: Tema base em `sistema/assets/css/admin_layout.css` e `sistema/assets/css/erp_design_system.css`; regras de negócio nos serviços.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E06-REQ-08 | Barras `.filtros` e paginação de `lancamentos.php` (`> 5000` e padrão) | Controles alinhados em `38px`, seletor com `.form-control`, início em `10` itens e aviso de limite | Inspeção visual + teste funcional |
| E06-REQ-09 | KPIs, checkboxes e badges nas telas listadas | `.kpi-icone` presente, grades equilibradas e zero `.badge` legado ou checkbox cru | Inspeção de markup/UI |
| E06-REQ-10 | `#modal-excluir`, `categorias.php`, `cartoes.php` (*Ver todas as faturas*), `ERP.confirm` sobre `.modal` | Cabeçalho `#0f172a`, `.card-tools`/`.form-grid`, sem tabela clonada duplicada e backdrop protegido | Teste funcional na UI |
| E06-REQ-11 | `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` + arquivos de versão | Saída `0` e registro em `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md` | CLI Docker + revisão de diff |

Verify: Rodar `validar_php.sh`, `validar_js_embutido.sh` e `testes_dominio.php` com saída 0, conferir alinhamento de `.filtros` e modais e registrar validação em `VALIDACOES_FUNCIONALIDADES.md`.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-remediacao-ux/epic-remediacao-ux.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 4)
- design — sistema/documentacao/PADROES_INTERFACE.md
