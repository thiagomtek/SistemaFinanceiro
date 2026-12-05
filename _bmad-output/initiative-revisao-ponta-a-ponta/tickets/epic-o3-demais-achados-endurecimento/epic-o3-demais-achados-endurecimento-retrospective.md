# Retrospectiva BMAD — Epic 5 (Onda 3: Demais Achados, Endurecimento, Testes e Documentação)

**Data:** 05/12/2026  
**Branch de integração:** `feat/revisao-ponta-a-ponta`  
**Decisão de aceite:** **ACEITO** (Portão de saída da Onda 3 cumprido integralmente)

---

## 1. Entregas Integradas

| História | Versão | Severidade | Resumo das correções e evidências |
|---|---|---|---|
| **Story 5.1** | `v1.18.14` | Médio | `LoteService` com travas para `investimento_id`/`ajuste` e exclusão atômica reentrante; `AnexoService` removendo arquivos físicos somente após `commit()`; agrupamento de cartão em `lancamentos.php` com `sql_sem_restante('l')`; modal de transferência em `contas.php` usando `$contasAtivos`; reforço de `perfil_id` em queries auxiliares (`contas.php`, `cartoes.php`, `CartaoService.php`, `lancamentos.php`); `FormatoService` com `DateTimeImmutable` em `add_dias()`/`add_periodo()` e `/D` em `mes_label()`; documentação (`DICIONARIO_DADOS.md`, `DOCUMENTACAO_TECNICA.md`) alinhada à `DEC-002`. |
| **Story 5.2** | `v1.18.15` | Médio | `NotificacaoService` tratando colisão concorrente `SQLSTATE 23000`; `PushService` isolando falhas por usuário com `try/catch` + `finally` restaurando `$_SESSION`, restringindo `PUSH_HOSTS_PERMITIDOS` a `fcm.googleapis.com`/`android.googleapis.com` e limitando 10 aparelhos/usuário; 7 endpoints `api_*.php` validando método HTTP com `405` + `Allow:`; rate limit 429 (`limite_exigir_api`) em `api_push.php` (`assinar`) e degradação controlada em `api_notificacoes.php` (`?forcar=1`); `permissao_exigir_pagina()` cobrindo `PUT`/`PATCH`/`DELETE`; `logout.php` via `POST`+`CSRF` expirando `FINSESSID`/`FINMANTER` sem gerar 419 em sessão expirada; `docker/apache-financeiro.conf` bloqueando `sistema/certs/` e `(?i)\.(...|pem|key|crt|p12|pfx)$`. |

---

## 2. Valor das Revisões Independentes

- **Story 5.1:** Revisor independente capturou exclusão física de anexos antes do `commit()` (risco de perda de arquivo em rollback), preservação de faturas vencidas de cartões inativos no Dashboard, regex `/D` em `mes_label()`, query redundante em `contas.php` e 3 lacunas de teste. Todos corrigidos antes do merge.
- **Story 5.2:** Revisor independente capturou bug **ALTO** em `logout.php` (POST em sessão já expirada caindo em 419 texto puro), `Set-Cookie` duplicado por `sessao_reiniciar(false)`, ausência do header `Allow:` em respostas 405, divergência 422 vs 429 no rate limit de `api_push.php`, e lacunas de testes comportamentais de resiliência do cron. Todos corrigidos antes do merge.

---

## 3. Lições Aprendidas

1. **Fail-fast nos scripts de CI:** ao executar suítes em loop `for` sob `set -e`, nunca encadear `php "$t" >/dev/null && echo ...` na mesma expressão (o `&&` suprime o abort do `set -e`); usar linhas separadas.
2. **Testes comportamentais > `strpos`:** verificações estruturais ajudam como trava de regressão, mas sempre devem ser acompanhadas de testes comportamentais reais (como a simulação de exceção por usuário em `push_notificar_pendentes()`).

---

## 4. Portão de Saída da Onda 3

- [x] Todas as histórias planejadas da Onda 3 concluídas (`Story 5.1`, `Story 5.2`).
- [x] Revisão independente executada e zerada em cada história.
- [x] `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e **15/15 suítes PHP 7.4** verdes (suítes alteradas validadas sob `E_ALL`).
- [x] Próxima onda (**Onda 4 — Validação módulo a módulo no `fin_app_dev` + `fin_db_dev`**) pronta para iniciar.
