---
id: "5.1"
epic: "epic-o3-demais-achados-endurecimento"
title: "Lote atômico/travas, agrupamento cartão, consistência inativos, escopo perfil_id, FormatoService e documentação DEC-002"
status: "ready"
severity: "médio"
wave: "Onda 3"
---

# Story 5.1 — Lote atômico/travas, agrupamento cartão, consistência inativos, `perfil_id`, `FormatoService` e documentação

## Origem
- Onda 0 — Domínio Financeiro Achados 11 (`médio`), 12 (`médio`), 13 (`médio`), 15 (`médio`), 17 (`baixo`) e DEC-002 (documentação).

## Escopo
1. **`LoteService::lote_aplicar()` (Achado 12):**
   - Caso `'conta'`: adicionar `AND investimento_id IS NULL` (alinhado à trava de edição individual em `LancamentoService`).
   - Caso `'categoria'`: adicionar `AND ajuste IS NULL` (proteger categorias de sistema de reajuste).
   - Caso `'excluir'`: envolver em transação reentrante (`$iniciou = !$pdo->inTransaction()`).
2. **`sistema/lancamentos.php` (Achados 11 e 15):**
   - Na query de agrupamento de cartão, aplicar `sql_sem_restante('l')` para bater com o KPI "Despesas no filtro".
   - Na subquery de subcategorias (`pai_id = ?`), adicionar `AND perfil_id = ?`.
3. **Consistência de contas e cartões inativos + `perfil_id` em queries auxiliares (Achados 13 e 15):**
   - `sistema/contas.php`: usar apenas contas ativas (`contas_do_perfil(true)`) nos `<select>` do modal "Transferência entre contas"; adicionar `AND perfil_id = ?` nas queries auxiliares de verificação/limpeza ao excluir conta.
   - `sistema/cartoes.php`: adicionar `AND perfil_id = ?` em `SELECT ativo FROM cartoes WHERE id = ? AND perfil_id = ?`.
   - `sistema/servicos/CartaoService.php`: em `cartao_tem_historico()`, usar `JOIN cartoes c ON c.id = f.cartao_id WHERE f.cartao_id = ? AND c.perfil_id = ?`.
   - `sistema/index.php`: alinhar `$faturasAbertas` com `cartoes.php` (ou incluir apenas `cartoes_do_perfil(true)` / somar todas com consistência) e filtrar contas ativas em "Próximos vencimentos".
4. **`FormatoService.php` (Achado 17):**
   - `add_dias()` e `add_periodo()` (`dia`/`semana`): usar `DateTimeImmutable` em vez de `strtotime()` (imune a DST).
   - `mes_label()`: validar formato `YYYY-MM` retornando o próprio texto em fallback seguro sem Warning em PHP 7.4.
5. **Documentação (DEC-002):**
   - Atualizar `sistema/documentacao/DICIONARIO_DADOS.md` e `sistema/documentacao/DOCUMENTACAO_TECNICA.md` esclarecendo que `lancamentos.valor` é positivo em geral, exceto créditos/estornos de fatura e reajuste negativo de fatura (`RN-12`, `D-05`).

## Critérios de Aceite
- [ ] Testes em `tools/ci/testes_p2.php` e `tools/ci/testes_revisao.php` que falham antes da correção.
- [ ] 15/15 suítes PHP 7.4 sob `E_ALL` + `validar_php.sh` + `validar_repositorio.sh` verdes.
- [ ] Revisão independente sem achados críticos/altos.
