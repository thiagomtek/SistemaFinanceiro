---
title: 'Modularização de ExtratoService.php com fachada compatível'
type: refactor
ticket: '1'
created: '2026-12-06'
status: built
baseline_revision: 'bce4f2c0a143313370bba7cb0cbeaa6f44acf4f1'
route: full
route_source: auto
risk: medium
review: quick
review_source: pinned
lenses_ran:
  - quick
review_loop_iteration: 0
context:
  - sistema/servicos/ExtratoService.php
  - sistema/bootstrap.php
  - tools/ci/testes_extrato.php
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E03-REQ-01, E03-REQ-02, E03-REQ-03, INV-1, INV-2, INV-3, INV-4, OKR-3

**Problem:** `sistema/servicos/ExtratoService.php` acumula 1.235 linhas e 44 funções `extrato_*` em um único arquivo, dificultando manutenção e contexto de leitura.

**Approach:** Executar o portão prévio de `testes_extrato.php` em Docker `php:7.4-cli` e dividir `ExtratoService.php` em três arquivos coesos abaixo de 500 linhas (`ExtratoLeituraService.php`, `ExtratoConciliacaoService.php` e a fachada `ExtratoService.php` com `require_once`), preservando 100% dos nomes e assinaturas das funções e sem alterar chamadores.

## Boundaries & Constraints

**Always:**
- `INV-1`: Preservar integralmente a arquitetura e serviços da VM de produção.
- `INV-2`: Manter compatibilidade estrita com PHP 7.4+ (`declare(strict_types=1);`, sem recursos do PHP 8) e MariaDB 10.5.
- `INV-3`: Preservar todo escopo de consultas por `perfil_id()` exatamente como está.
- `INV-4`: Garantir `tools/ci/testes_extrato.php` verde antes e depois da divisão, além de `validar_php.sh` e `testes_dominio.php`.
- Preservar 100% dos nomes de constantes (`EXTRATO_NATUREZAS`, `EXTRATO_MAX_ITENS`, `EXTRATO_ACOES`) e das 44 funções `extrato_*` com suas assinaturas idênticas.

**Never:**
- Alterar regras de negócio de pareamento, hash único, importação PDF/OFX/CSV/XLSX ou assinaturas de funções `extrato_*`.
- Converter funções procedurais em classes estáticas (`AD-1`).
- Modificar `sistema/bootstrap.php`, telas chamadoras (`sistema/importar_extrato.php`, `sistema/servicos/FaturaImportService.php`) ou arquivos de `_bmad-output/` fora deste plano.
- Executar auditoria/reforço das 14 suítes de testes (escopo da Story `3.2`).

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E03-REQ-01 | Portão prévio antes de mover funções | `ExtratoService.php` intacto em `bce4f2c0a143313370bba7cb0cbeaa6f44acf4f1` | `tools/ci/testes_extrato.php` passa 100% em `php:7.4-cli` | Bloqueia edição se falhar |
| E03-REQ-02 | Limite de linhas e fachada | `ExtratoLeituraService.php`, `ExtratoConciliacaoService.php`, `ExtratoService.php` | Cada arquivo `< 500` linhas; `ExtratoService.php` carrega os 2 submódulos via `require_once __DIR__` | Falha de sintaxe ou limite `>= 500` exige ajuste |
| E03-REQ-03 | Compatibilidade de chamadores | `bootstrap.php` carrega apenas `ExtratoService.php`; chamadas `extrato_*` e `testes_extrato.php` | Todas as 44 funções e constantes acessíveis sem editar chamadores | Erro fatal/undefined function bloqueia conclusão |
| INV-2 | Compatibilidade PHP 7.4 | `validar_php.sh` nos 3 arquivos e suíte completa | Zero erros de sintaxe em `php:7.4-cli` | Corrige antes de concluir |

</frozen-after-approval>

## Code Map

- `sistema/servicos/ExtratoService.php` -- Arquivo original (1.235 linhas, 44 funções) dividido em 5 blocos naturais: leitura (L25-379, 13 funções), destinos (L380-556, 12 funções), montagem/conciliação (L557-1010, 12 funções), aplicação (L1011-1165, 5 funções) e posições (L1166-1235, 2 funções). Passará a ser a fachada (`require_once`) mantendo constantes, destinos, aplicação e posições (~430 linhas).
- `sistema/servicos/ExtratoLeituraService.php` -- Novo submódulo com as 13 funções de leitura/IA/OFX/normalização (`extrato_esquema` até `extrato_ler_arquivo`, ~360 linhas).
- `sistema/servicos/ExtratoConciliacaoService.php` -- Novo submódulo com as 12 funções de montagem, pareamento, candidatos, sugestão/resolução e dúvidas (`extrato_hash` até `extrato_resolver_duvidas`, ~460 linhas).
- `sistema/bootstrap.php` -- L140 faz `require_once __DIR__ . '/servicos/ExtratoService.php'`; não deve ser alterado.
- `tools/ci/testes_extrato.php` -- Suíte de regressão de extratos; baseline já executado com sucesso antes da edição.
- `tools/ci/testes_http.php` -- L96-102 testa `extrato_parse_ofx()`.
- `tools/ci/testes_revisao.php` -- L233-241 testa `extrato_parear()`.
- `sistema/config_versao.php` -- Versão atual `1.18.23` (`20261206.4`); incrementar após alteração em `sistema/`.
- `sistema/config_novidades.php` -- Adicionar entrada no topo com hora de Brasília.
- `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Registrar evidência da validação.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/servicos/ExtratoLeituraService.php` -- Criar submódulo com `declare(strict_types=1);` e as 13 funções de leitura/parsing/normalização (`extrato_esquema`..`extrato_ler_arquivo`) -- Isolar leitura e integração IA/OFX abaixo de 500 linhas (`E03-REQ-02`).
- [x] `sistema/servicos/ExtratoConciliacaoService.php` -- Criar submódulo com `declare(strict_types=1);` e as 12 funções de montagem/conciliação (`extrato_hash`..`extrato_resolver_duvidas`) -- Isolar pareamento e conciliação abaixo de 500 linhas (`E03-REQ-02`).
- [x] `sistema/servicos/ExtratoService.php` -- Converter em fachada mantendo constantes (`EXTRATO_NATUREZAS`, `EXTRATO_MAX_ITENS`, `EXTRATO_ACOES`), `require_once` para `ExtratoLeituraService.php` e `ExtratoConciliacaoService.php`, e as funções de destinos, aplicação e posições -- Preservar 100% da API pública abaixo de 500 linhas (`E03-REQ-02`, `E03-REQ-03`).
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão/build, registrar novidade no topo (hora de Brasília) e documentar validação -- Cumprir política obrigatória do repositório (`AGENTS.md`).

**Acceptance Criteria:**
- E03-REQ-01: WHEN a modularização iniciar, `tools/ci/testes_extrato.php` em Docker `php:7.4-cli` deverá ter baseline 100% verde registrado antes de qualquer edição.
- E03-REQ-02: WHEN `ExtratoService.php` for dividido em `ExtratoLeituraService.php`, `ExtratoConciliacaoService.php` e `ExtratoService.php`, `wc -l` deverá retornar `< 500` linhas para cada um dos 3 arquivos e `ExtratoService.php` deverá carregar ambos via `require_once`.
- E03-REQ-03: WHEN `validar_php.sh`, `testes_extrato.php`, `testes_dominio.php`, `testes_http.php` e `testes_revisao.php` rodarem após a divisão, todos deverão sair com código `0` sem modificar chamadores existentes.

## Implementation Notes

## Plan Change Log

## Review Triage Log

- Pass 1 (`quick`): 0 achados (`high`: 0, `medium`: 0, `low`: 0, `false`: 0, `maybe-false`: 0). Divisão, limites de linhas (`362`, `461`, `429`), fachada `require_once`, assinaturas das 44 funções `extrato_*`, compatibilidade PHP 7.4+ e fechamento (`config_versao.php`, `config_novidades.php`, `VALIDACOES_FUNCIONALIDADES.md`) validados sem desvios.

## Design Notes

- Distribuição escolhida para manter todos os 3 arquivos confortavelmente abaixo de 500 linhas sem quebrar funções existentes:
  - `ExtratoLeituraService.php`: seção `leitura` (13 funções, ~360 linhas).
  - `ExtratoConciliacaoService.php`: seção `montagem` (12 funções, ~460 linhas).
  - `ExtratoService.php`: constantes + `require_once` dos dois submódulos + seções `destinos`, `aplicacao` e `posicoes` (19 funções, ~430 linhas).
- As constantes `EXTRATO_NATUREZAS`, `EXTRATO_MAX_ITENS` e `EXTRATO_ACOES` permanecem definidas em `ExtratoService.php` antes dos `require_once` para ficarem disponíveis a todos os submódulos.

## Verification

**Commands:**
- `wc -l sistema/servicos/Extrato*.php` -- expected: 3 arquivos, cada um com `< 500` linhas
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: código de saída `0`
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_extrato.php` -- expected: `TODOS OS TESTES PASSARAM` (código `0`)
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: código de saída `0`
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_http.php` -- expected: código de saída `0`
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_revisao.php` -- expected: código de saída `0`
