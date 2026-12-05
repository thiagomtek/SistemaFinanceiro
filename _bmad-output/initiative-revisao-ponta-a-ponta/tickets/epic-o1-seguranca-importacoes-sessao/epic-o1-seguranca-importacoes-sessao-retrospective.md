# Retrospectiva BMAD — Epic 3 (`epic-o1-seguranca-importacoes-sessao`)

**Data:** 2026-12-05  
**Iniciativa:** `initiative-revisao-ponta-a-ponta`  
**Decisão de aceitação:** **ACEITO** (2/2 histórias concluídas, revisadas independentemente sob `E_ALL` e integradas em `feat/revisao-ponta-a-ponta` com 15/15 suítes verdes).

## Entregas Verificadas
- **Story 3.1 (`v1.18.11`, alto):** Anti-DoS na cota global de IA (`ia_cota_consumir()`), invalidação estrita de sessões via `senha_sig` ao trocar/redefinir senha, política forte unificada (`cadastro_senha_valida()`, DEC-005), `sessao_configurar(false)` restaurando `session_save_path`, `requisicao_https()` normalizado, rate limit anti-enumeração em `perfil_salvar_dados()`, `JSON_HEX_TAG` em `flash()`, `aprovacao='aprovado'` em `auth_check`/`PushService` e `session.use_only_cookies = 1`.
- **Story 3.2 (`v1.18.12`, alto):** `extrato_executar()` atômico com `hash_unico` na transação e cálculo prévio fora da transação para não segurar lock durante HTTP ao BCB, correção do IDOR em `extrato_candidatos()` + validação de `dest[]`, valor real do extrato em `pagar_fatura()`, proteção anti-Zip Bomb em `XlsxReaderService`, remoção imediata do arquivo de senha em `FaturaPdfService`, RN-29 (`categorias.tipo`) + `fatura_esta_paga()` + `ajustar_fatura` na transação em `FaturaImportService`/`ImportacaoService`, `chmod 0600` em `uploads/tmp`, validação MIME via `finfo` em `AnexoService` e headers seguros (`Cache-Control: no-store`, CSP adequada por MIME, RFC 6266) em `anexo.php`.

## Lições Aprendidas
1. **Nunca abrir transação de banco antes de chamadas HTTP externas** (como `indices_garantir()` → BCB). O revisor pegou isso na Story 3.2 e mover `extrato_bruto_do_liquido()` para antes do `beginTransaction()` eliminou lock desnecessário e aninhamento.
2. **CSP `sandbox` em PDF `inline` quebra visualizadores nativos Chromium:** usar CSP restritiva sem `sandbox` para PDF inline (`default-src 'none'; object-src 'self'; frame-ancestors 'self'`) e `sandbox` para os demais tipos.
