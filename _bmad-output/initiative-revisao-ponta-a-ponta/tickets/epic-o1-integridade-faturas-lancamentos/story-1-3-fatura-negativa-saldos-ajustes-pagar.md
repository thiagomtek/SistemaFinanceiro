---
id: "1.3"
epic: "epic-o1-integridade-faturas-lancamentos"
title: "Fatura negativa, consistência de saldo previsto, arredondamento, Ajustes atômicos e pagar_fatura robusto"
status: "ready"
severity: "alto"
wave: "Onda 1"
---

# Story 1.3 — Fatura negativa, consistência de saldo previsto, arredondamento, Ajustes atômicos e `pagar_fatura` robusto

## Origem
- Onda 0 — Domínio Financeiro Achado 5 (`alto`), Achado 7 (`alto`), Achado 9 (`médio`), Achado 10 (`médio`) e Achado 14 (`médio`).

## Escopo
1. **Fatura com total negativo (`total <= 0`) (Achado 5):**
   - `CadastroService::saldos_previstos_por_conta()` e `LoteService::saldo_previsto_por_dia()`: descontar fatura aberta apenas quando `$f['total'] > 0` (nunca somar crédito de cartão como dinheiro disponível em conta corrente).
   - `CartaoService::fatura_corrente()`: não marcar fatura com `total <= 0` como vencida/pendente de pagamento.
   - `sistema/cartoes.php`: só exibir botão "Pagar" quando `$fat['total'] > 0.004` (alinhado a `fatura.php:88`).
2. **Consistência entre `saldos_previstos_por_conta()` e `saldo_previsto_por_dia()` com efetivados futuros (Achado 7):**
   - Alinhar `saldos_previstos_por_conta($ate)` para calcular sobre lançamentos efetivados até `$ate` (ou manter exatamente a mesma fórmula de `saldo_previsto_por_dia`), eliminando a divergência entre `contas.php` e `lancamentos.php` quando existe lançamento efetivado com data futura (`data > $ate`).
3. **Arredondamento de saldos em `CadastroService.php` (Achado 10):**
   - Aplicar `round(..., 2)` (e normalizar `-0.0` para `0.0`) no retorno de `saldos_por_conta()`, `saldo_total_contas()`, `saldos_previstos_por_conta()` e `saldo_total_previsto()`, eliminando `-R$ 0,00` em vermelho.
4. **Atomicidade em `AjusteService.php` (Achado 9):**
   - Envolver `reajustar_saldo()` e `ajustar_fatura()` em `beginTransaction()`/`commit()`/`rollBack()`.
   - Em `ajustar_fatura()`, remover eventuais registros excedentes de `ajuste = 'fatura'` na mesma fatura para garantir que o total final feche exatamente no valor informado.
5. **Robustez em `CartaoService::pagar_fatura()` (Achado 14):**
   - Validar `$data` via `parse_data()` e exigir conta ativa (`ativa = 1`).
   - Capturar violação de `UNIQUE KEY uq_fatura` (`SQLSTATE 23000`) e converter em `InvalidArgumentException('Esta fatura já foi paga.')`, evitando HTTP 500 em duplo clique concorrente.

## Critérios de Aceite
- [ ] Teste que falha antes da correção para cada um dos 5 pontos acima.
- [ ] CI e 15 suítes verdes + revisão independente limpa.
