---
tracker_id: ""
type: epic
title: "Modularização de Serviços e Validação dos Módulos"
parent: "initiative-organizacao-e-qualidade"
covers: ["CAP-3"]
okrs: ["OKR-3"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
sources:
  - _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md
  - _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
companions: []
after: ["epic-ci-e-seguranca"]
refined: true
status: done
risk: medium
---

# Modularização de Serviços e Validação dos Módulos

## Description

Divide o monólito `sistema/servicos/ExtratoService.php` (1.143 linhas) em módulos coesos, mantendo a compatibilidade das chamadas, e revisa e fortalece as suítes `tools/ci/testes_*.php` e validações funcionais dos módulos ativos.

## Outcome

Os módulos de negócio no escopo possuem serviços coesos (<500 linhas nos arquivos mais alterados) e cobertura de testes automatizados garantindo ausência de regressões.

## OKRs

- Contribui para **OKR-3** (definido em `initiative-organizacao-e-qualidade.md`): modularização de `ExtratoService.php` com fachada compatível e revisão/validação das 14 suítes de testes.

## Invariants

Aplica **INV-1**, **INV-2**, **INV-3** e **INV-4** definidos na iniciativa.

## Requirements

- **E03-REQ-01 — Portão prévio de `ExtratoService`:** WHEN modularization of `ExtratoService.php` begins, the builder shall run `tools/ci/testes_extrato.php` in Docker `php:7.4-cli` and record a green baseline before moving any function.
- **E03-REQ-02 — Divisão modular com fachada compatível:** WHEN `sistema/servicos/ExtratoService.php` is split into `ExtratoLeituraService.php`, `ExtratoConciliacaoService.php`, and `ExtratoService.php`, each file shall remain under 500 lines and `ExtratoService.php` shall `require_once` both submodules preserving 100% of existing function names and signatures.
- **E03-REQ-03 (OKR-3) — Zero regressão na importação de extratos:** IF any caller or `tools/ci/testes_extrato.php` invokes an `extrato_*` function after the split, THEN all assertions and PHP 7.4 syntax checks shall pass without modifying existing callers.
- **E03-REQ-04 — Auditoria das 14 suítes de teste:** WHEN the validation pass runs across all 14 `tools/ci/testes_*.php` suites in Docker `php:7.4-cli`, every suite shall exit zero with no skipped critical path.
- **E03-REQ-05 — Cobertura de lacunas nos módulos mais alterados:** WHEN the audit identifies untested failure or scoping paths in high-churn services (`InvestimentoService`, `ProjecaoService`, `CenarioService`, `RiscoService`, `InflacaoService`, `AlocacaoService`), the builder shall add deterministic SQLite tests in the matching `tools/ci/testes_*.php` suite.
- **E03-REQ-06 (OKR-3) — Registro de evidência de validação:** WHEN all 14 test suites pass after remediation, the builder shall record command outputs and validation status in `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Story Coverage Matrix

| Story | Chunky Vertical Slice | Requirements Covered | Binding Invariants | OKRs Moved |
| --- | --- | --- | --- | --- |
| **1** | Modularização de `ExtratoService.php` em 3 arquivos com fachada compatível e portão `testes_extrato.php` | E03-REQ-01, E03-REQ-02, E03-REQ-03 | INV-1, INV-2, INV-3, INV-4 | OKR-3 |
| **2** | Auditoria, reforço de cobertura nas 14 suítes `testes_*.php` e registro de validação dos módulos | E03-REQ-04, E03-REQ-05, E03-REQ-06 | INV-1, INV-2, INV-3, INV-4 | OKR-3 |

## Done when

- `ExtratoService.php` dividido em `ExtratoLeituraService.php`, `ExtratoConciliacaoService.php` e `ExtratoService.php` (<500 linhas cada, fachada `require_once`), com `tools/ci/testes_extrato.php` passando antes e depois (`E03-REQ-01`..`E03-REQ-03`).
- Todas as 14 suítes `tools/ci/testes_*.php` auditadas, lacunas críticas cobertas e evidências registradas em `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` (`E03-REQ-04`..`E03-REQ-06`).

## Boundaries

- Non-goal: Reescrever serviços de funções procedurais para classes estáticas (`AD-1`).

## References

- [parent — _bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md, section Capabilities]
- [companion — _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md, section Modularity and context fit]
