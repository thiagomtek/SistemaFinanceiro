---
id: "6.1"
epic: "epic-o4-validacao-modulo-a-modulo"
title: "Corrigir constante indefinida SESSAO_COOKIE_MANTER em logout.php e header Allow em api_cenario_perfil.php"
status: "done"
severity: "alto"
wave: "Onda 4"
---

# Story 6.1 — Corrigir expiração do cookie `FINMANTER` em `logout.php` e `Allow: POST` em `api_cenario_perfil.php`

## Origem
- Onda 4 — Validação HTTP ao vivo em `fin_app_dev` (`http://127.0.0.1:8098`):
  - Log Apache capturou `PHP Warning: Use of undefined constant SESSAO_COOKIE_MANTER - assumed 'SESSAO_COOKIE_MANTER' in /var/www/html/sistema/logout.php on line 22`. Com isso, o cookie `FINMANTER` não era expirado no logout.
  - `GET /sistema/api_cenario_perfil.php` retornou `405` sem o header `Allow: POST` (RFC 9110 §15.5.6).

## Escopo
1. `sistema/logout.php`: substituir `SESSAO_COOKIE_MANTER` por `'FINMANTER'` (alinhado a `sistema/bootstrap.php:63`).
2. `sistema/api_cenario_perfil.php`: enviar `header('Allow: POST');` antes de `json_out(..., 405)`.
3. `tools/ci/testes_seguranca.php`: adicionar testes que falham antes da correção (verificando `'FINMANTER'` em `logout.php`, ausência de `SESSAO_COOKIE_MANTER`, e `Allow: POST` em `api_cenario_perfil.php`).
