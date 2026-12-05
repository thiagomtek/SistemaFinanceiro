---
id: "1.2"
epic: "epic-o1-integridade-faturas-lancamentos"
title: "Parcelamento e recorrência em cartão (virada de mês, periodicidade, cartão/conta inativo e edição de cartão)"
status: "ready"
severity: "alto"
wave: "Onda 1"
---

# Story 1.2 — Parcelamento e recorrência em cartão (virada de mês, periodicidade, cartão/conta inativo e edição de cartão)

## Origem
- Onda 0 — Domínio Financeiro Achado 3 (`alto`), Achado 4 (`alto`), Achado 6 (`alto`), Achado 8 (`médio` - encerrar série fixa ao excluir última ocorrência) e Achado 17 (`baixo` - parcela R\$ 0,00).

## Escopo
1. **Parcelamento e recorrência fixa no cartão sem duplicar ou pular fatura (Achado 3):**
   - Em `LancamentoService::criar_lancamento_ids()`: para cartão com periodicidade mensal (`mes`), calcular a `fatura_mes` da 1ª parcela (via `$faturaManual` ou `fatura_mes_da_compra($cartaoRow, $data)`) e avançar `+$i` meses consecutivos a partir dessa fatura-base (`add_meses($faturaBase . '-01', $i)`), garantindo N faturas consecutivas sem duplicação/pulo em dias 28–31.
   - Para `$faturaManual` com periodicidade diferente de `mes` (`ano`, `semana`, `dia`), avançar a fatura conforme `$periodo` (ex.: `ano` soma `+$i*12` meses; `semana`/`dia` deriva da data da ocorrência a partir do deslocamento da fatura inicial).
   - Aplicar a mesma correção em `recorrencias_gerar()` para séries fixas mensais no cartão.
2. **Bloquear criação de parcelas com valor R\$ 0,00 (Achado 17):**
   - Impedir parcelamento onde `valor / parcelas < 0.01` (ex.: R\$ 0,02 em 3x) com `InvalidArgumentException` clara.
3. **Cartões e contas inativos em recorrências fixas (Achado 4):**
   - `CartaoService::cartao_inativar()`: encerrar séries fixas do cartão (limpando `recorrencia = NULL` / chamando `series_fixas_encerrar_se_cortadas`) dentro de transação.
   - `LancamentoService::recorrencias_gerar()`: ignorar séries cujo cartão esteja inativo (`cartoes.ativo = 0`) ou conta esteja inativa (`contas.ativa = 0`).
   - `LancamentoService::excluir_lancamento()` no escopo `'um'`: encerrar série fixa se a última ocorrência for excluída (e envolver exclusão + encerramento em transação).
4. **Edição de cartão segura em `sistema/cartoes.php` (Achado 6):**
   - Só reclassificar `fatura_mes` das compras em aberto quando `dia_fechamento` ou `dia_vencimento` efetivamente mudarem.
   - Nunca mover uma compra para uma `fatura_mes` já paga (`isset($pagas[$novo])`), e executar em transação.

## Critérios de Aceite
- [ ] Teste que falha antes da correção: compra 3x em `31/01/2026` (fechamento 30, vencimento 10) gera faturas `2026-03`, `2026-04`, `2026-05` (sem duplicar `2026-03` nem pular `2026-04`).
- [ ] Teste: anuidade com fatura manual avança 12 meses por ocorrência.
- [ ] Teste: inativar cartão com série fixa e rodar `recorrencias_estender()` não recria lançamentos futuros.
- [ ] Teste: editar cartão (só nome/limite) não sobrescreve `fatura_mes`; alterar `dia_fechamento` não move compra para fatura paga.
- [ ] Teste: parcelar R\$ 0,02 em 3x é recusado.
- [ ] CI e 15 suítes verdes + revisão independente limpa.
