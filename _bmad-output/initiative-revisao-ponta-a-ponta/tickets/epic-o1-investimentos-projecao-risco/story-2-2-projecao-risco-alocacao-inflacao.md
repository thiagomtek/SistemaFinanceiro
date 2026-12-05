---
id: "2.2"
epic: "epic-o1-investimentos-projecao-risco"
title: "Projeção (aporte mensal), Risco (liquidez diária e carteira isenta), Alocação (reserva 6 meses, trava e VARCHAR 255) e Inflação pessoal"
status: "ready"
severity: "alto"
wave: "Onda 1"
---

# Story 2.2 — Projeção, Risco, Alocação e Inflação pessoal

## Origem
- Onda 0 — Investimentos/Projeção Achados 3 (`alto`), 4 (`alto`), 5 (`alto`), 6 (`médio`), 8 (`médio`), 9 (`médio`), 11/DEC-007 (`bug confirmado`), 12 (`baixo`).

## Escopo
1. **`ProjecaoService::projetar()` — `aporte_mensal` respeitando saldo positivo (Achado 5 — Alto):**
   - Limitar `$aporteExtra` ao saldo positivo disponível após `$aporteAuto` (`min($aporte_mensal, max(0.0, $fim - $aporteAuto))`), evitando conta negativa artificial e patrimônio fictício (RN-P2).
2. **`RiscoService::risco_consolidar()` — Liquidez diária real e alíquota de IR em carteira isenta (Achados 4 e 9):**
   - Na dimensão `liquidez`, verificar cobertura de saldo negativo usando apenas o total líquido dos investimentos de **liquidez diária** (renda fixa `liquidez = 'diaria'`), e não todos os investimentos com liquidez no vencimento (RN-47).
   - Na dimensão `inflacao`, quando `$rend <= 1`, calcular a alíquota fallback ponderada apenas pela parcela tributável (`tributacao = 'ir_regressivo'`), resultando em `0.0` para carteiras 100% isentas (LCI/LCA/Poupança).
3. **`AlocacaoService.php` — Reserva 6 meses sem transbordo, trava no teto e `VARCHAR(255)` (Achados 3, 6 e 12):**
   - `alocacao_reserva()`: substituir `date('Y-m-01', strtotime($hoje . ' -6 month'))` por `add_meses(substr($hoje, 0, 7) . '-01', -6)` (evitando somar apenas 5 meses nos dias 29–31, RN-49b).
   - `alocacao_sinal()`: alinhar a condição da trava de reserva (`$pct <= $faixa[1] + 0.05` em vez de `$pct < $faixa[1]`), impedindo sugerir "aumentar" exatamente no teto da faixa com reserva baixa.
   - `alocacao_perfil_salvar()`: arredondar limites das faixas (`round(..., 1)`) antes de `json_encode()`, garantindo que o JSON nunca exceda `parametros.valor VARCHAR(255)` em MariaDB 10.5.
4. **`InflacaoService.php` — Cesta com subcategorias/`sql_sem_restante`/efetivados e recorrentes incluindo cartão (Achados 8 e 11/DEC-007):**
   - `inflacao_pessoal_cesta()`: adicionar `LEFT JOIN categorias p ON p.id = c.pai_id` usando `COALESCE(p.nome, c.nome)`, adicionar `sql_sem_restante('l')` e `(l.efetivado = 1 OR l.cartao_id IS NOT NULL)`.
   - `inflacao_pessoal_recorrentes()`: trocar `AND cartao_id IS NULL` por `AND fatura_id IS NULL` (DEC-007 / RN-46b), e usar `add_meses(substr($hoje, 0, 7) . '-01', -24)` em vez de `strtotime('-24 month')`.

## Critérios de Aceite
- [ ] Testes que falham antes da correção nas suítes `testes_projecao.php`, `testes_risco.php`, `testes_alocacao.php` e `testes_cenario.php`.
- [ ] 15/15 suítes PHP 7.4 e `validar_php.sh` verdes.
- [ ] Revisão independente sem achados críticos/altos.
