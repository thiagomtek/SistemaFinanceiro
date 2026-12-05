# Mapa de Cobertura — Revisão Ponta a Ponta (`sistemaFinanceiro`)

Legenda de situação:
- `nao_visto`: ainda não inspecionado nesta revisão.
- `lido`: código inspecionado com revisão de lógica/segurança/regras.
- `testado`: validado por teste automatizado e/ou execução reproduzida no ambiente dev isolado (`fin_app_dev` / `fin_db_dev`).

**Última atualização:** 2026-12-05 (Onda 0 — Diagnóstico completo das 5 áreas + linha de base CI verde)

---

## 1. Núcleo, Autenticação e Infraestrutura

| Arquivo | Tipo | Situação | Observações / Achados |
|---|---|---|---|
| `sistema/auth_check.php` | Núcleo | `testado` | Checa `ativo`, falta `aprovacao='aprovado'` e invalidação pós-troca de senha |
| `sistema/bd.php` | Núcleo | `testado` | Coberto por `testes_bd.php`; timeout 2s, timezone `-03:00` OK |
| `sistema/bootstrap.php` | Núcleo | `lido` | `sessao_configurar(false)` não restaura `session_save_path`; `X-Forwarded-Proto` sem split/trim |
| `sistema/header.php` | Layout | `lido` | Delega para `LayoutService` |
| `sistema/footer.php` | Layout | `lido` | Delega para `LayoutService` |
| `sistema/config_versao.php` | Config | `lido` | Versão atual `v1.18.4` |
| `sistema/config_novidades.php` | Config | `lido` | |
| `docker/apache-financeiro.conf` | Infra | `lido` | Falta bloquear `sistema/certs/` e `*.pem` |
| `docker/php.ini` | Infra | `lido` | Declarar explicitamente `session.use_only_cookies = 1` |
| `Dockerfile` | Infra | `lido` | Compatível PHP 7.4 |
| `docker-compose.yml` | Infra | `lido` | Arquitetura produção `fin_app` + `fin_db` preservada |

---

## 2. Telas e Ativos PWA (`sistema/*.php`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sistema/index.php` | `lido` | Divergência faturas inativas vs `cartoes.php`; Próximos vencimentos inclui conta inativa; `-R$ 0,00` |
| `sistema/login.php` | `testado` | Coberto por `testes_seguranca.php`; "Manter conectado" 10 anos sem invalidação na troca de senha |
| `sistema/logout.php` | `lido` | Aceita GET sem CSRF e não expira cookie `FINSESSID` |
| `sistema/cadastro.php` | `testado` | Coberto por `testes_seguranca.php` |
| `sistema/perfil.php` | `testado` | Enumeração de e-mail sem rate limit; troca de senha sem invalidar sessões |
| `sistema/usuarios.php` | `testado` | Coberto por `testes_usuarios.php`; redefinição de senha não invalida sessões |
| `sistema/contas.php` | `lido` | Modal transferência lista contas inativas; query auxiliar sem `perfil_id`; `-R$ 0,00` |
| `sistema/categorias.php` | `lido` | Falta `.table-responsive` e estado vazio; sem anti-duplo clique |
| `sistema/lancamentos.php` | `lido` | Agrupamento cartão diverge de KPI (`sql_sem_restante`); sem anti-duplo clique; subquery sem `perfil_id` |
| `sistema/cartoes.php` | `lido` | Edição reclassifica compras p/ fatura paga e sobrescreve fatura manual; diverge `index.php` |
| `sistema/fatura.php` | `lido` | Falso `(parcial)` ao alterar fatura paga; fatura negativa presa como vencida |
| `sistema/fatura_modais.php` | `lido` | Sem anti-duplo clique |
| `sistema/importar_fatura.php` | `lido` | Sem anti-duplo clique; `PDOException` não capturada; `uploads/tmp` 0644 |
| `sistema/importar_extrato.php` | `lido` | Sem anti-duplo clique; `dest[]` não validado; race condition na sessão tmp |
| `sistema/investimentos.php` | `lido` | Sem anti-duplo clique; `fetch` sem tratamento 401/419 |
| `sistema/projecao.php` | `lido` | `.vazio` legado; handler inline |
| `sistema/cenario.php` | `lido` | `.vazio` legado; handler inline |
| `sistema/anexo.php` | `lido` | PDF `inline` sem CSP e sem `Cache-Control: no-store`; `rawurlencode` em `filename` |
| `sistema/modelo.php` | `lido` | CSV estático seguro (sem achados) |
| `sistema/manifest.php` | `lido` | Sem sessão (`FIN_SEM_SESSAO`) |
| `sistema/sw.php` | `lido` | Sem sessão (`FIN_SEM_SESSAO`) |
| `sistema/offline.html` | `lido` | Menciona `(Tailscale)` e `onclick` inline |

---

## 3. Endpoints API (`sistema/api_*.php`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sistema/api_cenario.php` | `testado` | Contrato AD-2 OK; falta validar HTTP GET (405) |
| `sistema/api_cenario_atualizar.php` | `testado` | Contrato AD-2, CSRF e admin_sistema OK |
| `sistema/api_cenario_perfil.php` | `testado` | Contrato AD-2 e CSRF OK; float longo pode estourar VARCHAR(255) |
| `sistema/api_investimento_painel.php` | `testado` | Contrato AD-2 OK; falta validar HTTP GET (405) |
| `sistema/api_notificacoes.php` | `testado` | Contrato AD-2 e CSRF OK; `?forcar=1` sem rate limit; GET não valida 405 |
| `sistema/api_projecao.php` | `testado` | Contrato AD-2 OK; falta validar HTTP GET (405) |
| `sistema/api_projecao_risco.php` | `testado` | Contrato AD-2 OK; falta validar HTTP GET (405) |
| `sistema/api_push.php` | `testado` | Contrato AD-2 e CSRF OK; `assinar` sem limite de dispositivos/rate limit |
| `sistema/api_resgate_previa.php` | `testado` | Contrato AD-2 OK; falta validar HTTP GET (405) |

---

## 4. Serviços (`sistema/servicos/*Service.php`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sistema/servicos/AjusteService.php` | `testado` | Sem transação; `ajustar_fatura` não limpa >1 ajuste; `remover_reajustes_futuros_fatura` sem `perfil_id` |
| `sistema/servicos/AlocacaoService.php` | `testado` | `strtotime('-6 month')` transborda em dias 29–31; trava reserva falha no teto; JSON >255 em `parametros` |
| `sistema/servicos/AnexoService.php` | `lido` | Valida só extensão (sem `finfo` MIME); arquivo órfão se INSERT falhar |
| `sistema/servicos/CadastroPublicoService.php` | `testado` | Coberto por `testes_seguranca.php` |
| `sistema/servicos/CadastroService.php` | `testado` | Divergência `saldos_previstos_por_conta` (efetivado futuro); fatura negativa soma saldo; float sem `round(2)` |
| `sistema/servicos/CartaoService.php` | `testado` | `reabrir_fatura` sem transação e apaga restante de fatura paga; `cartao_inativar` não encerra fixas; `pagar_fatura` concorrência/data/conta inativa; fatura negativa; `cartao_tem_historico` sem `perfil_id` |
| `sistema/servicos/CenarioFiltroService.php` | `testado` | Coberto por `testes_cenario.php` |
| `sistema/servicos/CenarioService.php` | `testado` | Coberto por `testes_cenario.php` |
| `sistema/servicos/DashboardService.php` | `testado` | `resumo_mes` (data compra vs RN-16) em revalidação |
| `sistema/servicos/ExtratoService.php` | `testado` | `hash_unico` fora da transação duplica; IDOR `investimento_movs` em `extrato_candidatos`; `pagar_fatura` ignora valor extrato; 2º hash descartado |
| `sistema/servicos/FaturaImportService.php` | `testado` | Não valida `categorias.tipo` (RN-29); `ajustar_fatura` fora da transação |
| `sistema/servicos/FaturaPdfService.php` | `lido` | Arquivo de senha `fps*` e PDF descriptografado ficam em `/tmp` durante toda chamada Gemini |
| `sistema/servicos/FormatoService.php` | `testado` | `add_dias`/`add_periodo` usam `strtotime`; `mes_label` sem validação |
| `sistema/servicos/ImportacaoService.php` | `testado` | Não valida `categorias.tipo` (RN-29) |
| `sistema/servicos/IndiceService.php` | `testado` | `parametro_set` usado sem atomicidade pelos contadores de rate limit |
| `sistema/servicos/InflacaoService.php` | `testado` | `inflacao_pessoal_cesta` ignora subcategorias (`pai_id`), falta `sql_sem_restante` e `efetivado=1`; `recorrentes` em revalidação |
| `sistema/servicos/InvestimentoService.php` | `testado` | Aportes/resgates `efetivado=0` com data `<=hoje` causam dupla contagem no patrimônio |
| `sistema/servicos/LancamentoService.php` | `testado` | Permite criar/editar/excluir em fatura paga (CRÍTICO); parcelamento/fixa duplica fatura em 28-31; `recorrencias_gerar` recria em cartão/conta inativo; `excluir_lancamento` sem transação/última fixa/futuras pagas; parcelas R$0,00 |
| `sistema/servicos/LayoutService.php` | `lido` | `json_encode` sem `JSON_HEX_TAG` em `flash()`; ordem CSS `financeiro.css` antes de `erp_design_system.css`; `notif-badge` oculto mobile |
| `sistema/servicos/LimiteService.php` | `testado` | DoS na cota global de IA (decrementa global antes da individual); TOCTOU nos contadores; `cliente_ip` em revalidação |
| `sistema/servicos/LoteService.php` | `testado` | Exclui itens de fatura paga; contorna travas de investimento e categoria de sistema; `saldo_previsto_por_dia` diverge de `CadastroService` e soma fatura negativa |
| `sistema/servicos/NotificacaoService.php` | `testado` | Race condition `SELECT`+`INSERT` sem `INSERT IGNORE` aborta cron |
| `sistema/servicos/PerfilService.php` | `testado` | Isolamento OK |
| `sistema/servicos/PermissaoService.php` | `testado` | Troca de senha não invalida sessões; enumeração de e-mail em `perfil_salvar_dados`; `permissao_exigir_pagina` só trata POST |
| `sistema/servicos/ProjecaoService.php` | `testado` | `aporte_mensal` debita conta sem saldo gerando patrimônio fictício |
| `sistema/servicos/PushService.php` | `testado` | Sem limite de assinaturas por usuário; sem `try/catch` por usuário no cron; sem `aprovacao='aprovado'`; `PUSH_HOSTS_PERMITIDOS` amplo |
| `sistema/servicos/RendaFixaService.php` | `testado` | Resgate líquido na tolerância viola `bruto = liq + IR + IOF`; `rf_movs` ignora `efetivado=0`; lote bruto negativo; `rf_posicao_inicial` até 720 (nunca 15%) |
| `sistema/servicos/RiscoService.php` | `testado` | Dimensão liquidez usa todos os investimentos (não só liquidez diária); dimensão inflação aplica IR 17,5% em carteira 100% isenta |
| `sistema/servicos/XlsxReaderService.php` | `testado` | Zip Bomb em `workbook.xml`/`workbook.xml.rels` e sem limite global de bytes |

---

## 5. Rotinas CLI / Cron e Scripts JS

| Arquivo | Tipo | Situação | Observações / Achados |
|---|---|---|---|
| `sistema/cron_cenario.php` | Cron | `lido` | Bloqueio web 403 OK |
| `sistema/cron_notificacoes.php` | Cron | `lido` | Aborta para usuários seguintes em race condition de `notificacoes_sincronizar_itens` |
| `sistema/assets/js/app.js` | JS | `lido` | Sem wrapper `fetch` (401/419); `n.url` sem validação `http(s)`; `esc()` duplicado; SW URL hardcoded em revalidação |
| `sistema/assets/js/cenario.js` | JS | `lido` | Sem anti-duplo clique em `#pf-salvar`; `dataBR` nulo; `fetch` sem 401 |
| `sistema/assets/js/dashboard.js` | JS | `lido` | Legenda lateral esmaga rosca no mobile |
| `sistema/assets/js/erp_dialogs.js` | JS | `lido` | `ERP.btnLoading` nunca usado; `ERP.confirm` sem trava anti-duplo clique; `z-index` anulado por `!important` |
| `sistema/assets/js/inv_painel.js` | JS | `lido` | `dataBR` nulo; `fetch` sem 401; CSRF estático em form dinâmico |
| `sistema/assets/js/lancamentos.js` | JS | `lido` | Sem anti-duplo clique; `window.alert` nativo |
| `sistema/assets/js/projecao.js` | JS | `lido` | `dataBR` nulo; KPI 2 valores quebra dígitos mobile; `fetch` sem 401 |
| `sistema/assets/css/financeiro.css` | CSS | `lido` | Oculta `.notif-badge` em `<=640px`; `.notif-menu` vaza à esquerda; `.col-cat`/`.col-conta` `!important` anula opções mobile |

---

## 6. Banco de Dados (`sql/`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sql/schema.sql` | `testado` | 21 tabelas conferidas contra `fin_db_dev`; `uq_categoria` ineficaz para `pai_id IS NULL`; FKs/índices opcionais faltantes; `parametros.valor VARCHAR(255)` |
| `sql/alteracoes/20261026_ajustes_e_categorias_de_sistema.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261026_ignorar_observacao_anexos_filtros.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261026_investimentos_cdi_transferencias.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261026_recorrencia_fixa.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261026_usuarios_permissoes.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261027_indices_lancamentos.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261029_push_assinaturas.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261103_cadastro_publico.sql` | `lido` | Idempotente MariaDB 10.5 |
| `sql/alteracoes/20261103_cenario_risco.sql` | `lido` | Idempotente MariaDB 10.5 |
