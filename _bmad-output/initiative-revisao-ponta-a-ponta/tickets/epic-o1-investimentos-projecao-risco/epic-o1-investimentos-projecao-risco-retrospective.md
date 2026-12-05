# Retrospectiva BMAD — Epic 2 (`epic-o1-investimentos-projecao-risco`)

**Data:** 2026-12-05  
**Iniciativa:** `initiative-revisao-ponta-a-ponta`  
**Decisão de aceitação:** **ACEITO** (2/2 histórias concluídas, revisadas independentemente sob `E_ALL` e integradas em `feat/revisao-ponta-a-ponta` com 15/15 suítes verdes).

## Entregas Verificadas
- **Story 2.1 (`v1.18.9`, alto):** Identidade exata `bruto = líquido + IR + IOF` no resgate líquido (inclusive na tolerância de 2%), exclusão de movimentos pendentes (`efetivado = 0`, `data <= hoje`) do saldo realizado mantendo consistência com projeções futuras, piso `0.0` em lote negativo e `rf_posicao_inicial()` alcançando 15% (`> 720` dias).
- **Story 2.2 (`v1.18.10`, alto):** Risco de liquidez usando apenas investimentos de liquidez diária (`$i['liquido']`), carteira 100% isenta sem IR 17,5% fictício, `alocacao_reserva()` sem transbordo em dias 29–31, trava de reserva no teto da faixa, proteção `VARCHAR(255)` em `alocacao_perfil_salvar()`, cesta de inflação com subcategorias (`pai_id`)/efetivados e recorrentes incluindo cartão (`DEC-007`).
- **Regra de negócio preservada (`DEC-008`):** `aporte_mensal` na projeção foi confirmado como comportamento intencional pelo teste pré-existente em `tools/ci/testes_projecao.php` e preservado intacto.

## Lições Aprendidas
1. **Rodar testes com `-d error_reporting=E_ALL`** revelou imediatamente `Notice: Undefined index: saldo_liquido` em `RiscoService.php` durante a revisão independente. Adotar `E_ALL` nos testes das próximas histórias!
2. **Testar sempre o caminho positivo E o negativo** de cada regra corrigida (ex.: nível 5 sem liquidez diária AND nível 3 com liquidez diária).
