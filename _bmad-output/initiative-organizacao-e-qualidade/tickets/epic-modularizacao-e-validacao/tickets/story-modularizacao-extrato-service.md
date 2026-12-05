---
id: 1
type: story
title: "Modularização de ExtratoService.php com fachada compatível"
parent: "epic-modularizacao-e-validacao"
covers: ["E03-REQ-01", "E03-REQ-02", "E03-REQ-03"]
okrs: ["OKR-3"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - sistema/servicos/ExtratoService.php
  - sistema/bootstrap.php
  - tools/ci/testes_extrato.php
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
after: ["epic-ci-e-seguranca"]
refined: true
hitl: false
risk: medium
---

# Modularização de ExtratoService.php com fachada compatível

## Description

Divide `sistema/servicos/ExtratoService.php` (1.143 linhas, 43 funções) em três módulos coesos abaixo de 500 linhas, mantendo `ExtratoService.php` como fachada `require_once` para preservar compatibilidade total com `bootstrap.php`, telas e testes.

## Requirements

- **E03-REQ-01 — Portão prévio de `ExtratoService`:** WHEN modularization of `ExtratoService.php` begins, the builder shall run `tools/ci/testes_extrato.php` in Docker `php:7.4-cli` and record a green baseline before moving any function.
- **E03-REQ-02 — Divisão modular com fachada compatível:** WHEN `sistema/servicos/ExtratoService.php` is split into `ExtratoLeituraService.php`, `ExtratoConciliacaoService.php`, and `ExtratoService.php`, each file shall remain under 500 lines and `ExtratoService.php` shall `require_once` both submodules preserving 100% of existing function names and signatures.
- **E03-REQ-03 (OKR-3) — Zero regressão na importação de extratos:** IF any caller or `tools/ci/testes_extrato.php` invokes an `extrato_*` function after the split, THEN all assertions and PHP 7.4 syntax checks shall pass without modifying existing callers.

## Invariants & Boundaries

- Binding invariants: `INV-1` (preservação da VM), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (testes verdes antes e depois).
- Must not change: Regras de negócio de pareamento, hash único, importação PDF/OFX/CSV/XLSX ou assinaturas de funções `extrato_*`.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E03-REQ-01 | Execução prévia de `testes_extrato.php` | Baseline 100% verde antes de editar | Docker `php:7.4-cli php tools/ci/testes_extrato.php` |
| E03-REQ-02 | `wc -l sistema/servicos/Extrato*.php` + inspeção de `require_once` | 3 arquivos, cada um `< 500` linhas, fachada carregando submódulos | CLI `wc -l` + leitura de `ExtratoService.php` |
| E03-REQ-03 | `validar_php.sh` + `testes_extrato.php` + `testes_dominio.php` após divisão | Código de saída `0` sem alteração em telas chamadoras | Docker `php:7.4-cli` |

Verify: Rodar `validar_php.sh` e `testes_extrato.php` em Docker `php:7.4-cli` (0 falhas), conferir `< 500` linhas em cada `Extrato*Service.php` e atualizar `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md`.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-modularizacao-e-validacao/epic-modularizacao-e-validacao.md, section Requirements
- standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md, section 1
