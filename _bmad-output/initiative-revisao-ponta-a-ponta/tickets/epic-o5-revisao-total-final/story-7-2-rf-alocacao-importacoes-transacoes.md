---
id: "7.2"
epic: "epic-o5-revisao-total-final"
title: "Renda Fixa (resgate bruto, IR/IOF gravados, reajuste negativo, transações), Alocação líquida, Importações/XML/Flash e transações em contas/usuários"
status: "done"
severity: "alto"
wave: "Onda 5"
---

# Story 7.2 — Renda Fixa, Alocação, Importações/Anexos e Transações (Onda 5 Rodada 1)

## Origem
- Onda 5 Rodada 1 — Auditores Cegos 1, 2 e 3.

## Escopo
1. **`RendaFixaService.php`:**
   - `rf_previa_resgate()`: garantir identidade `bruto = liquido + ir + iof` (`liquido = round($bruto - $ir - $iof, 2)` usando os valores já arredondados).
   - `rf_simular()`: ao processar `tipo === 'resgate'`, somar `$e['ir']`/`$e['iof']` efetivamente gravados no movimento quando disponíveis (`$e['ir'] !== null` / `$e['iof'] !== null`), mantendo o fallback calculado quando ausentes.
   - `rf_simular()` (reajuste negativo): quando um lote tem `$l['valor']` zerado por reajuste negativo, ajustar proporcionalmente ou zerar `$l['principal']` junto para não deixar `principal` órfão permanente.
   - `rf_posicao_inicial()` e `rf_excluir_mov()`: envolver em transação reentrante (`$pdo->inTransaction()`).
   - `rf_previa_resgate()`: ao lançar resgate em data retroativa `$d`, validar que o saldo na data final (`$hoje`) após todos os movimentos subsequentes não fique negativo.
2. **`AlocacaoService.php`:**
   - `alocacao_reserva()`: somar `$i['liquido']` (saldo líquido após IR/IOF) em vez de `$i['saldo']` bruto para a cobertura da reserva de emergência.
3. **Importações, XML e Flash (`importar_extrato.php`, `FormatoService.php`, `FaturaImportService.php`, `XlsxReaderService.php`, `AnexoService.php`):**
   - `FormatoService.php` (`flash()`): suportar múltiplas mensagens ou preservar aviso principal sem perda; em `importar_extrato.php`, consolidar as falhas em um único `flash()` resumido para que nenhum motivo de erro se perca.
   - `FaturaImportService.php::fatura_limpar_parcelas_projetadas()` / `fatura_remover_projecoes_obsoletas()`: retornar lista de arquivos de anexos coletados (sem chamar `anexos_remover_arquivos` antes do `commit()`) e apagar em disco apenas após `commit()` em `fatura_importar_itens()`.
   - `XlsxReaderService.php`: envolver `simplexml_load_string()` com `libxml_disable_entity_loader(true)` (restaurando em `finally` para PHP 7.4) e suportar `inlineStr` rich-text (`<is><r><t>...</t></r></is>`).
   - `AnexoService.php::anexo_excluir()`: executar `DELETE FROM anexos` antes de `@unlink()`.
4. **Transações e Rate Limit Atômico (`PermissaoService.php`, `CadastroPublicoService.php`, `contas.php`, `LimiteService.php`):**
   - Envolver `usuario_salvar()`, `cadastro_publico_registrar()` e exclusão em `contas.php` em transação reentrante.
   - `LimiteService::limite_consumir()` e `PermissaoService::login_registrar_falha()`: proteger leitura+gravação em `parametros` com transação/lock ou `UPDATE` atômico (compatível com SQLite e MariaDB 10.5) para eliminar janela TOCTOU em concorrência.
