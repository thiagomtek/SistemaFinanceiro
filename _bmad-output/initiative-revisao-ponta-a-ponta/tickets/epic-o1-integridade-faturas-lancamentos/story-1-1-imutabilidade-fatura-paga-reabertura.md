---
id: "1.1"
epic: "epic-o1-integridade-faturas-lancamentos"
title: "Imutabilidade de fatura já paga, preservação de sinal em créditos negativos e reabertura atômica"
status: "ready"
severity: "crítico"
wave: "Onda 1"
---

# Story 1.1 — Imutabilidade de fatura já paga, preservação de sinal em créditos negativos e reabertura atômica

## Origem
- Onda 0 — Domínio Financeiro Achado 1 (`crítico`), Achado 2 (`alto`), Achado 8 (`médio` - exclusão de parcela em fatura paga), DEC-001 e DEC-002 (bug secundário de `abs()`).

## Escopo
1. **Imutabilidade de fatura já paga:**
   - Criar helper em `CartaoService.php` (ex.: `fatura_esta_paga(int $cartaoId, string $ym): bool`) escopado por `perfil_id()`.
   - `LancamentoService::criar_lancamento_ids()`: bloquear criação de item (ou parcela) cuja `(cartao_id, fatura_mes)` esteja paga em `faturas`.
   - `LancamentoService::atualizar_lancamento()`: bloquear edição quando a fatura de origem **ou** a fatura de destino estiver paga.
   - `LancamentoService::excluir_lancamento()`: bloquear exclusão (escopos `um`, `futuras`, `todas`) se qualquer lançamento alvo pertencer a uma fatura paga (em `futuras`/`todas`, não apagar itens de faturas já pagas; se o item alvo estiver em fatura paga, lançar `InvalidArgumentException`).
   - `LoteService::lote_aplicar()`: bloquear exclusão/edição em lote de itens pertencentes a fatura paga.
   - `sistema/fatura.php`: não exibir ação de edição/exclusão direta de itens quando `$fatura['paga']` estiver verdadeira (ou orientar reabrir antes).
2. **Preservação de sinal em créditos/estornos negativos de cartão (DEC-002):**
   - Em `LancamentoService::atualizar_lancamento()`, quando o registro existente no banco é despesa de cartão com `valor < 0` (crédito/estorno importado ou reajuste negativo), preservar o sinal negativo se o usuário não alterar explicitamente, evitando que `validar_lancamento()` (`abs()`) inverta um crédito em cobrança.
3. **Reabertura atômica e segura (`CartaoService::reabrir_fatura()`):**
   - Envolver os `DELETE`s de `reabrir_fatura()` em `beginTransaction()` / `commit()` / `rollBack()`.
   - Antes de apagar o item `restante:<ym>` na fatura seguinte, verificar se a fatura seguinte já está paga; se estiver paga, bloquear com mensagem clara (`'A fatura seguinte que recebeu o saldo restante já está paga. Reabra-a primeiro.'`).

## Critérios de Aceite
- [ ] Teste que falha antes da correção cobrindo: criar/editar/excluir (individual e lote) item em fatura paga retorna erro e mantém `fatura_total()` intacto.
- [ ] Teste cobrindo edição de crédito/estorno negativo de cartão preservando sinal negativo.
- [ ] Teste cobrindo `reabrir_fatura()` bloqueando quando a fatura seguinte com `restante:<ym>` já está paga, e mantendo atomicidade em transação.
- [ ] Todas as 15 suítes `tools/ci/testes_*.php`, `validar_php.sh` e `validar_js_embutido.sh` passam 100%.
- [ ] Revisão independente (`bmad-code-review`) sem achados críticos/altos.
