---
id: 2
type: story
title: "Entrega das 5 funcionalidades P3 (contas, favoritos e desempenho)"
parent: "epic-ui-e-pendencias-p3"
covers: ["E04-REQ-05", "E04-REQ-06", "E04-REQ-07"]
okrs: ["OKR-4"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - README.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/index.php
  - sistema/contas.php
  - sistema/lancamentos.php
  - sql/schema.sql
after: [1]
refined: true
hitl: false
risk: medium
---

# Entrega das 5 funcionalidades P3 (contas, favoritos e desempenho)

## Description

Implementa as 5 pendências P3 listadas no `README.md` (atalho "adicionar despesa" na conta, logos/cores das contas, favoritos de descrição, gráfico de rosca de receitas por categoria e "Meu desempenho"), com toda lógica centralizada em `sistema/servicos/` e escopada por `perfil_id()`.

## Requirements

- **E04-REQ-05 — Atalho de despesa, logos/cores de contas e favoritos de descrição (P3):** WHEN a user manages accounts or creates transactions, the system shall offer a quick "adicionar despesa" shortcut per account, customizable account logos/colors, and saved description favorites scoped by `perfil_id()`.
- **E04-REQ-06 — Rosca de receitas por categoria e painel "Meu desempenho" (P3):** WHEN a user opens the dashboard (`sistema/index.php`), the system shall display a Chart.js doughnut chart of revenues by category (destroying prior instances before recreate) and a "Meu desempenho" summary scoped by `perfil_id()`.
- **E04-REQ-07 (OKR-4) — Sincronização de schema, testes e validação (P3):** IF any P3 feature requires a new column or table, THEN the builder shall provide idempotent MariaDB 10.5 SQL in `sql/alteracoes/`, mirror it in `sql/schema.sql`, update `ALTERACOES_DE_BANCO.md` and `DICIONARIO_DADOS.md`, and pass all affected `tools/ci/testes_*.php` suites.

## Invariants & Boundaries

- Binding invariants: `INV-1` (VM compartilhada), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (testes verdes antes e depois).
- Must not change: Regras de saldo/fatura existentes em `CadastroService.php`, `LancamentoService.php` e `DashboardService.php` sem aprovação explícita.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E04-REQ-05 | Criar conta com cor/logo, acionar atalho "adicionar despesa" e salvar favorito de descrição | Dados persistidos por `perfil_id()` e isolados entre usuários | Testes em `tools/ci/` + validação visual |
| E04-REQ-06 | Dashboard com receitas em múltiplas categorias | Gráfico Chart.js de rosca renderiza em pt-BR e "Meu desempenho" exibe indicadores corretos | Teste de serviço + validação visual |
| E04-REQ-07 | `sql/alteracoes/*.sql` (se criado) + `validar_php.sh` + `validar_js_embutido.sh` + `testes_*.php` | SQL idempotente (2 execuções), 0 falhas nos testes e docs sincronizados | Docker `php:7.4-cli` + MariaDB 10.5 |

Verify: Rodar `validar_php.sh`, `validar_js_embutido.sh` e todas as suítes `tools/ci/testes_*.php` afetadas com 0 falhas, e registrar versão/validação em `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md`.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-ui-e-pendencias-p3/epic-ui-e-pendencias-p3.md, section Requirements
- design — sistema/documentacao/PADROES_INTERFACE.md
- backlog — README.md, section Pendências (P3)
