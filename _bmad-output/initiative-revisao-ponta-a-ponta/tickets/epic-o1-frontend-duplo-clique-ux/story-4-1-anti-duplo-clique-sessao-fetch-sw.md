---
id: "4.1"
epic: "epic-o1-frontend-duplo-clique-ux"
title: "Proteção anti-duplo clique global/ERP.confirm, wrapper fetch 401/419, validação URL de notificações e SW dinâmico"
status: "done"
severity: "crítico"
wave: "Onda 1"
---

# Story 4.1 — Proteção anti-duplo clique, tratamento de sessão expirada em `fetch`, validação de URL de notificações e Service Worker dinâmico

## Origem
- Onda 0 — Frontend/UX Achado 1 (`crítico`), Achado 2 (`alto`), Achado 3 (`alto`), Achado 8 / DEC-004 (`bug confirmado`).

## Escopo
1. **Proteção anti-duplo clique global em formulários `POST` e `ERP.confirm` (Achado 1 — Crítico):**
   - `sistema/assets/js/erp_dialogs.js`: em `ERP.confirm`, proteger `btn.onclick` com flag de guarda (`confirmado = true`) e desabilitar `#erpConfirmBtnAction` imediatamente no primeiro clique para impedir execução dupla de `onConfirm()`.
   - `sistema/assets/js/app.js`: adicionar listener global em `submit` de formulários `method="post"` (em fase de bubble, após validações locais que chamam `preventDefault()`): impedir reenvio enquanto `form.dataset.enviando === '1'`, marcar `form.dataset.enviando = '1'` e acionar `ERP.btnLoading(submitter, true)` (com fallback de `disabled = true`) no botão acionador / botões `type="submit"` do formulário. Em `pageshow` (bfcache), limpar `dataset.enviando` e restaurar botões.
   - `sistema/assets/js/cenario.js`: desabilitar `#pf-salvar` com `ERP.btnLoading` durante o `fetch` de `api_cenario_perfil.php` e restaurar no `finally`.
2. **Wrapper centralizado `window.finFetchJson` tratando sessão expirada (`401`/`419`/HTML de login) (Achado 2 — Alto):**
   - Em `sistema/assets/js/app.js`, criar `window.finFetchJson(url, opts)` que verifica `r.status === 401` (avisa sessão expirada via `ERP.toast` e redireciona para `login.php`), `r.status === 419` (avisa CSRF expirado e orienta/recarrega a página) e verifica `Content-Type` JSON antes de `r.json()` (evitando `SyntaxError` em HTML de redirect).
   - Adotar `finFetchJson` em `app.js` (notificações e push), `projecao.js`, `cenario.js`, `inv_painel.js` e `investimentos.php` (prévia de resgate).
3. **Validação de esquema `http(s)` / caminho `/sistema/` em `n.url` das notificações e unificação de `escapeHtml` (Achado 3 — Alto):**
   - Remover `esc()` duplicado em `app.js` usando `escapeHtml()` canônico.
   - Validar `n.url` antes de renderizar `href` e antes de atribuir `window.location.href` (permitindo apenas URLs relativas/mesma origem sob `/sistema/` ou `http(s):`, caindo em `'#'` caso contrário) e forçar `Number(n.id)`.
4. **Remoção da URL hardcoded Tailscale no Service Worker (DEC-004):**
   - Em `sistema/assets/js/app.js` e `sistema/sw.php`, substituir `https://servidor.tail074692.ts.net:8453` por `location.origin` / `self.location.origin`, preservando integralmente o isolamento por origem completa (protocolo + host + porta) e escopo `/sistema/`.

## Critérios de Aceite
- [ ] Teste automatizado (JS/Node ou PHP estático/estrutural) que falha antes da correção cobrindo: ausência de URL hardcoded Tailscale, validação de `javascript:` em URL de notificação, guarda anti-duplo clique em `ERP.confirm` e `submit`, e presença/uso de `finFetchJson` com tratamento 401/419.
- [ ] `validar_js_embutido.sh`, `validar_php.sh`, `validar_repositorio.sh` e todas as 15 suítes `tools/ci/testes_*.php` 100% verdes.
- [ ] Revisão independente sem achados críticos/altos.
