---
id: 1
type: story
title: "Dicionário de dados das 21 tabelas e alinhamento documental"
parent: "epic-banco-e-documentacao"
covers: ["E02-REQ-01", "E02-REQ-02", "E02-REQ-03"]
okrs: ["OKR-2"]
invariants: ["INV-2"]
context:
  - sql/schema.sql
  - README.md
  - sistema/documentacao/DOCUMENTACAO_TECNICA.md
  - sistema/documentacao/ALTERACOES_DE_BANCO.md
  - sistema/documentacao/MIGRACAO_BANCO_PRODUCAO.md
  - sistema/documentacao/README.md
after: []
refined: true
hitl: false
risk: low
---

# Dicionário de dados das 21 tabelas e alinhamento documental

## Description

Documenta todas as 21 tabelas de `sql/schema.sql` em `sistema/documentacao/DICIONARIO_DADOS.md` e elimina divergências em `README.md`, `DOCUMENTACAO_TECNICA.md` e `MIGRACAO_BANCO_PRODUCAO.md`.

## Requirements

- **E02-REQ-01 — Dicionário de dados completo:** WHEN `sistema/documentacao/DICIONARIO_DADOS.md` is authored from `sql/schema.sql`, the document shall list all 21 tables with their columns, types, nullability, defaults, keys, and `perfil_id` scoping role.
- **E02-REQ-02 — Consolidação e alinhamento de docs:** WHEN documentation alignment finishes, `README.md` shall point to `sistema/documentacao/README.md` and Docker `php:7.4-cli` commands, `DOCUMENTACAO_TECNICA.md` L40 shall align to `AD-1`, and `MIGRACAO_BANCO_PRODUCAO.md` content shall be consolidated into `ALTERACOES_DE_BANCO.md`.
- **E02-REQ-03 (OKR-2) — Índice completo de documentação:** WHEN `sistema/documentacao/README.md` is updated, the index shall link `DICIONARIO_DADOS.md` and every living or archived documentation entry without broken links.

## Invariants & Boundaries

- Binding invariants: `INV-2` (compatibilidade MariaDB 10.5).
- Must not change: Nenhuma alteração em `sql/schema.sql`, `sistema/*.php` ou `config_versao.php` (alteração puramente documental).

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E02-REQ-01 | Comparação entre `CREATE TABLE` de `sql/schema.sql` e `DICIONARIO_DADOS.md` | Todas as 21 tabelas e suas FKs/índices documentados | Contagem + conferência direta |
| E02-REQ-02 | Leitura de `README.md`, `DOCUMENTACAO_TECNICA.md` L40 e `ALTERACOES_DE_BANCO.md` | Comandos Docker `php:7.4-cli`, `AD-1` alinhado e conteúdo de `MIGRACAO_BANCO_PRODUCAO.md` consolidado | Inspeção direta |
| E02-REQ-03 | Links relativos em `README.md` e `sistema/documentacao/README.md` | 100% dos caminhos apontam para arquivos existentes | Verificação via script/ls |

Verify: Confirmar que `DICIONARIO_DADOS.md` lista exatamente as 21 tabelas de `sql/schema.sql` e que nenhum link em `README.md` ou `sistema/documentacao/README.md` está quebrado.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-banco-e-documentacao/epic-banco-e-documentacao.md, section Requirements
- schema — sql/schema.sql
