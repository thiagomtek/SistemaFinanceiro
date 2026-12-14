---
title: 'Seletor de tema (Automático, Claro, Escuro) com preferência salva na conta'
type: feature
ticket: 'story-seletor-de-tema-automatico-claro-escuro-com-preferencia-salv'
created: '2026-12-11'
status: done
baseline_revision: '0c53c45'
route: full
route_source: auto
risk: high
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/documentacao/PADROES_INTERFACE.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E07-REQ-06, E07-REQ-07, E07-REQ-08, E07-REQ-09, E07-REQ-20; INV-1, INV-2, INV-3, INV-4, INV-5; OKR-7

**Problem:** Não existe escolha de tema nem lugar para guardá-la; as histórias 1 e 2 só criaram os tokens de cor.

**Approach:** Coluna `usuarios.tema` (`auto`/`claro`/`escuro`, padrão `auto`), lida/gravada por `TemaService`, endpoint `api_tema.php`, `data-tema` no `<html>` renderizado pelo servidor + script mínimo no `<head>`, seletor em `assets/js/tema.js` (navbar e telas públicas) com cópia em `localStorage`.

## Boundaries & Constraints

**Always:** INV-1 (sem tocar Docker/Caddy; SQL só entregue, não aplicado), INV-2 (PHP 7.4, MariaDB 10.5, SQL idempotente), INV-3 (`usuarios` é global: o `UPDATE` filtra por `id = usuario_id()`), INV-4 (suítes verdes antes e depois), INV-5 (só cor/atributos, nenhuma medida). Código novo deve funcionar com a coluna ausente (deploy do código antes do SQL não quebra login nem páginas): leitura com `try/catch` e padrão `auto`.

**Never:** valores escuros de componentes (histórias 4 e 5); mexer em autenticação/sessão, `manifest.php`, ícones PWA; gravar no banco a partir de telas públicas; `theme-color` diferente de `#0f172a`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E07-REQ-06 | Gravação válida | POST `tema=escuro`, sessão e CSRF ok | 200 `{ok:true,tema:'escuro'}`; só a linha do usuário muda | — |
| E07-REQ-06 | Valor inválido | POST `tema=roxo` | 422, valor guardado intacto | JSON `{erro}` |
| E07-REQ-06 | Sem sessão | POST sem login | 401, nada gravado | — |
| E07-REQ-06 | Sem CSRF / método errado | POST sem token / GET | 403 / 405 | — |
| E07-REQ-08 | Coluna ausente (SQL ainda não aplicado) | leitura | `auto`, página abre | gravação responde 503 com aviso; tema local mantido |
| E07-REQ-07 | Troca ao vivo | clique em `Escuro` | `data-tema` e `color-scheme` mudam, menu fecha, toast "Tema escuro ativado." | — |
| E07-REQ-08 | Falha de rede na gravação | endpoint indisponível | tema local mantido, toast "Não foi possível salvar o tema na sua conta." | não bloqueia |
| E07-REQ-09 | Tela pública | `login.php` sem sessão | segue o SO, seletor compacto, nunca chama a API | — |

</frozen-after-approval>

## Code Map

- `sql/alteracoes/20261211_usuarios_tema.sql` (novo) -- `ADD COLUMN IF NOT EXISTS tema VARCHAR(6) NOT NULL DEFAULT 'auto'`; espelhar em `sql/schema.sql` (tabela `usuarios`, linha 6); `tools/ci/sqlite_schema.php` converte sozinho.
- `sistema/documentacao/ALTERACOES_DE_BANCO.md` (linha na tabela, status "Pendente de aplicação em produção"), `DICIONARIO_DADOS.md` (seção 1.1 `usuarios`).
- `sistema/servicos/TemaService.php` (novo, `require_once` em `bootstrap.php` após `PerfilService`) -- `tema_valido()`, `tema_do_usuario()`, `tema_salvar()`, `tema_atributos_html()`.
- `sistema/api_tema.php` (novo) -- padrão de `api_favoritos.php`/`api_notificacoes.php` (`$API_JSON`, 405, `csrf_exigir()`, `json_out()`); fora de `PAGINA_MODULO` (preferência pessoal, sem permissão de módulo).
- `sistema/servicos/LayoutService.php` -- `<html>` com atributos de tema, script inline no `<head>`, botão/menu do seletor na navbar (antes do sino) e `tema.js` no rodapé; `login.php` e `cadastro.php` -- mesmos atributos/script e seletor compacto (sem sessão: `auto` e `localStorage`).
- `sistema/assets/js/tema.js` (novo) -- aplica, `localStorage` (`finTema`), `matchMedia`, menu `menuitemradio` com teclado, toast via `ERP.toast`, POST só se autenticado (`data-tema-api`).
- `sistema/assets/css/admin_layout.css` / `financeiro.css` -- `color-scheme` por `data-tema` e `prefers-color-scheme`; estilos do seletor só com tokens (gate `validar_cores_css.sh`).
- `tools/ci/testes_dominio.php` (service SQLite), `testes_seguranca.php` / `testes_http.php` (401/403/405/422), `sistema/sw.php` e `offline.html` -- offline lê `localStorage` (script inline mínimo).
- Versão/novidades/validações: `config_versao.php`, `config_novidades.php`, `VALIDACOES_FUNCIONALIDADES.md`.

## Tasks & Acceptance

**Execution:**
- [ ] SQL + schema + docs de banco -- coluna `tema` idempotente
- [ ] `TemaService.php` + `api_tema.php` -- leitura tolerante, gravação validada e escopada ao usuário
- [ ] `LayoutService.php`, `login.php`, `cadastro.php`, `offline.html` -- `data-tema`, script de primeira pintura, `meta theme-color` mantido
- [ ] `tema.js` + CSS -- seletor, teclado, toast, `localStorage`, `color-scheme`
- [ ] Testes (domínio, segurança, http) -- válido, inválido, escopo por usuário, estrutura da API
- [ ] Versão, novidades e validações

**Acceptance Criteria:**
- E07-REQ-06: WHEN o SQL roda duas vezes, THEN a segunda execução não gera erro; valor inválido responde 422, sem sessão 401, e só a linha do usuário muda.
- E07-REQ-07/08: WHEN o usuário escolhe uma opção, THEN a página troca sem recarregar, e o servidor entrega o mesmo `data-tema` ao recarregar.
- E07-REQ-09: WHEN `login.php`/`cadastro.php` renderizam, THEN seguem o SO e nunca chamam `api_tema.php`.
- E07-REQ-20: `validar_php.sh`, `validar_js_embutido.sh`, `validar_cores_css.sh`, `testes_seguranca.php`, `testes_http.php`, `testes_dominio.php` saem com 0.

## Implementation Notes

Implementado conforme o plano. `csrf_exigir()` responde 419 (convenção do projeto), não 403. Verificação manual no navegador pendente.

## Plan Change Log

## Review Triage Log

## Design Notes

- `data-tema-pref` guarda a escolha (`auto|claro|escuro`); `data-tema` guarda o efetivo (`claro|escuro`), resolvido pelo script do `<head>` (servidor renderiza o efetivo só quando a escolha é explícita; em `auto` o CSS cai em `prefers-color-scheme` sem JS). Precedência: escolha explícita > SO > claro.
- Chave `localStorage`: `finTema`. Em páginas autenticadas o valor do servidor vence e sobrescreve a cópia; offline/públicas a cópia vence.
- Nome do endpoint/coluna/serviço (`api_tema.php`, `usuarios.tema`, `TemaService`) é decisão deste plano, conforme a nota da história.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_js_embutido.sh` e `bash tools/ci/validar_cores_css.sh` -- expected: 0
- `php tools/ci/testes_dominio.php`, `testes_seguranca.php`, `testes_http.php` (no mesmo contêiner) -- expected: 0

**Manual checks (if no CLI):**
- Escolher Escuro/Claro/Automático na navbar e no login; recarregar; teclado (Enter/Espaço/setas/Esc); bloquear a rede e escolher Claro (toast de falha).
