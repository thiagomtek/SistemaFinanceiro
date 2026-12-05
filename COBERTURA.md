# Mapa de Cobertura — Revisão Ponta a Ponta (`sistemaFinanceiro`)

Legenda de situação:
- `nao_visto`: ainda não inspecionado nesta revisão.
- `lido`: código inspecionado com revisão de lógica/segurança/regras (sem execução ao vivo de dependência externa ausente no dev).
- `testado`: validado por teste automatizado (`tools/ci/testes_*.php` em PHP 7.4 `E_ALL`) e/ou execução HTTP/CLI reproduzida no ambiente dev isolado (`fin_app_dev` + `fin_db_dev` MariaDB 10.5).

**Última atualização:** 2026-12-05 (Onda 4 concluída — `v1.18.16` validada em `fin_app_dev` + `fin_db_dev` + 15/15 suítes PHP 7.4)

---

## 1. Núcleo, Autenticação e Infraestrutura

| Arquivo | Tipo | Situação | Observações / Status pós-Onda 4 |
|---|---|---|---|
| `sistema/auth_check.php` | Núcleo | `testado` | `aprovacao='aprovado'` e `senha_sig` corrigidos (Story 3.1) e validados ao vivo |
| `sistema/bd.php` | Núcleo | `testado` | Coberto por `testes_bd.php` + validado contra MariaDB 10.5 (`fin_db_dev`) |
| `sistema/bootstrap.php` | Núcleo | `testado` | `sessao_configurar(false)` restaura `SESSAO_SAVE_PATH_PADRAO`; `X-Forwarded-Proto` normalizado (Story 3.1) |
| `sistema/header.php` | Layout | `testado` | Validado em todas as telas autenticadas no `fin_app_dev` |
| `sistema/footer.php` | Layout | `testado` | Validado em todas as telas autenticadas no `fin_app_dev` |
| `sistema/config_versao.php` | Config | `testado` | Atualizado para `v1.18.16` |
| `sistema/config_novidades.php` | Config | `testado` | Changelog completo atualizado até `v1.18.16` |
| `docker/apache-financeiro.conf` | Infra | `testado` | Bloqueia `sistema/certs/` e `(?i)\.(...|pem|key|crt|p12|pfx)$` (Story 5.2) |
| `docker/php.ini` | Infra | `testado` | `session.use_only_cookies = 1` declarado explicitamente (Story 3.1) |
| `Dockerfile` | Infra | `lido` | Compatível PHP 7.4 (imagem reconstruída só no deploy pelo responsável) |
| `docker-compose.yml` | Infra | `lido` | Arquitetura produção `fin_app` + `fin_db` preservada intacta |

---

## 2. Telas e Ativos PWA (`sistema/*.php`)

| Arquivo | Situação | Observações / Status pós-Onda 4 |
|---|---|---|
| `sistema/index.php` | `testado` | HTTP 200 limpo em `fin_app_dev`; `DEC-003` estacionado; faturas vencidas de cartões inativos preservadas |
| `sistema/login.php` | `testado` | Login POST+CSRF validado em `fin_app_dev` (`qa.revisao` e `qa.leitor`) + `testes_seguranca.php` |
| `sistema/logout.php` | `testado` | POST+CSRF, sessão expirada sem 419, expiração real de `FINMANTER` e `FINSESSID` com 0 warnings (Stories 5.2 e 6.1) |
| `sistema/cadastro.php` | `testado` | GET 200 limpo em `fin_app_dev` + `testes_seguranca.php` |
| `sistema/perfil.php` | `testado` | GET 200 limpo; troca de senha invalida sessões + rate limit em troca de e-mail (Story 3.1) |
| `sistema/usuarios.php` | `testado` | Bloqueio RBAC (302 para não-admin) validado ao vivo + `testes_usuarios.php` |
| `sistema/contas.php` | `testado` | Criação, saldo, bloqueio RBAC leitor e contas ativas na transferência validados (Stories 1.3, 5.1, Onda 4) |
| `sistema/categorias.php` | `testado` | GET 200 limpo; `.table-responsive` e `.erp-empty-state` (Story 4.2) |
| `sistema/lancamentos.php` | `testado` | GET 200 limpo; agrupamento cartão com `sql_sem_restante`, subquery `perfil_id`, anti-duplo clique (Stories 4.1, 5.1) |
| `sistema/cartoes.php` | `testado` | Criação e listagem ao vivo; edição segura e travas de fatura paga (Stories 1.1, 1.2, 5.1) |
| `sistema/fatura.php` | `testado` | GET 200 limpo; imutabilidade de fatura paga e fatura negativa corrigidas (Stories 1.1, 1.3) |
| `sistema/fatura_modais.php` | `testado` | Incluído em `cartoes.php`/`fatura.php` com proteção global anti-duplo clique (Story 4.1) |
| `sistema/importar_fatura.php` | `testado` | GET 200 limpo; `uploads/tmp` `0600` e travas de fatura paga/RN-29 (Story 3.2; chamada real Gemini não executada sem chave) |
| `sistema/importar_extrato.php` | `testado` | GET 200 limpo; validação `dest[]` e atomicidade (Story 3.2) |
| `sistema/investimentos.php` | `testado` | Criação RF ao vivo + `api_investimento_painel` + `api_resgate_previa` (Stories 2.1, 4.1, Onda 4) |
| `sistema/projecao.php` | `testado` | GET 200 limpo + `api_projecao` / `api_projecao_risco` |
| `sistema/cenario.php` | `testado` | GET 200 limpo + `api_cenario` / `api_cenario_perfil` |
| `sistema/anexo.php` | `testado` | GET 404 para ID inexistente; `Cache-Control: no-store`, CSP e RFC 6266 (Story 3.2) |
| `sistema/modelo.php` | `testado` | GET 200 CSV estático limpo |
| `sistema/manifest.php` | `testado` | GET 200 sem sessão |
| `sistema/sw.php` | `testado` | GET 200 sem sessão; `self.location.origin` (Story 4.1 / `DEC-004`) |
| `sistema/offline.html` | `lido` | Página estática de fallback offline |

---

## 3. Endpoints API (`sistema/api_*.php`)

| Arquivo | Situação | Observações / Status pós-Onda 4 |
|---|---|---|
| `sistema/api_cenario.php` | `testado` | 401 anônimo, 200 JSON autenticado, 405 + `Allow: GET` em POST |
| `sistema/api_cenario_atualizar.php` | `testado` | 403 para não-admin validado ao vivo (chamada BCB/Gemini real não executada em dev) |
| `sistema/api_cenario_perfil.php` | `testado` | 405 + `Allow: POST` em GET validado ao vivo (Story 6.1) + proteção `VARCHAR(255)` (Story 2.2) |
| `sistema/api_investimento_painel.php` | `testado` | 200 JSON com investimento real em `fin_db_dev`; 405 + `Allow: GET` em POST |
| `sistema/api_notificacoes.php` | `testado` | 401 anônimo, 200 JSON, 405 + `Allow: GET, POST` em DELETE, 419 sem CSRF, rate limit `?forcar=1` |
| `sistema/api_projecao.php` | `testado` | 401 anônimo, 200 JSON, 405 + `Allow: GET` em POST |
| `sistema/api_projecao_risco.php` | `testado` | 200 JSON, 405 + `Allow: GET` em POST |
| `sistema/api_push.php` | `testado` | 401 anônimo, 200 JSON, 405 + `Allow: GET, POST` em DELETE, 419 sem CSRF, rate limit 429 em `assinar` |
| `sistema/api_resgate_previa.php` | `testado` | 422 JSON limpo para saldo 0, 405 + `Allow: GET` em POST, identidade `bruto = liq + IR + IOF` (Story 2.1) |

---

## 4. Serviços (`sistema/servicos/*Service.php`)

| Arquivo | Situação | Observações / Status pós-Onda 4 |
|---|---|---|
| `sistema/servicos/AjusteService.php` | `testado` | Transação reentrante + limpeza de duplicados + `perfil_id` (Story 1.3) |
| `sistema/servicos/AlocacaoService.php` | `testado` | `add_meses` 6m, trava no teto, `round(..., 1)` <= 255 bytes (Story 2.2) |
| `sistema/servicos/AnexoService.php` | `testado` | Validação MIME real `finfo` + exclusão física pós-commit (Stories 3.2, 5.1) |
| `sistema/servicos/CadastroPublicoService.php` | `testado` | `testes_seguranca.php` |
| `sistema/servicos/CadastroService.php` | `testado` | Alinhado com `LoteService` para efetivados futuros, fatura negativa e `arredondar_moeda` (Story 1.3) |
| `sistema/servicos/CartaoService.php` | `testado` | `reabrir_fatura` atômico, `cartao_inativar` encerra fixas, `pagar_fatura` robusto, `perfil_id` (Stories 1.1, 1.2, 1.3, 5.1) |
| `sistema/servicos/CenarioFiltroService.php` | `testado` | `testes_cenario.php` |
| `sistema/servicos/CenarioService.php` | `testado` | `testes_cenario.php` (IA real não chamada sem `GEMINI_API_KEY`) |
| `sistema/servicos/DashboardService.php` | `testado` | `DEC-003` estacionado para decisão do responsável; comportamento preservado |
| `sistema/servicos/ExtratoService.php` | `testado` | Atomicidade reentrante, correção IDOR `extrato_candidatos`, valor real em `pagar_fatura` (Story 3.2) |
| `sistema/servicos/FaturaImportService.php` | `testado` | Validação RN-29 + `fatura_esta_paga` + `ajustar_fatura` na transação (Story 3.2) |
| `sistema/servicos/FaturaPdfService.php` | `testado` | Remoção imediata de arquivo de senha em `finally` (Story 3.2; chamada real Gemini não executada) |
| `sistema/servicos/FormatoService.php` | `testado` | `arredondar_moeda()`, `DateTimeImmutable` em `add_dias`/`add_periodo`, `/D` em `mes_label()` (Stories 1.3, 5.1) |
| `sistema/servicos/ImportacaoService.php` | `testado` | Validação RN-29 (Story 3.2) |
| `sistema/servicos/IndiceService.php` | `testado` | `indices_gravar` reentrante (Story 3.2) |
| `sistema/servicos/InflacaoService.php` | `testado` | Cesta com `pai_id` + efetivados e recorrentes incluindo cartão (`DEC-007` / Story 2.2) |
| `sistema/servicos/InvestimentoService.php` | `testado` | `efetivado=0` excluído do realizado sem dupla contagem (Story 2.1) |
| `sistema/servicos/LancamentoService.php` | `testado` | Imutabilidade fatura paga, parcelas 28–31, bloqueio R$ 0,00, séries fixas e `recorrencias_gerar` (Stories 1.1, 1.2) |
| `sistema/servicos/LayoutService.php` | `testado` | `JSON_HEX_TAG`, ordem CSS, `logout.php` POST+CSRF (Stories 3.1, 4.2, 5.2) |
| `sistema/servicos/LimiteService.php` | `testado` | Anti-DoS IA (cota individual antes da global) + `DEC-006` confirmada (Story 3.1) |
| `sistema/servicos/LoteService.php` | `testado` | Trava fatura paga, investimento/ajuste, exclusão atômica reentrante pós-commit (Stories 1.1, 5.1) |
| `sistema/servicos/NotificacaoService.php` | `testado` | Tratamento colisão concorrente `SQLSTATE 23000` (Story 5.2) |
| `sistema/servicos/PerfilService.php` | `testado` | Isolamento validado em `testes_seguranca.php` e `fin_db_dev` |
| `sistema/servicos/PermissaoService.php` | `testado` | Invalidação de sessão na troca/reset de senha, rate limit e-mail, `PUT`/`PATCH`/`DELETE` (Stories 3.1, 5.2) |
| `sistema/servicos/ProjecaoService.php` | `testado` | `DEC-008` preservada + `testes_projecao.php` |
| `sistema/servicos/PushService.php` | `testado` | `aprovacao='aprovado'`, hosts FCM restritos, limite 10 aparelhos, resiliência por usuário (Stories 3.1, 5.2; envio real VAPID não executado sem chaves) |
| `sistema/servicos/RendaFixaService.php` | `testado` | Identidade `bruto=liq+IR+IOF`, `rf_movs`, piso `0.0`, faixa 15% 721+ dias (Story 2.1) |
| `sistema/servicos/RiscoService.php` | `testado` | Liquidez apenas diária (`$i['liquido']`), inflação sem IR 17,5% em isentos (Story 2.2) |
| `sistema/servicos/XlsxReaderService.php` | `testado` | Anti-Zip Bomb `workbook.xml`/`.rels` + orçamento 50 MB / 30 abas (Story 3.2) |

---

## 5. Rotinas CLI / Cron e Scripts JS/CSS

| Arquivo | Tipo | Situação | Observações / Status pós-Onda 4 |
|---|---|---|---|
| `sistema/cron_cenario.php` | Cron | `lido` | Bloqueio web 403 OK; não executado ao vivo para não chamar API BCB/Gemini |
| `sistema/cron_notificacoes.php` | Cron | `testado` | Executado em `fin_app_dev` (saída limpa sem VAPID) + `testes_push.php` |
| `sistema/assets/js/app.js` | JS | `testado` | Anti-duplo clique global, `finFetchJson`, `urlNotificacaoSegura`, `location.origin`, `brl`/`dataBR` seguros; validado com `node --check` |
| `sistema/assets/js/cenario.js` | JS | `testado` | `finFetchJson` + `dataBR` seguro; validado com `node --check` |
| `sistema/assets/js/dashboard.js` | JS | `testado` | Legenda mobile em `#ch-cat`; validado com `node --check` |
| `sistema/assets/js/erp_dialogs.js` | JS | `testado` | Trava anti-duplo clique em `ERP.confirm`, `Escape`/focus trap; validado com `node --check` |
| `sistema/assets/js/inv_painel.js` | JS | `testado` | `finFetchJson` + `brl`/`dataBR` seguros; validado com `node --check` |
| `sistema/assets/js/lancamentos.js` | JS | `testado` | `window.alert` substituído por `ERP.toast`; validado com `node --check` |
| `sistema/assets/js/projecao.js` | JS | `testado` | `finFetchJson` + `brl` seguro; validado com `node --check` |
| `sistema/assets/css/financeiro.css` | CSS | `testado` | `.notif-badge` e `.notif-menu` mobile, especificidade `.modal-dialog` |
| `sistema/assets/css/erp_design_system.css` | CSS | `testado` | `.modal.erp-modal` `z-index: 2700 !important` |
