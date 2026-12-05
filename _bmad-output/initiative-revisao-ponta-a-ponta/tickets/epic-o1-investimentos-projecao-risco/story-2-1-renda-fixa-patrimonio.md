---
id: "2.1"
epic: "epic-o1-investimentos-projecao-risco"
title: "Consistência contábil de Renda Fixa e Patrimônio (resgate líquido, efetivado=0, lote negativo e IR 15%)"
status: "ready"
severity: "alto"
wave: "Onda 1"
---

# Story 2.1 — Consistência contábil de Renda Fixa e Patrimônio

## Origem
- Onda 0 — Investimentos/Projeção Achado 1 (`alto`), Achado 2 (`alto`), Achado 7 (`médio`), Achado 10 (`baixo`).

## Escopo
1. **Resgate pelo líquido dentro da tolerância mantendo `bruto = líquido + IR + IOF` (Achado 1 — Alto):**
   - Em `RendaFixaService::rf_previa_resgate_liquido()`: quando `rf_bruto_do_liquido()` retorna `null` (resgate total dentro da tolerância de 2%), NÃO sobrescrever `$p['liquido'] = $liq` acima do líquido calculado sem ajustar `bruto`/`ir`/`iof` — tratar como resgate total (`$p['total'] = true`, preservando `$p['liquido'] = round($p['bruto'] - $p['ir'] - $p['iof'], 2)`), ou manter estritamente a identidade contábil `bruto = liquido + ir + iof` em todos os ramos (inclusive no arredondamento de 1 centavo da busca binária).
2. **Aplicações e resgates pendentes (`efetivado = 0`) não duplicam nem somem no patrimônio (Achado 2 — Alto):**
   - Em `RendaFixaService::rf_movs()`: fazer `LEFT JOIN lancamentos l ON l.id = m.lancamento_id` e incluir o filtro `AND (m.lancamento_id IS NULL OR l.efetivado = 1)` quando `$apenasEfetivados = true` (padrão em `investimentos_com_saldo()` / `totais_investidos()` / Dashboard), enquanto a projeção futura continua podendo considerar movimentos futuros/pendentes corretamente sem dupla contagem no presente (`data <= hoje` com `efetivado = 0` não entra como já investido enquanto o dinheiro ainda está na conta corrente!).
3. **Piso `0.0` em lote com rendimento/reajuste negativo maior que o saldo (Achado 7 — Médio):**
   - Em `RendaFixaService::rf_simular()`: limitar `$l['valor'] = max(0.0, $l['valor'] + ...)` ao distribuir rendimento/reajuste negativo proporcionalmente nos lotes, evitando lote com saldo bruto negativo corrompendo saldo e IR futuros.
4. **`rf_posicao_inicial()` atingindo a faixa de IR de 15% (`> 720` dias) (Achado 10 — Baixo):**
   - Expandir o limite `$max` de `720` para `750` (ou `730`) em `rf_posicao_inicial()` para que posições antigas (> 2 anos) possam atingir a alíquota regressiva de 15% (`$dias > 720`).

## Critérios de Aceite
- [ ] Testes em `tools/ci/testes_investimentos.php` que falham antes da correção para os 4 pontos acima.
- [ ] Todas as 15 suítes `tools/ci/testes_*.php` e `validar_php.sh` verdes em PHP 7.4.
- [ ] Revisão independente sem achados críticos/altos.
