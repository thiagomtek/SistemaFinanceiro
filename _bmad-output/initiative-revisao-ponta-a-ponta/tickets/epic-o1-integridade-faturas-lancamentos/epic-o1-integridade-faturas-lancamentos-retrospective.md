# Retrospectiva BMAD — Epic 1 (`epic-o1-integridade-faturas-lancamentos`)

**Data:** 2026-12-05  
**Iniciativa:** `initiative-revisao-ponta-a-ponta`  
**Decisão de aceitação:** **ACEITO** (3/3 histórias concluídas, revisadas independentemente e integradas em `feat/revisao-ponta-a-ponta` com 15/15 suítes verdes).

## Entregas Verificadas
- **Story 1.1 (`v1.18.5`, crítico):** Imutabilidade de fatura já paga (CRUD, lote e `recorrencias_gerar()`), preservação de sinal negativo em créditos/estornos (DEC-002), `reabrir_fatura()` atômico com bloqueio se fatura seguinte com saldo restante estiver paga.
- **Story 1.2 (`v1.18.7`, alto):** Parcelamento e séries fixas em cartão em faturas consecutivas (virada de mês 28–31), respeito à periodicidade em fatura manual, bloqueio de parcela R\$ 0,00, encerramento de séries fixas ao inativar cartão e ao excluir última ocorrência/série, filtro de conta/cartão ativo em `recorrencias_gerar()` e `cartao_atualizar()` seguro.
- **Story 1.3 (`v1.18.8`, alto):** Fatura negativa sem creditar saldo fictício nem travar vencida, alinhamento de `saldos_previstos_por_conta()` com `saldo_previsto_por_dia()` em efetivados futuros, `arredondar_moeda()`, `AjusteService` em transação reentrante e `pagar_fatura()` validando data, conta ativa e colisão concorrente (`SQLSTATE 23000`).

## Lições Aprendidas e Ações para os Próximos Épicos
1. **Revisões independentes encontraram brechas reais antes do merge em 100% das histórias** (ex.: `recorrencias_gerar()` em fatura paga na 1.1; `excluir_lancamento(..., 'todas')` ressuscitando fixa com fatura paga e `conta_destino_id` inativa na 1.2; `anexos_remover_arquivos()` antes de `DELETE` por causa de `ON DELETE CASCADE`; `$fid === null` no catch `23000` na 1.3). Manter o mesmo rigor nas Stories 2.x, 3.x e 4.2.
2. **Transações reentrantes (`$iniciou = !$pdo->inTransaction()`):** padronizar em todo serviço que abre transação para evitar falhas quando funções de serviço compõem entre si.
3. **Pendência roteada da revisão 1.1:** checar `fatura_esta_paga()` em `ImportacaoService::importar_aplicar()` — incluída no escopo da **Story 3.2**.
