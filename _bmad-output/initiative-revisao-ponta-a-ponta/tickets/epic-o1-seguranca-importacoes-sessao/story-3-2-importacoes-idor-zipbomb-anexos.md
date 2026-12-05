---
id: "3.2"
epic: "epic-o1-seguranca-importacoes-sessao"
title: "Importações atômicas/sem IDOR, proteção Zip Bomb em XLSX, limpeza imediata de senha PDF e validação MIME/CSP em anexos"
status: "ready"
severity: "alto"
wave: "Onda 1"
---

# Story 3.2 — Importações, IDOR, Zip Bomb, Senha de PDF e Anexos

## Origem
- Onda 0 — Importações/Anexos Achados 1 (`alto`), 2 (`alto`), 3 (`alto`), 4 (`alto`), 5 (`médio`), 7 (`médio`), 8 (`médio`), 9 (`médio`), 10 (`baixo`), 11 (`baixo`) + Segurança Achado 15 (`anexo.php` `Cache-Control: no-store`) + Retro Epic 1 (`ImportacaoService` checar `fatura_esta_paga()`).

## Escopo
1. **`ExtratoService.php` + `importar_extrato.php` (Achados 1, 2 e 7):**
   - **Atomicidade de `hash_unico`:** envolver cada item em `extrato_executar()` numa transação reentrante (`beginTransaction`/`commit`/`rollBack`), de modo que se `extrato_marcar_hash()` falhar por `UNIQUE KEY uq_lanc_hash`, o `INSERT` anterior seja desfeito (`rollBack()`), nunca deixando lançamento duplicado com `hash_unico = NULL`. Garantir que `criar_lancamento_ids()`, `rf_aplicar()` e `rf_gravar_resgate()` usem transação reentrante (`$iniciou = !$pdo->inTransaction()`).
   - **Correção de IDOR em `extrato_candidatos()`:** na query de `investimento_movs`, fazer `JOIN investimentos inv ON inv.id = m.investimento_id WHERE m.investimento_id = ? AND inv.perfil_id = ?`. Em `importar_extrato.php`, validar que `dest[]` pertence ao perfil atual.
   - **Pagamento de fatura via extrato:** passar `(float) $op['valor']` como 5º argumento de `pagar_fatura(...)` (quando `> 0`) para debitar o valor real do extrato.
2. **`XlsxReaderService.php` (Achado 3 — Zip Bomb):**
   - Chamar `self::conferirTamanho()` também para `xl/workbook.xml` e `xl/_rels/workbook.xml.rels`.
   - Impor orçamento global de descompressão (`MAX_BYTES_TOTAL = 50 MB`) e limite máximo de abas (`MAX_ABAS = 30`).
3. **`FaturaPdfService.php` (Achado 4 — Senha de PDF em `/tmp`):**
   - Em `fatura_pdf_desproteger()`: apagar `$arqSenha` imediatamente após a execução de `qpdf` (em `finally` local da função), nunca deixando a senha em texto claro em `/tmp` durante a chamada longa ao Gemini. Registrar `register_shutdown_function` de limpeza para temporários caso ocorra timeout.
4. **`ImportacaoService.php`, `FaturaImportService.php` e `importar_fatura.php` (Achados 8, 9 e Retro Epic 1):**
   - Validar `categorias.tipo` correspondente ao tipo do lançamento (RN-29) em `ImportacaoService` e `FaturaImportService`.
   - Em `ImportacaoService::importar_aplicar()`, pular/bloquear compras de cartão em fatura já paga (`fatura_esta_paga()`).
   - Em `FaturaImportService::fatura_importar_itens()`, chamar `ajustar_fatura()` **dentro** da transação (pois `ajustar_fatura()` já é reentrante desde a Story 1.3!).
   - Em `importar_fatura.php`, capturar `PDOException` (`23000`) com mensagem amigável e gravar arquivos de `uploads/tmp` com `chmod 0600`.
5. **`AnexoService.php` e `anexo.php` (Achados 5, 11 e Segurança #15):**
   - Validar MIME real via `finfo` (quando disponível) em `anexar_arquivo()` contra whitelist correspondente à extensão; remover arquivo em disco se o `INSERT` falhar.
   - Em `anexo.php`, enviar `Cache-Control: no-store`, aplicar `Content-Security-Policy: default-src 'none'; sandbox` também para PDF (ou servir com `Content-Disposition: attachment` / CSP restritiva) e usar `filename*=UTF-8''` RFC 6266.

## Critérios de Aceite
- [ ] Testes que falham antes da correção em `testes_extrato.php`, `testes_fatura_import.php`, `testes_p2.php` e `testes_revisao.php`.
- [ ] 15/15 suítes PHP 7.4 sob `E_ALL` + `validar_php.sh` + `validar_js_embutido.sh` verdes.
- [ ] Revisão independente sem achados críticos/altos.
