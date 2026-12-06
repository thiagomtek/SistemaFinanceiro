---
title: 'Auditoria e reforço de validação nas suítes de módulos'
type: chore
ticket: '2'
created: '2026-12-06'
status: built
baseline_revision: '2b68f563d264843aaff610ffb81d0fa005d9da5c'
route: full
route_source: auto
risk: low
review: quick
review_source: pinned
lenses_ran:
  - quick
review_loop_iteration: 0
context:
  - .github/workflows/ci.yml
  - sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E03-REQ-04, E03-REQ-05, E03-REQ-06, INV-1, INV-2, INV-3, INV-4, OKR-3

**Problem:** As suítes `tools/ci/testes_*.php` passaram na linha de base, mas a auditoria nos 6 serviços de maior rotatividade (`InvestimentoService`, `ProjecaoService`, `CenarioService`, `RiscoService`, `InflacaoService`, `AlocacaoService`) revelou lacunas em caminhos de erro, limites de entrada e isolamento entre perfis (`perfil_id()`).

**Approach:** Cobrir as lacunas identificadas com testes determinísticos em SQLite em memória (sem rede externa) nas suítes `tools/ci/testes_*.php` correspondentes, reexecutar todas as suítes e `validar_php.sh` em Docker `php:7.4-cli` e registrar as evidências em `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Boundaries & Constraints

**Always:**
- `INV-1`: Preservar integralmente a arquitetura e serviços da VM de produção.
- `INV-2`: Manter compatibilidade estrita com PHP 7.4+ (sem recursos exclusivos do PHP 8) e MariaDB 10.5.
- `INV-3`: Validar isolamento por `perfil_id()` nas funções de domínio escopadas por perfil.
- `INV-4`: Manter testes 100% determinísticos em SQLite em memória, sem chamadas de rede externa (usar mocks `FIN_HTTP_MOCK`, `FIN_BCB_MOCK`, `FIN_IA_MOCK`).

**Never:**
- Alterar regras de negócio existentes em `sistema/servicos/` (se um novo teste revelar bug de regra de negócio, parar e perguntar ao usuário conforme `AGENTS.md`).
- Alterar arquivos não relacionados em `_bmad-output/` que estão pendentes no working tree.
- Usar funções ou sintaxe exclusivas do PHP 8+ nos arquivos de teste.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E03-REQ-04 | Bateria completa de suítes em `php:7.4-cli` | Todas as 16 suítes `tools/ci/testes_*.php` (incluindo as 14 originais do CI) | Todas saem com código `0` sem caminho crítico pulado | Falha bloqueia conclusão |
| E03-REQ-05 | Validação de entradas inválidas e limites | `investimento_salvar()`, `projetar()`, `alocacao_perfil_salvar()`, `juro_real(10, -100)` | Exceção/erro esperado ou fallback seguro sem divisão por zero | `InvalidArgumentException` / `RuntimeException` |
| E03-REQ-05 | Carteira/perfil vazio e payloads nulos/malformados | `cenario_dia()`, `cenario_gerar_dia()` sem manchetes, `risco_consolidar()`, `alocacao_sugestoes()`, `inflacao_pessoal_recorrentes()` `< 6` meses | Retornos `null`/vazios ou `RuntimeException` determinísticos | Tratamento explícito sem warnings PHP |
| INV-3 | Isolamento entre dois `perfil_id()` | Dados inseridos no perfil A consultados no perfil B (`investimento_painel`, `investimentos_rendimento_periodos`, `risco_consolidar`, `risco_historico`, `inflacao_pessoal_*`, `alocacao_reserva`, `alocacao_sugestoes`) | Perfil B não enxerga saldos, séries, riscos ou despesas do perfil A | Zero vazamento entre perfis |
| E03-REQ-06 | Registro de evidência | Execução final verde de `validar_php.sh` e todas as suítes | Entrada datada com status `validada` e comandos em `VALIDACOES_FUNCIONALIDADES.md` | Inspeção direta |

</frozen-after-approval>

## Code Map

- `tools/ci/testes_investimentos.php` -- Cobre `InvestimentoService` (e `RendaFixaService`). Adicionar casos de borda em `investimento_salvar()`, `investimentos_com_saldo($ate)` com `$ate`/USD, `inv_tipo_legado()`, `inv_rotulo_indexador()` e isolamento `perfil_id()` em `investimento_painel()` e `investimentos_rendimento_periodos()`.
- `tools/ci/testes_projecao.php` -- Cobre `ProjecaoService`. Adicionar testes de limites de `projetar()` (`meses`, `aporte_mensal`, `pct_aporte`, `cdi_proj`), `sentido_invest = 'resgate'`, perfil vazio e isolamento `perfil_id()` em `serie`/`media_*`.
- `tools/ci/testes_cenario.php` -- Cobre `CenarioService` e `InflacaoService` usando `tools/ci/mocks_cenario.php`. Adicionar casos para `risco_nivel_rotulo()`, `cenario_indicadores_dia()`, `cenario_dia()` vazio, `cenario_gerar_dia()` com 0 manchetes, XML malformado, `temas` vazio, `cenario_gerar_mensal()` `> 12` dias/`sem_ia`, `juro_real(10, -100)`, `dolar_variacao()`, `ipca_esperado_12m()` nulo, `inflacao_percebida()`, `inflacao_pessoal_recorrentes()` `< 6` meses, `inflacao_pessoal_cesta()` sem despesas e isolamento `perfil_id()` em `inflacao_pessoal_*`.
- `tools/ci/testes_risco.php` -- Cobre `RiscoService`. Adicionar casos de carteira vazia (`totInv == 0`), `risco_selic_resumo()`, `risco_sugestoes_resumo()` fallback, `risco_cenarios_selic()` com `cdi <= 4.0`, `risco_exposicao()` `poupanca`/instituição vazia, `risco_dolarizacao()` com indicadores nulos e isolamento `perfil_id()` em `risco_consolidar()`, `risco_historico()` e `risco_cenarios_selic()`.
- `tools/ci/testes_alocacao.php` -- Cobre `AlocacaoService` e `InflacaoService`. Adicionar casos para `alocacao_perfil_salvar()` (`reservaMeses > 36`, `$faixas` malformado, `min < 0`), `alocacao_imovel_minimo()` sem CDI, `alocacao_sugestoes()` com carteira vazia / `cenario_dia() === null` e isolamento `perfil_id()` em `alocacao_reserva()` e `alocacao_sugestoes()`.
- `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Registrar nova entrada no topo com evidências objetivas da bateria completa em `php:7.4-cli`.

## Tasks & Acceptance

**Execution:**
- [x] `tools/ci/testes_investimentos.php` -- Adicionar testes de falhas/bordas e isolamento `perfil_id()` para `InvestimentoService` -- Cobrir lacunas da auditoria (`E03-REQ-05`, `INV-3`, `INV-4`).
- [x] `tools/ci/testes_projecao.php` -- Adicionar testes de limites, `resgate`, perfil vazio e isolamento `perfil_id()` para `ProjecaoService` -- Cobrir lacunas da auditoria (`E03-REQ-05`, `INV-3`, `INV-4`).
- [x] `tools/ci/testes_cenario.php` -- Adicionar testes de falhas, mocks malformados, bordas e isolamento `perfil_id()` para `CenarioService` e `InflacaoService` -- Cobrir lacunas da auditoria (`E03-REQ-05`, `INV-3`, `INV-4`).
- [x] `tools/ci/testes_risco.php` -- Adicionar testes de carteira vazia, fallbacks, clamp CDI e isolamento `perfil_id()` para `RiscoService` -- Cobrir lacunas da auditoria (`E03-REQ-05`, `INV-3`, `INV-4`).
- [x] `tools/ci/testes_alocacao.php` -- Adicionar testes de validação de faixas/limites, carteira vazia e isolamento `perfil_id()` para `AlocacaoService` -- Cobrir lacunas da auditoria (`E03-REQ-05`, `INV-3`, `INV-4`).
- [x] `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Registrar no topo a validação da História 3.2 com comandos, escopo e status `validada` -- Cumprir registro obrigatório de evidência (`E03-REQ-06`).

**Acceptance Criteria:**
- E03-REQ-04: WHEN todas as suítes `tools/ci/testes_*.php` e `tools/ci/validar_php.sh` executarem em Docker `php:7.4-cli`, todas deverão sair com código `0`.
- E03-REQ-05: WHEN os novos casos nas 5 suítes executarem em Docker `php:7.4-cli`, todos deverão passar de forma determinística sem chamadas de rede externa.
- E03-REQ-06: WHEN todas as suítes passarem após as adições, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` deverá conter o registro `validada` com data e evidências reais da execução.

## Implementation Notes

## Plan Change Log

## Review Triage Log

- Pass 1 (`quick`): 1 achado (`high`: 0, `medium`: 0, `low`: 1, `false`: 0, `maybe-false`: 0).
  - `low` (`patch`) — `tools/ci/testes_risco.php` (L280-283): `risco_sugestoes_resumo()` foi testada apenas no caminho normal sem exercitar o `catch (Throwable $t) { return []; }` em `RiscoService.php` (L372-383). Correção trivial: testar `risco_sugestoes_resumo()` com sessão limpa (`$_SESSION = []` restaurada em seguida) para disparar `RuntimeException` em `perfil_id()` e validar retorno `[]`.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: código de saída `0`
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash -c 'for f in tools/ci/testes_*.php; do echo "=== $f ==="; php "$f" || exit 1; done'` -- expected: todas as suítes `testes_*.php` passam com código `0`

**Manual checks (if no CLI):**
- Inspecionar o topo de `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` confirmando data, arquivos alterados, escopo e status `validada`.
