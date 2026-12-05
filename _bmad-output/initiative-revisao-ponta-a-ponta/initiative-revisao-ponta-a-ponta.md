---
tracker_id: ""
type: initiative
title: "Revisão Ponta a Ponta e Endurecimento do Sistema Financeiro"
okrs: [OKR-R1, OKR-R2, OKR-R3, OKR-R4]
sources:
  - PLANO-EXECUCAO-AUTONOMA.md
  - COBERTURA.md
  - DECISOES-AGENTES.md
risk: high
---

# Revisão Ponta a Ponta e Endurecimento do Sistema Financeiro

## Description

Revisão sistemática de ponta a ponta do `sistemaFinanceiro` (cálculos financeiros, investimentos/projeção/risco/inflação, importações/anexos, segurança/sessão/isolamento e UX desktop/mobile), executada exclusivamente pelo fluxo BMAD em ondas (`Onda 0` a `Onda 5`), em ambiente dev isolado populado com cópia somente leitura de produção.

## Outcome

Todos os bugs confirmados (críticos, altos, médios e baixos) corrigidos com teste de regressão que falhava antes da correção, revisão independente em toda história, validação módulo a módulo no ambiente dev isolado e rodada final independente limpa (zero crítico, alto ou médio confirmado).

## OKRs

| ID | Measure | Baseline | Passable | Good | Excellent | How Measured | Owning Children |
|---|---|---|---|---|---|---|---|
| OKR-R1 | Bugs críticos e altos financeiros/segurança corrigidos | 2 críticos + 17 altos confirmados na Onda 0 | 100% críticos corrigidos | 100% críticos + altos corrigidos com testes | + revisão independente e 0 regressão em CI | `tools/ci/testes_*.php` + `COBERTURA.md` | `epic-o1-integridade-faturas-lancamentos`, `epic-o1-investimentos-projecao-risco`, `epic-o1-seguranca-importacoes-sessao`, `epic-o1-frontend-duplo-clique-ux` |
| OKR-R2 | Achados médios/baixos, desempenho e docs | ~25 médios/baixos mapeados na Onda 0 | Médios financeiros/segurança fechados | Todos médios/baixos confirmados fechados | + docs alinhados (`DICIONARIO_DADOS.md`, `VALIDACOES`) | `tools/ci/` + revisão | `epic-o3-demais-achados-endurecimento` |
| OKR-R3 | Cobertura prática módulo a módulo no dev | Testes unitários SQLite | Todos módulos críticos exercitados no `fin_app_dev` | 100% telas/APIs/crons validados no dev MariaDB | + `COBERTURA.md` 100% `testado` | `COBERTURA.md` + logs QA | `epic-o4-validacao-modulo-a-modulo` |
| OKR-R4 | Revisão total final independente | Nenhuma rodada final | 1ª rodada independente executada | Achados da rodada corrigidos | Rodada completa limpa (0 crítico/alto/médio) | Relatório final + CI | `epic-o5-revisao-total-final` |

## Invariants

- **INV-1 — Produção somente leitura:** Nunca escrever, alterar schema ou reiniciar `fin_app`, `fin_db` ou Caddy.
- **INV-2 — Fluxo BMAD rigoroso:** Nenhuma edição de código fora de história; toda história tem plano, teste que falha antes da correção e revisão independente.
- **INV-3 — Compatibilidade:** PHP 7.4+ e MariaDB 10.5 estritos.
- **INV-4 — Isolamento:** Toda query de negócio escopada por `perfil_id()`.
- **INV-5 — Sem push/merge não autorizado:** Todo trabalho integrado em `feat/revisao-ponta-a-ponta`.
