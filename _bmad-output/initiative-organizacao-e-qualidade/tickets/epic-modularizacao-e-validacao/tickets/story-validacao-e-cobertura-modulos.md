---
id: 2
type: story
title: "Auditoria e reforço de validação nas 14 suítes de módulos"
parent: "epic-modularizacao-e-validacao"
covers: ["E03-REQ-04", "E03-REQ-05", "E03-REQ-06"]
okrs: ["OKR-3"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - .github/workflows/ci.yml
  - sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
after: [1]
refined: true
hitl: false
risk: low
---

# Auditoria e reforço de validação nas 14 suítes de módulos

## Description

Executa todas as 14 suítes `tools/ci/testes_*.php`, identifica e cobre lacunas críticas de testes nos módulos mais alterados (investimentos, projeção, cenário, risco, inflação, alocação) e registra as evidências em `VALIDACOES_FUNCIONALIDADES.md`.

## Requirements

- **E03-REQ-04 — Auditoria das 14 suítes de teste:** WHEN the validation pass runs across all 14 `tools/ci/testes_*.php` suites in Docker `php:7.4-cli`, every suite shall exit zero with no skipped critical path.
- **E03-REQ-05 — Cobertura de lacunas nos módulos mais alterados:** WHEN the audit identifies untested failure or scoping paths in high-churn services (`InvestimentoService`, `ProjecaoService`, `CenarioService`, `RiscoService`, `InflacaoService`, `AlocacaoService`), the builder shall add deterministic SQLite tests in the matching `tools/ci/testes_*.php` suite.
- **E03-REQ-06 (OKR-3) — Registro de evidência de validação:** WHEN all 14 test suites pass after remediation, the builder shall record command outputs and validation status in `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1` (preservação da VM), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (testes determinísticos sem rede externa).
- Must not change: Regras de negócio existentes (se encontrar bug de regra de negócio, parar e perguntar ao usuário conforme `AGENTS.md`).

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E03-REQ-04 | Loop executando todas as 14 suítes de `.github/workflows/ci.yml` em Docker `php:7.4-cli` | 14/14 suítes saem com código `0` | Docker `php:7.4-cli` |
| E03-REQ-05 | Novos casos de borda/isolamento `perfil_id()` adicionados às suítes afetadas | Todos os novos casos passam sem depender de internet | Docker `php:7.4-cli` |
| E03-REQ-06 | Entrada registrada em `VALIDACOES_FUNCIONALIDADES.md` | Evidência objetiva com data, arquivos e status `validada` | Inspeção direta |

Verify: Rodar todas as 14 suítes `tools/ci/testes_*.php` + `validar_php.sh` em Docker `php:7.4-cli` com 100% de aprovação e conferir o registro em `VALIDACOES_FUNCIONALIDADES.md`.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-modularizacao-e-validacao/epic-modularizacao-e-validacao.md, section Requirements
- ci — .github/workflows/ci.yml
