---
title: 'Integridade contábil em lançamentos, cartões, renda fixa, dashboard e alocação'
type: bugfix
ticket: '2'
created: '2026-12-06'
status: done
baseline_revision: 'fd3fb722eca8c957679ce7651ab06ddff64c67e8'
route: full
route_source: auto
risk: high
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/revisao-bugs-sistema-financeiro.md
  - _bmad-output/initiative-organizacao-e-qualidade/duvidas-revisao-codigo.md
  - sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E05-REQ-03, E05-REQ-04, E05-REQ-05, E05-REQ-06, INV-2, INV-3, OKR-5

**Problem:** Há falhas de integridade contábil e de cálculo nos serviços centrais: `recorrencias_gerar()` duplica ocorrências após 5000 dias sem checar limite nem transação, `atualizar_lancamento()` permite corromper `ajuste = 'saldo'`/`'fatura'`, `cartao_inativar()` apaga dívidas em aberto/`restante`, `RendaFixaService` falha na revalidação de resgate líquido editado, mesma data e IR com saldo insuficiente, `DashboardService` inclui reajustes de saldo e histórico importado, e `AlocacaoService` classifica pós-fixados no vencimento como `'pos'` e divide reserva sempre por 6.

**Approach:** Corrigir os cálculos e guardas diretamente nos 5 serviços (`LancamentoService`, `CartaoService`, `RendaFixaService`, `DashboardService`, `AlocacaoService`), reutilizando os helpers existentes (`sql_sem_restante`, `sql_sem_historico`, `sql_sem_reajuste_saldo`, `mes_valido`, `LANCAMENTOS_MAX_POR_PERFIL`), e cobrir todas as regras novas e decisões aprovadas nas suítes `tools/ci/`.

## Boundaries & Constraints

**Always:** INV-2 (toda consulta e mutação de negócio escopada por `perfil_id()`), INV-3 (compatibilidade estrita com PHP 7.4+ e MariaDB 10.5; regras de domínio centralizadas em `sistema/servicos/*Service.php`), decisões de negócio aprovadas em `duvidas-revisao-codigo.md` (bloquear inativação de cartão com fatura aberta/`restante`, `liquidez === 'vencimento'` em `'prazo'`, divisor real de meses com despesa mínimo 1 na reserva), e `config_versao.php` / `config_novidades.php` / `VALIDACOES_FUNCIONALIDADES.md` atualizados ao concluir.

**Never:** Não alterar arquivos pertencentes às histórias `5.3` (`ExtratoService`, `ImportacaoService`, `PushService`, `RiscoService`, `manifest.php`, `sw.php`) ou `5.4` (telas/JS/achados médios não listados aqui), não usar sintaxe PHP 8+, e não fazer commit/merge na `main`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E05-REQ-03 | `recorrencias_gerar()` > 5000 dias | Série `fixa` `dia` com `ini` há > 5000 dias de `fim` | Avança `$k` além de `fim` sem duplicar passado; inserções em transação | Se ultrapassar `LANCAMENTOS_MAX_POR_PERFIL`, faz rollback e lança `InvalidArgumentException` |
| E05-REQ-03 | `atualizar_lancamento()` em `ajuste` | `ajuste = 'saldo'` mudando `tipo`, ou `ajuste = 'fatura'` | Bloqueia alteração de `tipo` em `'saldo'` e bloqueia edição de `'fatura'` | Lança `InvalidArgumentException` |
| E05-REQ-04 | `cartao_inativar()` com pendência | Cartão com fatura aberta ou `ajuste = 'restante'` pendente; vs. tudo pago | Bloqueia se houver fatura aberta ou `restante` pendente; se tudo pago, encerra `fixa` e marca `ativo = 0` | Lança `InvalidArgumentException` quando há pendência |
| E05-REQ-05 | `rf_previa_resgate_liquido()` com IR/IOF editado | Resgate líquido parcial retroativo com IR/IOF manual elevando `bruto` | Revalida o novo `bruto` contra resgates na mesma data ou posteriores | Lança `InvalidArgumentException` se descobrir resgate posterior |
| E05-REQ-05 | `rf_previa_resgate()` mesma data e `rf_simular()` | Novo resgate na mesma data `$d === $maxDataMov` de outro resgate; resgate com IR gravado e saldo menor que `$v` | Checa `<= $maxDataMov` em `rf_previa_resgate()`; `rf_simular()` escala/zera IR/IOF proporcionalmente ao `$r['bruto']` efetivo | Lança `InvalidArgumentException` se soma na mesma data estourar saldo |
| E05-REQ-06 | `DashboardService` filtros e `$ym` | Lançamentos com `ajuste = 'saldo'` e importação `historico`; `$ym` inválido em `resumo_mes()`/`despesas_por_categoria()` | Exclui `'saldo'` e `historico`; valida `$ym` com `mes_valido()` e checa `is_array($r)` | Retorna zeros/`[]` para `$ym` inválido sem warning |
| E05-REQ-06 | `AlocacaoService` classe e reserva | RF com `liquidez = 'vencimento'` e `indexador = 'cdi'`; usuário com despesas em apenas 2 dos 6 meses | `alocacao_classe()` retorna `'prazo'`; `alocacao_reserva()` divide pelo nº real de meses com despesa (mín. 1) | Sem erro esperado |

</frozen-after-approval>

## Code Map

- `sistema/servicos/LancamentoService.php` -- `recorrencias_gerar()` (L218-288) tem teto `$k < 5000`, sem checagem de `LANCAMENTOS_MAX_POR_PERFIL` (L193) nem transação; `atualizar_lancamento()` (L291-327) permite trocar `tipo` em `ajuste = 'saldo'` (L310) e editar `ajuste = 'fatura'`.
- `sistema/servicos/CartaoService.php` -- `cartao_inativar()` (L371-400) exclui itens via `cartao_itens_a_vencer()` em vez de bloquear quando há fatura aberta ou `ajuste = 'restante'` pendente; `sql_sem_restante()` (L77-81) e `fatura_esta_paga()` (L197-203) como referência.
- `sistema/servicos/RendaFixaService.php` -- `rf_simular()` (L210-218) soma IR/IOF integral mesmo quando `$r['bruto'] < $v`; `rf_previa_resgate()` (L431-452) usa `$d < $maxDataMov`; `rf_previa_resgate_liquido()` (L561-573) não revalida `bruto` recalculado contra resgates posteriores.
- `sistema/servicos/DashboardService.php` -- `resumo_mes()` (L7-20), `despesas_por_categoria()` (L22-34) e `receitas_despesas_meses()` (L36-55) não usam `sql_sem_reajuste_saldo()` nem `sql_sem_historico()`; `resumo_mes()` não valida `$ym` nem checa `q_one()`.
- `sistema/servicos/ProjecaoService.php` -- `sql_sem_historico()` (L10-18) e `sql_sem_reajuste_saldo()` (L20-26) para reutilizar em `DashboardService.php`.
- `sistema/servicos/AlocacaoService.php` -- `alocacao_classe()` (L87-102) ignora `liquidez === 'vencimento'`; `alocacao_reserva()` (L109-127) divide `$total / 6` fixo.
- `tools/ci/testes_revisao.php` (L424-434 testa `cartao_inativar` antigo), `tools/ci/testes_dominio.php`, `tools/ci/testes_p2.php`, `tools/ci/testes_investimentos.php`, `tools/ci/testes_alocacao.php`.
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/servicos/LancamentoService.php` -- Corrigir avanço de `$k` em `recorrencias_gerar()` (sem teto 5000), checar `LANCAMENTOS_MAX_POR_PERFIL` e envolver em transação PDO; bloquear troca de `tipo` em `ajuste = 'saldo'` e edição de `ajuste = 'fatura'` em `atualizar_lancamento()` -- Garante E05-REQ-03.
- [x] `sistema/servicos/CartaoService.php` -- Alterar `cartao_inativar()` para bloquear quando houver qualquer fatura em aberto ou `ajuste = 'restante'` pendente, e apenas encerrar séries `fixa` e marcar `ativo = 0` quando quitado -- Garante E05-REQ-04.
- [x] `sistema/servicos/RendaFixaService.php` -- Revalidar `bruto` editado em `rf_previa_resgate_liquido()` contra resgates posteriores/mesma data, trocar `$d < $maxDataMov` para `$d <= $maxDataMov` em `rf_previa_resgate()`, e ajustar IR/IOF em `rf_simular()` quando `$r['bruto'] < $v` -- Garante E05-REQ-05.
- [x] `sistema/servicos/DashboardService.php` -- Aplicar `sql_sem_reajuste_saldo()` e `sql_sem_historico()` nas 3 funções, validar `$ym` com `mes_valido()` em `resumo_mes()` e `despesas_por_categoria()`, e checar `is_array($r)` em `resumo_mes()` -- Garante E05-REQ-06 (Dashboard).
- [x] `sistema/servicos/AlocacaoService.php` -- Classificar `liquidez === 'vencimento'` como `'prazo'` em `alocacao_classe()` e dividir despesa pelo nº real de meses com gasto (mín. 1) em `alocacao_reserva()` -- Garante E05-REQ-06 (Alocação).
- [x] `tools/ci/testes_dominio.php`, `tools/ci/testes_p2.php`, `tools/ci/testes_revisao.php`, `tools/ci/testes_investimentos.php`, `tools/ci/testes_alocacao.php` -- Atualizar teste de `cartao_inativar()` e adicionar asserções para todos os cenários da matriz -- Garante cobertura e regressão zero.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão, registrar novidade (horário de Brasília) e validação com evidência -- Cumpre política do `AGENTS.md`.

**Acceptance Criteria:**
- E05-REQ-03: WHEN `recorrencias_gerar()` processar série diária > 5000 dias ou `atualizar_lancamento()` receber `ajuste = 'saldo'` (trocando `tipo`) ou `'fatura'`, the system shall avançar `$k` sem duplicar, respeitar `LANCAMENTOS_MAX_POR_PERFIL` em transação e rejeitar mutações inválidas.
- E05-REQ-04: WHEN `cartao_inativar()` for chamado para cartão com fatura aberta ou `ajuste = 'restante'` pendente, the system shall lançar `InvalidArgumentException` e preservar os dados sem inativar.
- E05-REQ-05: WHEN `rf_previa_resgate_liquido()` receber IR/IOF manuais, `rf_previa_resgate()` rodar na mesma data de outro resgate, ou `rf_simular()` encontrar resgate maior que o saldo, the system shall revalidar saldo posterior, checar `<= $maxDataMov` e não somar IR/IOF integral sobre saldo insuficiente.
- E05-REQ-06: WHEN `DashboardService` ou `AlocacaoService` forem consultados, the system shall excluir `ajuste = 'saldo'` e histórico importado, validar `$ym`, classificar `liquidez = 'vencimento'` em `'prazo'` e calcular `alocacao_reserva()` pelos meses reais com despesa (mín. 1).

## Implementation Notes

## Plan Change Log

## Review Triage Log

- Pass 1 (`quick`): 0 achados (`high: 0, medium: 0, low: 0, false: 0, maybe-false: 0`). Nenhum desvio ou defeito encontrado no diff (`/tmp/diff_story_5_2.patch`).

## Design Notes

- **`recorrencias_gerar()` avanço de `$k`:** Para `$periodo === 'dia'`, calcular `$k = max(0, (int) (new DateTime($g['ini']))->diff(new DateTime($g['fim']))->days + 1)` em O(1) (ou avançar sem teto artificial para `semana`/`mes`/`ano`), evitando loop de milhares de iterações.
- **`DashboardService.php` dependências:** Garantir que `sql_sem_historico()` e `sql_sem_reajuste_saldo()` estejam disponíveis (via `require_once __DIR__ . '/ProjecaoService.php'` se `!function_exists('sql_sem_historico')`) caso `DashboardService` seja carregado isoladamente.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0 erros de sintaxe PHP.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: 100% dos testes passando.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_p2.php` -- expected: 100% dos testes passando.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_revisao.php` -- expected: 100% dos testes passando.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_investimentos.php` -- expected: 100% dos testes passando.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_alocacao.php` -- expected: 100% dos testes passando.
