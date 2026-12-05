# Plano de Execução Autônoma — Revisão Ponta a Ponta (`sistemaFinanceiro`)

**Início:** 2026-12-05  
**Branch de integração:** `feat/revisao-ponta-a-ponta` (criada a partir de `develop` @ `5847305`)  
**Branches base:** `develop` (desenvolvimento) · `main` (produção — nunca fazer merge/push sem autorização)  
**Stash preservado:** `wip: epic-banco-e-documentacao-retrospective.md` (em `git stash list`)  
**Iniciativa BMAD:** `_bmad-output/initiative-revisao-ponta-a-ponta/initiative-revisao-ponta-a-ponta.md`  
**Ambiente Dev Isolado:** `fin_db_dev` (MariaDB 10.5, cópia somente leitura de `fin_db`) + `fin_app_dev` (`http://127.0.0.1:8098`, rede `fin_dev_net`, sem `GEMINI_API_KEY` e sem `PUSH_VAPID_*`). Usuários QA isolados: `qa.revisao@teste.local` (id=3) e `qa.leitor@teste.local` (id=4).  
**Retomada automática:** Tarefa agendada `schedule` (`IsDaemon: true`, cron `*/30 * * * *`, task `270aa00d-eed6-4261-8641-62e501e1835e/task-22`). Funciona automaticamente a cada 30 minutos enquanto o Antigravity permanecer aberto e com cota disponível; se outra sessão/IA assumir, basta ler este arquivo e continuar do **Ponto de Parada Atual**.

---

## Regras Invioláveis

1. **Produção (`fin_app`, `fin_db`, Caddy) é estritamente somente leitura.** Zero escrita, zero restart, zero alteração estrutural.
2. **Testes e gravações somente no ambiente dev isolado e temporário** (`fin_db_dev` + `fin_app_dev`).
3. **Zero exposição de segredos ou dados pessoais** em código, logs, commits ou relatórios.
4. **Fluxo Git:** todo trabalho em branches separadas saindo de `feat/revisao-ponta-a-ponta` e voltando para `feat/revisao-ponta-a-ponta`. Sem `git push`, sem publicação e sem merge em `develop`/`main` sem autorização explícita.
5. **Fluxo BMAD sem atalhos:** UMA história por vez (`bmad-build`), plano antes do código, teste que falha antes da correção, revisão independente sem contexto em toda história, retrospectiva no fim de cada épico. **Nunca editar código fora de uma história.**
6. **Bug x regra de negócio:** toda decisão registrada em `DECISOES-AGENTES.md`. Persistindo dúvida, estacionar na seção **"Para o responsável no final"**.
7. **Políticas `AGENTS.md`:** PHP 7.4+ e MariaDB 10.5; ao alterar `sistema/`, `sql/` ou `docker/`, incrementar `sistema/config_versao.php`, registrar em `sistema/config_novidades.php` (hora de Brasília) e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

---

## Status das Ondas

| Onda | Objetivo | Status |
|---|---|---|
| **Onda 0** | Entender sistema, montar dev isolado, diagnóstico 5 áreas, revalidação, `COBERTURA.md`, `DECISOES-AGENTES.md` e backlog BMAD | `concluida` |
| **Onda 1** | Correções confirmadas (críticos, altos e médios de impacto direto) — Epics 1, 2, 3 e 4 | `concluida` |
| **Onda 2** | Itens que dependiam de decisão (todos resolvidos na Onda 0: 4 bugs confirmados movidos para Onda 1, 2 regras confirmadas, 1 estacionado) | `dispensada` |
| **Onda 3** | Demais achados médios/baixos, desempenho, usabilidade, testes e documentação — Epic 5 | `concluida` |
| **Onda 4** | Validação módulo a módulo no ambiente dev isolado (`fin_app_dev` + `fin_db_dev`) — Epic 6 | `concluida` |
| **Onda 5** | Revisão total final independente (sem ler diagnósticos anteriores na 1ª passada), estresse, fluxos por perfil, backup/restauração — Epic 7 | `em_andamento` |

---

## Ponto de Parada Atual

- **Onda atual:** Onda 5 (`Epic 7` — Revisão Total Final Independente, Estresse, UX Desktop/Mobile, Fluxos por Perfil e Backup/Restauração)
- **História atual:** Rodada 1 da Revisão Total Final (revisores independentes que **NÃO** leem diagnósticos anteriores na 1ª passada + testes de estresse/concorrência/sessão expirada/valores limite + teste de backup/restauração em `fin_db_dev`).
- **Branch atual:** `feat/revisao-ponta-a-ponta` (`v1.18.16`).
- **Ondas concluídas:**
  - **Onda 0:** Diagnóstico 5 áreas, revalidação (`DEC-001`..`DEC-007`), `COBERTURA.md`, backlog BMAD.
  - **Onda 1 (9 histórias + 4 retros):** `1.1` (`v1.18.5`) · `4.1` (`v1.18.6`) · `1.2` (`v1.18.7`) · `1.3` (`v1.18.8`) · `2.1` (`v1.18.9`) · `2.2` (`v1.18.10`) · `3.1` (`v1.18.11`) · `3.2` (`v1.18.12`) · `4.2` (`v1.18.13`).
  - **Onda 2:** Dispensada (todas as pendências resolvidas/estacionadas na Onda 0).
  - **Onda 3 (2 histórias + Retro Epic 5):** `5.1` (`v1.18.14`) · `5.2` (`v1.18.15`).
  - **Onda 4 (1 história + Retro Epic 6):** `6.1` (`v1.18.16`) + validação ao vivo 100% telas/APIs/perfis/cron em `fin_app_dev` + `fin_db_dev`.
- **Próximo passo imediato:** Executar a Rodada 1 da Onda 5 (3 revisores independentes cegos: Segurança/Banco/Arquitetura, Domínio Financeiro/Investimentos, UX/Frontend Desktop+Mobile; mais bateria de estresse/concorrência/valores-limite e teste de backup/restauração no `fin_db_dev`). Repetir até uma rodada completa não trazer achado crítico, alto ou médio confirmado.

---

## Fila Detalhada — Onda 1 (Atual)

### Epic 1 — Integridade de Faturas, Cartões, Lançamentos e Saldos
- [x] `Story 1.1` (`crítico`, `v1.18.5`) — Imutabilidade de fatura já paga (CRUD + lote + recorrências), preservação de sinal em créditos negativos e `reabrir_fatura()` atômico com bloqueio se fatura seguinte estiver paga.
- [x] `Story 1.2` (`alto`, `v1.18.7`) — Parcelamento/recorrência em cartão sem duplicar/pular fatura (28–31), fatura manual respeitando periodicidade, encerramento de séries fixas ao inativar cartão/conta, edição segura de cartão (`cartoes.php`) e bloqueio de parcela R\$ 0,00.
- [x] `Story 1.3` (`alto`, `v1.18.8`) — Fatura negativa sem somar saldo fictício nem travar vencida, consistência de saldo previsto com efetivados futuros (`CadastroService` vs `LoteService`), arredondamento `round(2)` (fim `-R$ 0,00`), `AjusteService` atômico e `pagar_fatura()` robusto.
- [x] `Retro Epic 1` — Retrospectiva BMAD (`epic-o1-integridade-faturas-lancamentos-retrospective.md`, ACEITO).

### Epic 4 — Anti-Duplo Clique, Sessão em Fetch e UX Desktop/Mobile *(priorizado logo após Epic 1 por conter bug crítico)*
- [x] `Story 4.1` (`crítico`, `v1.18.6`) — Proteção anti-duplo clique global em formulários POST financeiros e `ERP.confirm` (`ERP.btnLoading`), wrapper `fetch` tratando `401`/`419`/login HTML, validação `http(s)` em `n.url` das notificações e remoção da URL hardcoded Tailscale (`location.origin` em `app.js`/`sw.php`).
- [x] `Story 4.2` (`alto`, `v1.18.13`) — `z-index` e focus trap entre `.fin-modal` e `ERP.confirm`, badge do sino visível no mobile (`<= 640px`), dropdown de notificações dentro de `360px`, ordem CSS `erp_design_system.css`/`financeiro.css`, `categorias.php` com `.table-responsive` e estado vazio, `dataBR`/`brl` seguros, gráfico rosca mobile e `window.alert` → `ERP.toast`.
- [x] `Retro Epic 4` — Retrospectiva BMAD (`epic-o1-frontend-duplo-clique-ux-retrospective.md`, ACEITO).

### Epic 2 — Investimentos, Projeção, Risco, Inflação e Alocação
- [x] `Story 2.1` (`alto`, `v1.18.9`) — `rf_previa_resgate_liquido` dentro da tolerância mantendo `bruto = liq + IR + IOF`, `rf_movs` respeitando `efetivado = 1`, piso `0.0` em lote negativo e `rf_posicao_inicial` até 721+ dias (faixa 15%).
- [x] `Story 2.2` (`alto`, `v1.18.10`) — `RiscoService` liquidez usando apenas liquidez diária (`$i['liquido']`) e inflação sem IR 17,5% em carteira 100% isenta, `alocacao_reserva` sem transbordo `strtotime('-6 month')`, trava da reserva no teto da faixa, proteção `VARCHAR(255)` em `alocacao_perfil_salvar`, `inflacao_pessoal_cesta` com subcategorias/efetivados e `inflacao_pessoal_recorrentes` incluindo cartão (`DEC-007`). *(`aporte_mensal` preservado como regra de negócio — `DEC-008`.)*
- [x] `Retro Epic 2` — Retrospectiva BMAD (`epic-o1-investimentos-projecao-risco-retrospective.md`, ACEITO).

### Epic 3 — Segurança, Sessão, Limites, Importações e Anexos
- [x] `Story 3.1` (`alto`, `v1.18.11`) — `ia_cota_consumir` checando cota individual antes da global (anti-DoS), invalidação de sessões ativas ao trocar/redefinir senha + `cadastro_senha_valida()` em `perfil_trocar_senha()`, `sessao_configurar(false)` restaurando `session_save_path`, `X-Forwarded-Proto` normalizado, `auth_check`/push validando `aprovacao = 'aprovado'`, rate limit em `perfil_salvar_dados` e `json_encode` com `JSON_HEX_TAG` em `flash()`.
- [x] `Story 3.2` (`alto`, `v1.18.12`) — `ExtratoService` com `hash_unico` dentro da transação + correção de IDOR em `extrato_candidatos()` + validação de `dest[]` + valor do extrato em `pagar_fatura()`, `XlsxReader` contra Zip Bomb em `workbook.xml`/`.rels` e orçamento global, `FaturaPdfService` apagando arquivo de senha imediatamente após `qpdf`, validação de `categorias.tipo` (RN-29) em importações + `ajustar_fatura` na transação, `AnexoService`/`anexo.php` validando MIME via `finfo`, `Cache-Control: no-store` e CSP em PDF.
- [x] `Retro Epic 3` — Retrospectiva BMAD (`epic-o1-seguranca-importacoes-sessao-retrospective.md`, ACEITO).

---

## Fila Detalhada — Onda 3 (Atual — `Epic 5`)

- [x] `Story 5.1` (`médio`, `v1.18.14`) — Lote atômico + travas investimento/ajuste (`LoteService` + `AnexoService` pós-commit), agrupamento cartão em `lancamentos.php` (`sql_sem_restante`), `contas.php` (transferência só contas ativas), `perfil_id` em queries auxiliares (`contas.php`, `cartoes.php`, `CartaoService`, `lancamentos.php`), `FormatoService` (`DateTimeImmutable` em `add_dias`/`add_periodo` + validação `mes_label` `/D`), e atualização documental (`DICIONARIO_DADOS.md`, `DOCUMENTACAO_TECNICA.md` para `DEC-002`).
- [x] `Story 5.2` (`médio`, `v1.18.15`) — Resiliência de notificações/cron/push (`NotificacaoService`, `PushService`, `api_push.php`), validação HTTP 405 + `Allow:` em 7 endpoints `api_*.php`, `permissao_exigir_pagina()` para `PUT`/`PATCH`/`DELETE`, `logout.php` POST+CSRF expirando cookies sem 419 em sessão expirada, e `docker/apache-financeiro.conf` bloqueando `sistema/certs/` e chaves/certificados.
- [x] `Retro Epic 5` — Retrospectiva BMAD (`epic-o3-demais-achados-endurecimento-retrospective.md`, ACEITO) e portão de saída da Onda 3.

---

## Fila Detalhada — Onda 4 (Atual — `Epic 6`: Validação Módulo a Módulo)

- [x] Validar 100% das telas autenticadas e públicas em `fin_app_dev` (`http://127.0.0.1:8098`) com `qa.revisao@teste.local` (editor) e `qa.leitor@teste.local` (leitor) — status HTTP, ausência de PHP Notice/Warning/Fatal nos logs do container, e bloqueios RBAC.
- [x] Validar 100% dos endpoints `api_*.php` (GET/POST/PUT/DELETE, HTTP 405 + `Allow`, CSRF 419, 401 sem sessão, respostas JSON válidas).
- [x] Validar fluxos financeiros completos no MariaDB 10.5 (`fin_db_dev`) para `qa.revisao`, logout POST+CSRF e isolamento total em relação ao perfil 1.
- [x] `Story 6.1` (`alto`, `v1.18.16`) — Corrigir constante indefinida `SESSAO_COOKIE_MANTER` → `'FINMANTER'` em `logout.php` e adicionar `Allow: POST` em `api_cenario_perfil.php`.
- [x] Validar `cron_notificacoes.php` (isolado, sem VAPID) e atualizar `COBERTURA.md`.
- [x] `Retro Epic 6` — Retrospectiva BMAD (`epic-o4-validacao-modulo-a-modulo-retrospective.md`, ACEITO) e portão de saída da Onda 4.

---

## Fila Detalhada — Onda 5 (Atual — `Epic 7`: Revisão Total Final Independente)

- [ ] **Rodada 1 — Revisores independentes cegos** (não leem diagnósticos anteriores):
  - Segurança, Sessão, Permissões e Arquitetura (`research` cego)
  - Domínio Financeiro, Faturas, Saldos, Investimentos e Projeção (`research` cego)
  - UX Desktop/Mobile, JS/CSS e Resiliência de Formulários (`research` cego)
- [ ] **Estresse, Concorrência, Valores Limite e Sessão Expirada** em `fin_app_dev` + `fin_db_dev` (duplo envio paralelo, concorrência no pagamento de fatura, valores extremos `0,01` / `999999999,99` / negativos, sessão expirada em API).
- [ ] **Teste de Backup e Restauração** em banco descartável no `fin_db_dev` (`mysqldump --single-transaction` → restauração em `financeiro_restore_test` → conferência de integridade das 21 tabelas e contagens → `DROP DATABASE financeiro_restore_test`).
- [ ] Corrigir via histórias BMAD quaisquer achados **críticos, altos ou médios confirmados** e repetir a rodada até **zero achados críticos/altos/médios confirmados**.
- [ ] `Retro Epic 7` — Encerramento da missão, cancelamento do cron de retomada e relatório final ao responsável.

---

## Para o Responsável no Final (Itens Estacionados / Ações Exclusivas do Usuário)

### 1. [ESTACIONADO — DEC-003] Divergência entre `DashboardService::resumo_mes()` e `RN-16` (Despesas do mês: data da compra vs. vencimento da fatura)
- **O que acontece hoje:** O KPI "Despesas do mês" no Dashboard (`DashboardService::resumo_mes()`) soma as compras de cartão pela **data da compra** (`lancamentos.data`) e exclui o pagamento da fatura (`fatura_id IS NULL`), conforme explica o tooltip em `sistema/index.php:72` e a `RN-26` (v1.12.0). Porém, a regra original `RN-16` (`01_nucleo_mobills_e_requisitos.md:49`) descreve a soma pelas linhas de fatura na **data de vencimento**.
- **Exemplo com valores:** Compra de R\$ 1.000,00 feita em `25/10/2026` no cartão que fecha dia 20 e vence dia `05/12/2026`. Hoje ela entra em "Despesas do mês" de **Outubro** (R\$ 1.000,00 em Out, R\$ 0,00 em Dez) e entra no card "Cartão de crédito" de **Dezembro** (R\$ 1.000,00).
- **Opções:**
  - **Opção A (Recomendada):** Manter o cálculo atual pela **data da compra** (competência) e atualizar a redação da `RN-16` para refletir o comportamento atual (já alinhado ao tooltip de `index.php:72`, à `RN-26` e aos testes de revisão).
  - **Opção B:** Alterar `DashboardService::resumo_mes()` para somar compras de cartão pelo mês de vencimento (`fatura_mes`), mudando os números históricos de meses anteriores no Dashboard.
- **Consequências:** Opção A preserva todos os números históricos e mantém a separação clara entre competência ("Despesas do mês") e caixa ("Cartão de crédito"). Opção B alinha o KPI de despesas ao fluxo de caixa da fatura, mas altera todo o histórico exibido.
- **Status:** Comportamento **não alterado** aguardando sua decisão ao final.

### 2. [PENDENTE PARA O FINAL] Ações exclusivas do responsável
- Decidir sobre o merge de `feat/revisao-ponta-a-ponta` em `develop` (e futura promoção para `main`).
- Destino do arquivo preservado em `git stash` (`epic-banco-e-documentacao-retrospective.md`).
- Confirmar no `Caddyfile` de produção que `trusted_proxies` não está aberto (verificação preventiva da DEC-006 / RN-51a).
- Quando liberar para produção, reconstruir apenas `fin_app` (`docker compose build fin_app && docker compose up -d --no-deps fin_app`) e, caso alguma migração SQL seja criada, aprovar e fazer backup do `fin_db` antes.
