---
title: 'Correções médias/baixas em serviços, telas/JS e cobertura de testes'
type: bugfix
ticket: '4'
created: '2026-12-06'
status: done
baseline_revision: '3314309612ac407263e2c15fabc8afe834167574'
route: full
route_source: auto
risk: medium
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/revisao-bugs-sistema-financeiro.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E05-REQ-09, E05-REQ-10, INV-2, INV-3, OKR-5

**Problem:** Restam achados médios e baixos de robustez, validação e consistência nos serviços de domínio, telas PHP, JS compartilhado, `sql/schema.sql` e `docker/apache-financeiro.conf`, além de lacunas de testes HTTP/runtime em `tools/ci/`.

**Approach:** Corrigir os achados remanescentes verificados na `HEAD` (`33143096`) por camadas (serviços financeiros/importação, serviços avançados/crons/PWA, telas/JS e SQL/Apache), evitando itens já corrigidos nas histórias `5.1`–`5.3`, e adicionar testes HTTP/comportamentais/JS em `tools/ci/`.

## Boundaries & Constraints

**Always:** INV-2 (toda consulta e mutação de negócio escopada por `perfil_id()`), INV-3 (compatibilidade estrita com PHP 7.4+ e MariaDB 10.5; regras centralizadas em `sistema/servicos/*Service.php`), migração SQL idempotente em `sql/alteracoes/20261206_02_indices_lancamentos_relacoes.sql` espelhada em `sql/schema.sql` e registrada em `sistema/documentacao/ALTERACOES_DE_BANCO.md`, e atualização de `sistema/config_versao.php`, `sistema/config_novidades.php` e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

**Never:** Não alterar regras de negócio aprovadas sem autorização; não reabrir itens já corrigidos em `5.1`–`5.3` (`auth_check.php`, `bootstrap.php`, `api_cenario_atualizar.php`, `api_cenario_perfil.php`, `api_resgate_previa.php`, `PerfilService.php`, `FormatoService.php`, `categorias.php` linha 60); não usar recursos exclusivos de PHP 8+; não fazer merge/push direto na `main`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E05-REQ-09 | `AjusteService` e `CadastroService` | `reajustar_saldo`/`ajustar_fatura` com valor `""` ou `"abc"`; `saldos_por_conta()` com fatura de cartão; `limite_entidade_exigir()` | `saldos_por_conta()` filtra `cartao_id IS NULL`; `limite_entidade_exigir()` valida tabela em whitelist; `remover_reajustes_futuros_fatura()` usa transação | Lança `InvalidArgumentException` para valor vazio/não numérico ou `$ym` inválido |
| E05-REQ-09 | `LancamentoService` e `LoteService` | `descricao`/`tags` > limite, `fatura_mes` inválido, `$rep` desconhecido, `'0'` em `observacao`/`tags`; `lote_aplicar('categoria', 'abc')`, > 400 IDs | `'0'` preservado; `descricao` respeita 160 chars; `IN` em chunks de 400; `anexos_*` com `function_exists()` | Lança `InvalidArgumentException` para `$rep`, `fatura_mes` ou categoria inválida |
| E05-REQ-09 | `ExtratoService` e `XlsxReaderService` | OFX 1.x SGML sem `</STMTTRN>`, `<FITID>`, valor BR `1.234,56`; 2 transferências idênticas no mesmo lote; XLSX `../` ou `t="s"` sem `<v>` | OFX 1.x parseado com `FITID` e `parse_valor()`; truncamento gera `$avisos`; transferências idênticas no mesmo lote funcionam; XLSX resolve `../` e `t="s"` vazio vira `""` | `$mov` só registrado após sucesso; XLSX rejeita tamanho descomprimido > limite |
| E05-REQ-09 | `AnexoService`, `FaturaImportService`, `FaturaPdfService`, `ImportacaoService` | Arquivo `0` bytes, `basename()` em `unlink`; `mes_label(null)`; `tempnam()`/`json_encode()` `false`, PDF > limite; transferência `0.0` | Arquivo vazio rejeitado; cota sob transação/`FOR UPDATE`; `mes_label((string)...)`; transferência `0.0` ignorada; categoria dedup por `norm_texto()` | Lança `InvalidArgumentException`/`RuntimeException` sem warning/500 |
| E05-REQ-09 | `CenarioService`, `InflacaoService`, `IndiceService`, `NotificacaoService`, `ProjecaoService`, `PushService` | `LIBXML_NONET`, URL repetida no tema; taxa `-100%`, `valor <= 0`; falha transitória BCB; fatura fechada ontem no fim do mês; `$aporte_mensal < 0`, `l.data >= ?`; `p256dh`/`auth` inválidos | Sem XXE/duplicata de tema; sem `NAN`/divisão por zero; `idx_tentativa` gravado só após sucesso; fatura mês anterior detectada; `projetar()` sem escrita em leitura; push envia além do 5º aviso | Rejeita assinatura WebPush fora de 65/16 bytes; SQLSTATE `23000` distingue duplicate key de FK |
| E05-REQ-09 | Telas PHP, JS, SQL e Apache | `lancamentos.php?q=a+b`, `cartoes.php`/`fatura.php` data inválida e `$pct < 0`, `index.php` > 60 meses ou 8+ atrasados, `importar_extrato` remover `""`, `importar_fatura` vazio, `investimentos` ID inválido, `usuarios` não-admin, `app.js`/`inv_painel.js` | `$volta` preserva `+` e remove `novo`; `$pct >= 0`; data inválida rejeitada; `index` separa 5 atrasados + próximos; `#cadastro-publico` restrito a admin; índices em `lancamentos` e bloqueio `.` + `composer.*` no Apache | Telas exibem erro amigável sem 500 ou warning PHP 7.4 |
| E05-REQ-10 | Cobertura HTTP/runtime em `tools/ci/` | Requisições HTTP reais (`auth_check`, `logout`, `api_*`, `anexo`, `POST` em telas, `manifest.php`) + `node --check` em `assets/js/*.js` | Todas as verificações HTTP, CSRF/autorização e sintaxe JS passam | Falha em qualquer suíte ou gate CI retorna exit != 0 |

</frozen-after-approval>

## Code Map

- `sistema/servicos/AjusteService.php` -- `reajustar_saldo()` (:12-58), `ajustar_fatura()` (:65-132), `remover_reajustes_futuros_fatura()` (:139-155).
- `sistema/servicos/CartaoService.php` -- `fatura_vencimento()` (:17-21), `fatura_fechamento()` (:24-30), `cartao_atualizar()` (:296-369).
- `sistema/servicos/CadastroService.php` -- `limite_entidade_exigir()` (:31-37), `saldos_por_conta()` (:92-108), `garantir_categorias_sistema()` (:180-196).
- `sistema/servicos/LancamentoService.php` -- `validar_lancamento()` (:10-85), `criar_lancamento_ids()` (:94-190), `excluir_lancamento()` (:407-426).
- `sistema/servicos/LoteService.php` -- `lote_aplicar()` (:12-74).
- `sistema/servicos/ExtratoService.php` -- `extrato_tabela_como_texto()` (:171-181), `extrato_parse_ofx()` (:185-222), `extrato_normalizar()` (:261), `extrato_aplicar()` (:1110-1138).
- `sistema/servicos/FaturaImportService.php` -- `fatura_marcar_existentes()` (:76-168), `fatura_parcela_candidatas()` (:210), `fatura_importar_itens()` (:465-546).
- `sistema/servicos/FaturaPdfService.php` -- `fatura_pdf_desproteger()` (:43-46), `ia_gemini_json()` (:128-151), `fatura_pdf_chamar_ia()` (:181), `fatura_pdf_normalizar()` (:212).
- `sistema/servicos/AnexoService.php` -- `anexar_arquivo()` (:21-73), `anexo_excluir()` (:102), `anexos_apagar_arquivos_lista()` (:125).
- `sistema/servicos/ImportacaoService.php` -- `importar_extrair_linhas()` (:121-131), `importar_aplicar()` (:324-350).
- `sistema/servicos/XlsxReaderService.php` -- `conferirTamanho()` (:40-50), `abas()` (:100-103), `linhas()` (:132-133).
- `sistema/servicos/PermissaoService.php` -- `login_autenticar()` (:412).
- `sistema/servicos/CenarioService.php`, `CenarioFiltroService.php`, `InflacaoService.php`, `IndiceService.php`, `NotificacaoService.php`, `ProjecaoService.php`, `AlocacaoService.php`, `PushService.php`, `sw.php` -- achados médios listados em `revisao-bugs-sistema-financeiro.md` (exceto `fetch` offline já corrigido em `sw.php`).
- `sistema/lancamentos.php`, `cartoes.php`, `fatura.php`, `contas.php`, `index.php`, `importar_extrato.php`, `importar_fatura.php`, `categorias.php`, `investimentos.php`, `usuarios.php`, `assets/js/app.js`, `assets/js/inv_painel.js`, `servicos/LayoutService.php` -- correções de UI/JS e validação de entrada.
- `sql/schema.sql`, `sql/alteracoes/20261206_02_indices_lancamentos_relacoes.sql`, `sistema/documentacao/ALTERACOES_DE_BANCO.md`, `docker/apache-financeiro.conf`.
- `tools/ci/validar_js_embutido.sh`, `tools/ci/testes_*.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/servicos/AjusteService.php`, `CartaoService.php`, `CadastroService.php`, `LancamentoService.php`, `LoteService.php`, `PermissaoService.php` -- Corrigir validações numéricas/`$ym`/limites, `FOR UPDATE` em `reajustar_saldo`, whitelist e `cartao_id IS NULL` em `CadastroService`, `function_exists` para `anexos_*`, chunks de 400 e `ativo === 1` em `login_autenticar` -- Elimina achados médios do núcleo transacional.
- [x] `sistema/servicos/ExtratoService.php`, `FaturaImportService.php`, `FaturaPdfService.php`, `AnexoService.php`, `ImportacaoService.php`, `XlsxReaderService.php` -- Corrigir parser OFX 1.x/`FITID`/`parse_valor()`, avisos de truncamento, `$mov` pós-execução, `(string)` em `mes_label` + filtros N+1, `tempnam`/`json_encode`/teto PDF, cota/basename em anexos, `0.0`/dedup em importação e `../`/tamanho real em XLSX -- Elimina achados médios de importação e anexos.
- [x] `sistema/servicos/CenarioService.php`, `CenarioFiltroService.php`, `InflacaoService.php`, `IndiceService.php`, `NotificacaoService.php`, `ProjecaoService.php`, `AlocacaoService.php`, `PushService.php`, `sw.php` -- Corrigir `LIBXML_NONET`/dedup/mensal em cenário, `require_once` e delimitadores em filtro, divisão por zero/NAN/CSV streaming em inflação, `idx_tentativa`/gaps em índices, filtro `ativa = 1`/fatura ontem/FK/assinatura em notificações, remoção de escrita em leitura/filtros em projeção, guardas em alocação, decodificação base64url + envio completo em push e remoção de código morto em `sw.php` -- Elimina achados médios de módulos avançados e PWA.
- [x] `sistema/lancamentos.php`, `cartoes.php`, `fatura.php`, `contas.php`, `index.php`, `importar_extrato.php`, `importar_fatura.php`, `categorias.php`, `investimentos.php`, `usuarios.php`, `assets/js/app.js`, `assets/js/inv_painel.js`, `servicos/LayoutService.php` -- Corrigir `$volta` e modo agrupado em `lancamentos`, data/`$pct`/foco em `cartoes`/`fatura`, texto e toggle em `contas`, `$mesesAte`/60m/atrasados em `index`, `remover`/exceção/checkbox em `importar_extrato`, `max()` vazio em `importar_fatura`, tamanho `nome` em `categorias`, ID inválido/`try-catch`/resgate em `investimentos`, guarda admin e listener em `usuarios`, guardas DOM/tipo em `app.js`/`LayoutService` e `Number`/`aria-label` em `inv_painel.js` -- Corrige achados médios/baixos de interface.
- [x] `sql/schema.sql`, `sql/alteracoes/20261206_02_indices_lancamentos_relacoes.sql`, `sistema/documentacao/ALTERACOES_DE_BANCO.md`, `docker/apache-financeiro.conf` -- Adicionar índices em `lancamentos` (`investimento_id`, `fatura_id`, `importacao_id`) com migração idempotente e bloquear dotfiles/`composer.*` no Apache -- Fecha achados de BD e hardening HTTP.
- [x] `tools/ci/validar_js_embutido.sh`, `tools/ci/testes_http.php` (novo ou integrado em `testes_seguranca.php`/`testes_revisao.php`), `tools/ci/testes_*.php` -- Validar `sistema/assets/js/*.js` via `node --check` em `validar_js_embutido.sh`, adicionar testes HTTP reais (`auth_check.php`, `logout.php`, `api_*.php`, `anexo.php`, `POST` em telas CRUD, `manifest.php`) e unitários para os novos comportamentos -- Fecha E05-REQ-10 e matriz I/O.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão, registrar novidade (horário de Brasília) e documentar validações com evidência -- Cumpre política do projeto.

**Acceptance Criteria:**
- E05-REQ-09: WHEN qualquer serviço, tela PHP, script JS, schema SQL ou regra Apache corrigido nesta história receber os casos de borda da Matriz I/O, the system shall tratar entradas inválidas com validação explícita, manter isolamento por `perfil_id()` e evitar warnings/fatal errors em PHP 7.4+.
- E05-REQ-10: WHEN `validar_php.sh`, `validar_js_embutido.sh`, `validar_repositorio.sh` e todas as suítes `tools/ci/testes_*.php` (incluindo testes HTTP e validação de `assets/js/*.js`) executarem, the system shall passar 100% sem falhas.

## Implementation Notes

## Plan Change Log

## Review Triage Log

- Pass 1 (`quick`): `high: 1, medium: 2, low: 0, false: 4, maybe-false: 0`.
  - `sistema/servicos/XlsxReaderService.php:118` — `high` (`patch`): `str_starts_with()` é exclusivo do PHP 8.0+ e quebra em PHP 7.4 (`INV-3`); substituir por `strncmp($alvo, '/', 1) === 0`.
  - `sistema/lancamentos.php:163` — `medium` (`patch`): `$agrupadoTruncado` é calculado mas nunca exibido na interface; renderizar alerta quando `true`.
  - `tools/ci/testes_http.php:2152-2239` — `medium` (`patch`): ampliar cobertura HTTP real para os demais `api_*.php` (`api_cenario_perfil.php`, `api_resgate_previa.php`, `api_projecao.php`, `api_cenario_atualizar.php`) e telas `POST` (`investimentos.php`, `usuarios.php`).
  - `sistema/servicos/IndiceService.php:201` — `false`: gravação de `idx_tentativa` antes do `try` é intencional (comentário L197: evita rajada de 3×25s por página quando o BCB está fora do ar).
  - `sistema/servicos/InflacaoService.php:122` — `false`: `inflacao_atualizar_tesouro()` já lê o CSV linha a linha com `strpos`/`substr` sem `explode` e usa `cenario_http_get()` como abstração HTTP.
  - `sistema/servicos/PermissaoService.php:412` — `false`: `RN-51` e `testes_seguranca.php:86,142` exigem que cadastro público pendente (`ativo = 0, cadastro = 'publico'`) retorne `'pendente'`, enquanto `ativo = 0` não público já retorna `'incorreto'` (`testes_seguranca.php:813`).
  - `sql/alteracoes/20261206_02_indices_lancamentos_relacoes.sql:3-5` — `false`: `CREATE INDEX IF NOT EXISTS` é válido e idempotente no MariaDB 10.5 (mesmo padrão de `20261027_indices_lancamentos.sql`).

## Design Notes

- **Testes HTTP reais em `tools/ci/`:** Reutilizar o padrão `proc_open("php -S 127.0.0.1:$porta ...")` de `tools/ci/testes_bd.php` e `tools/ci/testes_seguranca.php` com `router` de teste apontando para SQLite `:memory:` (ou arquivo temporário em `sys_get_temp_dir()` para persistir entre requisições HTTP do mesmo teste) via `DB_DRIVER=sqlite`, cobrindo `auth_check.php`, `logout.php`, `api_*.php`, `anexo.php` e `POST` em telas sem depender de MariaDB no CI.
- **Migração SQL idempotente:** Como `sql/alteracoes/20261206_extrato_hashes.sql` já existe hoje, usar `20261206_02_indices_lancamentos_relacoes.sql` verificando `information_schema.statistics` antes de `CREATE INDEX` para manter compatibilidade com MariaDB 10.5.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0 erros de sintaxe PHP.
- `bash tools/ci/validar_js_embutido.sh` -- expected: 0 erros de sintaxe JS (inline e `sistema/assets/js/*.js`).
- `bash tools/ci/validar_repositorio.sh` -- expected: repositório limpo sem segredos.
- `bash tools/ci/testes_ci_gates.sh` -- expected: 100% dos testes de gates passando.
- `for t in tools/ci/testes_*.php; do echo "=== $t ===" && docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php "$t"; done` -- expected: todas as suítes `testes_*.php` terminando com exit 0.
