---
id: "7.1"
epic: "epic-o5-revisao-total-final"
title: "Proteção de fatura seguinte em pagamento parcial, ajustes de sistema, Projeção contas ativas/fatura negativa e anexos pós-commit"
status: "done"
severity: "alto"
wave: "Onda 5"
---

# Story 7.1 — Domínio Financeiro, Cartões, Ajustes de Sistema e Projeção (Onda 5 Rodada 1)

## Origem
- Onda 5 Rodada 1 — Auditor Cego 2 (Domínio Financeiro) e Auditor Cego 1 (Segurança/Arquitetura).

## Escopo
1. **`CartaoService.php`:**
   - `pagar_fatura()`: ler `fatura_esta_paga()` e `fatura_total()` dentro da transação; em pagamento parcial (`$restante > 0.004`), bloquear se a fatura seguinte (`$prox`) já estiver paga (`fatura_esta_paga($cartao_id, $prox)`).
   - `cartao_atualizar()`: ao reclassificar compras abertas após mudança de ciclo, preservar o espaçamento mensal consecutivo para séries/parcelas (`grupo_id IS NOT NULL`) ancoradas na 1ª ocorrência em aberto.
   - `reabrir_fatura()` e `cartao_inativar()` + `sistema/cartoes.php` (exclusão de cartão): envolver em transação e remover arquivos físicos de anexos apenas após `commit()` (`anexos_arquivos_de_lancamentos` + `anexos_apagar_arquivos_lista`).
2. **`LancamentoService.php` e `LoteService.php`:**
   - Proteger lançamentos de sistema `ajuste = 'restante'` contra edição, exclusão individual/em lote e troca de efetivação (só podem ser removidos via `reabrir_fatura()`).
   - Proteger lançamentos de sistema `ajuste = 'saldo'` contra desefetivação (`alternar_efetivado` / lote `pendente`) e troca de conta em lote (`conta`).
   - Em `excluir_lancamento()`, remover arquivos físicos de anexos somente após `commit()`.
3. **`ProjecaoService.php` e `LoteService.php`:**
   - `ProjecaoService::projetar()`: filtrar `conta_id` por contas ativas (`ativa = 1`) nas consultas de pendentes, transferências de investimento e realizado do mês; aplicar `$f['total'] > 0.004` nas faturas abertas (fatura negativa não gera entrada fictícia de caixa).
   - `ProjecaoService.php:196` e `LoteService.php:164` (`saldo_investimentos_por_dia`): excluir movimentos de investimento `efetivado = 0` com `data <= hoje` da posição atual, mantendo consistência com `totais_investidos()`.
