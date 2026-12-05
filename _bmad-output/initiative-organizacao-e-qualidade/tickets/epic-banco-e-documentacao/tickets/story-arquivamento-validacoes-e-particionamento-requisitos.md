---
id: 2
type: story
title: "Arquivamento de validações e particionamento de requisitos"
parent: "epic-banco-e-documentacao"
covers: ["E02-REQ-04", "E02-REQ-05", "E02-REQ-06"]
okrs: ["OKR-2"]
invariants: ["INV-2"]
context:
  - sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md
  - sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md
  - sistema/documentacao/README.md
after: [1]
refined: true
hitl: false
risk: low
---

# Arquivamento de validações e particionamento de requisitos

## Description

Reduz o peso dos dois maiores documentos do repositório arquivando o histórico antigo de `VALIDACOES_FUNCIONALIDADES.md` e particionando `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` por domínio com índice completo.

## Requirements

- **E02-REQ-04 — Arquivamento sem perda de `VALIDACOES_FUNCIONALIDADES.md`:** WHEN older validation entries are archived to `sistema/documentacao/validacoes_historico/`, the active `VALIDACOES_FUNCIONALIDADES.md` shall remain under 50 KB while preserving 100% of historical records intact in the archive.
- **E02-REQ-05 — Particionamento de `REQUISITOS_E_REGRAS_DE_NEGOCIO.md`:** WHEN `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` is split by domain area, each shard shall stay under 50 KB and a root index shall preserve all `RN-*` rule identifiers without altering any business rule text.
- **E02-REQ-06 (OKR-2) — Integridade de links e tamanho:** IF any living markdown file under `sistema/documentacao/` exceeds 50 KB or contains a broken relative link after reorganization, THEN verification shall flag and resolve it before closing the epic.

## Invariants & Boundaries

- Binding invariants: `INV-2` (compatibilidade e preservação documental).
- Must not change: Texto normativo das regras `RN-*` (apenas reorganização sem perda; usar `bmad-shard-pro` se útil) e nenhum código de runtime em `sistema/`.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E02-REQ-04 | `wc -c sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` + contagem de entradas antes/depois | Arquivo ativo `< 50 KB`; soma das entradas (ativo + arquivo histórico) igual ao original | CLI `wc -c` + diff de contagem |
| E02-REQ-05 | Lista de `RN-*` antes e depois do particionamento | 100% dos identificadores `RN-*` preservados; cada shard `< 50 KB` | CLI `grep -o 'RN-[0-9a-z]*'` |
| E02-REQ-06 | Todos os links relativos em `sistema/documentacao/` | Zero links quebrados e nenhum arquivo vivo `> 50 KB` | Script de checagem de links e tamanho |

Verify: Executar checagem de tamanho (`< 50 KB` em todos os arquivos vivos de `sistema/documentacao/`) e conferência de 100% dos identificadores `RN-*` preservados.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-banco-e-documentacao/epic-banco-e-documentacao.md, section Requirements
- index — sistema/documentacao/README.md
