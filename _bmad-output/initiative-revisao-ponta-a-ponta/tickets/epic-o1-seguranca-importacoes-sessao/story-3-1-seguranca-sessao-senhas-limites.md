---
id: "3.1"
epic: "epic-o1-seguranca-importacoes-sessao"
title: "Segurança de sessão, política de senhas, cota IA anti-DoS, aprovação estrita e XSS em flash()"
status: "ready"
severity: "alto"
wave: "Onda 1"
---

# Story 3.1 — Segurança de sessão, política de senhas, cota IA anti-DoS, aprovação estrita e XSS em `flash()`

## Origem
- Onda 0 — Segurança/Banco/Infra Achados 1 (`alto`), 2 (`alto`), 3 (`médio`), 4 (`médio`), 5 (`médio`), 9 (`médio`), 11 (`baixo`) e DEC-005.

## Escopo
1. **Anti-DoS na cota global de IA (`LimiteService.php`, Achado 2 — Alto):**
   - Em `ia_cota_consumir()`: verificar/consumir a cota individual do usuário (`ia:u:<uid>:<dia>`, quando não for `sistema_admin`) **antes** de incrementar a cota global (`ia:global:<dia>`), impedindo que um usuário comum esgote a cota de todo o sistema após atingir seu próprio limite.
2. **Invalidação de sessões ativas ao trocar/redefinir senha e unificação de política de senha (`PermissaoService.php`, `auth_check.php`, `login.php`, Achado 1 — Alto + DEC-005):**
   - Sem precisar alterar schema de banco (`sql/schema.sql`): derivar uma impressão curta (`sessao_token_senha($senha_hash) = substr(hash('sha256', $senha_hash), 0, 16)`) guardada em `$_SESSION['senha_sig']` no login e atualizada na troca da própria senha (junto com `session_regenerate_id(true)`). Em `auth_check.php`, validar `SELECT ativo, aprovacao, senha_hash FROM usuarios WHERE id = ?` e encerrar a sessão se `ativo != 1`, `aprovacao !== 'aprovado'` ou se `$_SESSION['senha_sig']` divergir da assinatura atual de `senha_hash`!
   - Em `perfil_trocar_senha()`: aplicar `cadastro_senha_valida($nova, (string) $u['nome'], (string) $u['email'])` (DEC-005), impedindo rebaixamento para senhas fracas de 8 caracteres.
3. **Restauração de `session_save_path` em `sessao_configurar(false)` e `X-Forwarded-Proto` normalizado (`bootstrap.php`, `docker/php.ini`, Achados 3 e 4):**
   - Guardar o `session_save_path()` padrão original em constante/estática antes de alterá-lo para `UPLOAD_DIR . '/.sessoes'`, e restaurá-lo quando `$longa === false` (evitando deslogar imediatamente ao desmarcar "Manter conectado" quando havia cookie `FINMANTER`).
   - Normalizar `HTTP_X_FORWARDED_PROTO` com `trim(strtolower(explode(',', ...)[0])) === 'https'`.
   - Declarar explicitamente `session.use_only_cookies = 1` em `docker/php.ini`.
4. **Rate limit contra enumeração de e-mails em `perfil_salvar_dados()` (`PermissaoService.php`, Achado 5):**
   - Aplicar `limite_consumir('perfil:email:' . $uid, 10, 3600)` quando o e-mail submetido diferir do atual.
5. **`JSON_HEX_TAG` em `flash()` (`LayoutService.php:139`, Achado 9):**
   - Usar `JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` no `json_encode($flash['msg'], ...)` dentro da tag `<script>`.
6. **`aprovacao = 'aprovado'` em `auth_check.php` e `PushService::push_notificar_pendentes()` (Achado 11).**

## Critérios de Aceite
- [ ] Testes que falham antes da correção em `tools/ci/testes_seguranca.php` e `tools/ci/testes_usuarios.php` (incluindo `E_ALL`).
- [ ] 15/15 suítes PHP 7.4, `validar_php.sh` e `validar_js_embutido.sh` verdes.
- [ ] Revisão independente sem achados críticos/altos.
