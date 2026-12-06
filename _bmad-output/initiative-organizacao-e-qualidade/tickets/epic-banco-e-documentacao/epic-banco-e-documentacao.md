---
tracker_id: ""
type: epic
title: "Dicionário de Dados e Higiene da Documentação"
parent: "initiative-organizacao-e-qualidade"
covers: ["CAP-2"]
okrs: ["OKR-2"]
invariants: ["INV-2"]
sources:
  - _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md
  - _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md
  - sql/schema.sql
companions: []
after: []
refined: true
status: done
risk: low
---

# Dicionário de Dados e Higiene da Documentação

## Description

Documenta o modelo de dados em `DICIONARIO_DADOS.md` e reorganiza os documentos pesados ou divergentes (`README.md`, `DOCUMENTACAO_TECNICA.md`, `MIGRACAO_BANCO_PRODUCAO.md`, `VALIDACOES_FUNCIONALIDADES.md` e `REQUISITOS_E_REGRAS_DE_NEGOCIO.md`).

## Outcome

Agentes e desenvolvedores consultam o modelo de dados e as regras de negócio em documentos enxutos, indexados e sem perda de histórico.

## OKRs

- Contribui para **OKR-2** (definido em `initiative-organizacao-e-qualidade.md`): dicionário de dados completo (21 tabelas) e documentação viva abaixo de 50 KB sem perda de histórico.

## Invariants

Aplica **INV-2** definido na iniciativa.

## Requirements

- **E02-REQ-01 — Dicionário de dados completo:** WHEN `sistema/documentacao/DICIONARIO_DADOS.md` is authored from `sql/schema.sql`, the document shall list all 21 tables with their columns, types, nullability, defaults, keys, and `perfil_id` scoping role.
- **E02-REQ-02 — Consolidação e alinhamento de docs:** WHEN documentation alignment finishes, `README.md` shall point to `sistema/documentacao/README.md` and Docker `php:7.4-cli` commands, `DOCUMENTACAO_TECNICA.md` L40 shall align to `AD-1`, and `MIGRACAO_BANCO_PRODUCAO.md` content shall be consolidated into `ALTERACOES_DE_BANCO.md`.
- **E02-REQ-03 (OKR-2) — Índice completo de documentação:** WHEN `sistema/documentacao/README.md` is updated, the index shall link `DICIONARIO_DADOS.md` and every living or archived documentation entry without broken links.
- **E02-REQ-04 — Arquivamento sem perda de `VALIDACOES_FUNCIONALIDADES.md`:** WHEN older validation entries are archived to `sistema/documentacao/validacoes_historico/`, the active `VALIDACOES_FUNCIONALIDADES.md` shall remain under 50 KB while preserving 100% of historical records intact in the archive.
- **E02-REQ-05 — Particionamento de `REQUISITOS_E_REGRAS_DE_NEGOCIO.md`:** WHEN `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` is split by domain area, each shard shall stay under 50 KB and a root index shall preserve all `RN-*` rule identifiers without altering any business rule text.
- **E02-REQ-06 (OKR-2) — Integridade de links e tamanho:** IF any living markdown file under `sistema/documentacao/` exceeds 50 KB or contains a broken relative link after reorganization, THEN verification shall flag and resolve it before closing the epic.

## Story Coverage Matrix

| Story | Chunky Vertical Slice | Requirements Covered | Binding Invariants | OKRs Moved |
| --- | --- | --- | --- | --- |
| **1** | Dicionário de dados das 21 tabelas + alinhamento de `README.md`, `DOCUMENTACAO_TECNICA.md` e `MIGRACAO_BANCO_PRODUCAO.md` | E02-REQ-01, E02-REQ-02, E02-REQ-03 | INV-2 | OKR-2 |
| **2** | Arquivamento histórico de `VALIDACOES_FUNCIONALIDADES.md` e particionamento indexado de `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` | E02-REQ-04, E02-REQ-05, E02-REQ-06 | INV-2 | OKR-2 |

## Done when

- `sistema/documentacao/DICIONARIO_DADOS.md` cobre 100% das 21 tabelas de `sql/schema.sql` e está indexado em `sistema/documentacao/README.md` (`E02-REQ-01`, `E02-REQ-03`).
- `README.md` raiz, `DOCUMENTACAO_TECNICA.md` L40 e `MIGRACAO_BANCO_PRODUCAO.md` alinhados/consolidados (`E02-REQ-02`).
- Histórico antigo de `VALIDACOES_FUNCIONALIDADES.md` arquivado e `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` particionado sem perda de `RN-*`, com todos os documentos vivos abaixo de 50 KB e zero links quebrados (`E02-REQ-04`..`E02-REQ-06`).

## Boundaries

- Non-goal: Alterar estrutura de tabelas em produção nesta etapa (apenas documentar e organizar).

## References

- [parent — _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md, section Capabilities]
- [companion — _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md, section Attention and doc hygiene]
