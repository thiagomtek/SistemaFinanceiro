---
id: "5.2"
epic: "epic-o3-demais-achados-endurecimento"
title: "Resiliência de notificações/cron/push, HTTP 405 em APIs GET, logout seguro e endurecimento Apache"
status: "ready"
severity: "médio"
wave: "Onda 3"
---

# Story 5.2 — Resiliência de notificações/cron/push, HTTP 405 em APIs, logout seguro e endurecimento Apache

## Origem
- Onda 0 — Segurança/Banco/Infra Achados 6 (`médio`), 7 (`médio`), 12 (`baixo`), 13 (`baixo`) e 15 (`baixo`).

## Escopo
1. **Resiliência de `NotificacaoService.php` e `PushService.php` (Achados 6, 7 e 15):**
   - `notificacoes_sincronizar_itens()`: tratar colisão concorrente na `UNIQUE KEY uq_notif (usuario_id, chave)` (capturando `PDOException` SQLSTATE `23000` sem abortar o loop).
   - `push_notificar_pendentes()`: isolar cada usuário em `try/catch (Throwable $e)` com log de erro, para que falha em um usuário nunca aborte o envio aos demais no `cron_notificacoes.php`.
   - `push_registrar()`: limitar a no máximo 10 assinaturas ativas por `usuario_id` (removendo a mais antiga se passar ou recusando) e aplicar rate limit em `api_push.php` para `assinar`.
   - Restringir `PUSH_HOSTS_PERMITIDOS` de `googleapis.com` genérico para `fcm.googleapis.com` e `android.googleapis.com` (além dos hosts Mozilla/Apple/Windows).
2. **Validação de método HTTP 405 nos endpoints `api_*.php` e `permissao_exigir_pagina()` (Achado 13):**
   - Endpoints somente leitura (`api_cenario.php`, `api_projecao.php`, `api_projecao_risco.php`, `api_investimento_painel.php`, `api_resgate_previa.php`): exigir `GET` (retornando `405` JSON para outros métodos).
   - `api_notificacoes.php` e `api_push.php`: aceitar apenas `GET` e `POST` (`405` para demais) e aplicar rate limit em `?forcar=1` de `api_notificacoes.php`.
   - `permissao_exigir_pagina()`: considerar escrita `in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)`.
3. **Logout seguro (`logout.php` e `LayoutService.php`, Achado 12):**
   - Em `LayoutService.php`, transformar o botão "Sair" em formulário `POST` com `csrf_field()` (visualmente idêntico no dropdown do usuário).
   - Em `logout.php`, exigir `POST` + `csrf_exigir()` (redirecionando para `index.php` em `GET`) e expirar explicitamente o cookie `FINSESSID` além de `FINMANTER`.
4. **Apache (`docker/apache-financeiro.conf`, Achado 15):**
   - Bloquear acesso web a `sistema/certs/` e arquivos `*.pem`.

## Critérios de Aceite
- [ ] Testes em `tools/ci/testes_seguranca.php` e `tools/ci/testes_push.php` que falham antes da correção.
- [ ] 15/15 suítes PHP 7.4 sob `E_ALL` + `validar_php.sh` + `validar_js_embutido.sh` + `validar_repositorio.sh` verdes.
- [ ] Revisão independente sem achados críticos/altos.
