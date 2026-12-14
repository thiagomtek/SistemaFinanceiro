---
id: 3
type: story
title: "Seletor de tema (Automático, Claro, Escuro) com preferência salva na conta"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-06", "E07-REQ-07", "E07-REQ-08", "E07-REQ-09", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html
  - sql/schema.sql
  - sistema/documentacao/ALTERACOES_DE_BANCO.md
  - sistema/documentacao/DICIONARIO_DADOS.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/servicos/LayoutService.php
  - sistema/servicos/PerfilService.php
  - sistema/header.php
  - sistema/footer.php
  - sistema/auth_check.php
  - sistema/login.php
  - sistema/cadastro.php
  - sistema/sw.php
  - sistema/manifest.php
  - sistema/assets/js/app.js
  - tools/ci/sqlite_schema.php
  - tools/ci/testes_seguranca.php
after: [2]
refined: true
hitl: true
risk: high
---

# Seletor de tema (Automático, Claro, Escuro) com preferência salva na conta

## Description

Executa o **Slice 6** da auditoria v1.1.0: o usuário escolhe o tema na navbar ou nas telas públicas, a troca vale na hora e a escolha fica gravada na conta, disponível em qualquer dispositivo e sem flash na primeira pintura. `hitl`: uma pessoa faz o backup e aplica o SQL em produção (`AGENTS.md`).

## Requirements

- **E07-REQ-06 — Coluna e SQL:** WHEN the story finishes, `sql/alteracoes/` shall hold an idempotent MariaDB 10.5 script adding a theme column to `usuarios` with values `auto`, `claro`, `escuro` and default `auto`.
- **E07-REQ-06 — Espelho e registro:** WHEN the script exists, `sql/schema.sql`, `ALTERACOES_DE_BANCO.md` and `DICIONARIO_DADOS.md` shall describe the new column.
- **E07-REQ-06 — Gravação autenticada:** WHEN an authenticated user posts a theme choice, a new `api_*.php` endpoint shall check authentication, method and CSRF, and store it through a `*Service`.
- **E07-REQ-06 — Valor inválido:** IF the posted value is not `auto`, `claro` or `escuro`, THEN the endpoint shall answer `422` and keep the stored value.
- **E07-REQ-06 — Sem sessão:** IF the request has no valid session, THEN the endpoint shall answer `401` without writing.
- **E07-REQ-06 — Só o próprio usuário:** WHEN the endpoint stores a choice, it shall update only the row of the authenticated user.
- **E07-REQ-07 — Seletor na navbar:** WHEN an authenticated page renders, the navbar shall show a theme button opening three exclusive options, `Automático`, `Claro` and `Escuro`, with the active one marked.
- **E07-REQ-07 — Troca ao vivo:** WHEN the user picks an option, the page shall apply it without reloading, close the menu and show the toast "Tema escuro ativado." or its equivalent.
- **E07-REQ-07 — Precedência:** WHEN the choice is `auto`, the page shall follow the operating-system theme; WHEN explicit, it shall override the system.
- **E07-REQ-07 — Meta do navegador:** WHEN the theme changes, the page shall update `color-scheme` and keep `meta theme-color` at `#0f172a`.
- **E07-REQ-07 — Mobile:** WHEN the viewport is `<= 640px`, the selector shall sit inside the user menu.
- **E07-REQ-07 — Teclado e nome acessível:** WHEN the user operates the selector by keyboard, Enter or Space shall open it, arrows shall move, Esc shall close it, and its name shall read "Tema: <estado atual>".
- **E07-REQ-08 — Sem flash:** WHEN an authenticated page loads, the server shall render `data-tema` on `<html>` from the stored choice, and an inline head script shall resolve `auto` before first paint.
- **E07-REQ-08 — Cópia local e offline:** WHEN the choice changes or the page loads, the page shall keep a copy in `localStorage`, and the offline PWA shall use it.
- **E07-REQ-08 — Falha de gravação:** IF saving the choice fails, THEN the page shall keep the theme locally and show "Não foi possível salvar o tema na sua conta." without blocking.
- **E07-REQ-08 — Sem JavaScript:** IF JavaScript is off, THEN the page shall follow `prefers-color-scheme` through CSS.
- **E07-REQ-09 — Telas públicas:** WHEN `login.php` or `cadastro.php` render, they shall follow the operating-system theme, offer the compact selector and keep the choice only in `localStorage`.
- **E07-REQ-09 — Sem gravação sem login:** IF the user is not authenticated, THEN the selector shall not call the endpoint.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, `testes_seguranca.php`, `testes_http.php` and `testes_dominio.php`, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1`, `INV-2` (SQL idempotente em MariaDB 10.5), `INV-3` (`usuarios` é tabela global; a gravação filtra pelo id do usuário autenticado), `INV-4`, `INV-5`.
- Must not change: regras de autenticação e sessão; nenhuma cor escura ainda (histórias 4 e 5); `manifest.php` e ícones PWA.
- Passo humano: backup e aplicação do SQL em produção são feitos por uma pessoa antes do deploy; a história só entrega o script e o registro.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-06 | Rodar o SQL duas vezes em MariaDB 10.5 | Sem erro na segunda vez; coluna com padrão `auto` | Job MariaDB do CI e teste manual |
| E07-REQ-06 | `POST` com `escuro`, sem CSRF, valor inválido, sem sessão | `403`, `422`, `401`; valor intacto | `testes_seguranca.php` e `testes_http.php` |
| E07-REQ-06 | `POST` válido como usuário A | Só a linha de A muda | Teste de domínio (SQLite) |
| E07-REQ-07 | Escolher `Escuro` e `Claro` na navbar | Tela troca sem recarregar; toast; item ativo marcado | Teste manual no navegador |
| E07-REQ-07 | Teclado no seletor | Enter/Espaço abrem, setas navegam, Esc fecha | Teste manual só com teclado |
| E07-REQ-08 | Recarregar com tema escuro salvo e abrir em outro navegador logado | Tema mantido, sem flash branco | Teste manual com throttling de CPU |
| E07-REQ-08 | Endpoint indisponível | Toast de falha; tema local mantido | Teste manual bloqueando a rede |
| E07-REQ-08 | PWA offline e JS desligado | Tema vem de `localStorage`; sem JS segue o sistema | Teste manual |
| E07-REQ-09 | `login.php` com sistema escuro | Segue o sistema; seletor funciona sem chamar a API | Teste manual e aba de rede |
| E07-REQ-20 | Suítes e validadores | Saída `0` | CLI Docker `php:7.4-cli` |

Verify: Logado, escolher `Escuro`, recarregar e abrir a conta em outro navegador: tema mantido sem flash; derrubar a rede e escolher `Claro`: toast de falha e tema trocado só neste navegador.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 6)
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#information-architecture
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#component-patterns
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#state-patterns
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#accessibility-floor
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html
- standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md

## Notes

- Assumption: A leitura da preferência fica em um `*Service` existente de usuário/perfil e a gravação em endpoint novo `api_tema.php` (nome a confirmar no plano), seguindo o padrão `$API_JSON`, `401`, `403`, `405`, CSRF e `json_out()`.
- Assumption: O seletor ainda não muda cores até a história 4; a troca é verificável pelo atributo `data-tema`, `color-scheme` e toast.
- Risco `high`: altera schema de tabela de autenticação, o `<head>` de todas as telas e as páginas públicas. Checagem além dos critérios: rodar a migração contra uma cópia do `schema.sql` em MariaDB 10.5 e conferir que `login.php` e o PWA offline continuam abrindo com a coluna ausente (deploy do código antes do SQL não pode quebrar o login).
- `hitl`: backup do banco e aplicação do SQL em produção são passos de uma pessoa (`AGENTS.md`); `plan_checkpoint` ativo para revisar o plano antes de editar.
