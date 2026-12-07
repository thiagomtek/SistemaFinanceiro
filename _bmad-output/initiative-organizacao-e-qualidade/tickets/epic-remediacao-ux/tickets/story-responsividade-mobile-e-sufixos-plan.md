---
title: 'Responsividade mobile e sobreposição de .fin-field-suffix'
type: feature
ticket: '1'
created: '2026-12-06'
status: done
baseline_revision: '5b03b5a0bed3c0b876cc07b8cfdc9b308408f964'
route: full
route_source: auto
risk: medium
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
followup_review_recommended: false
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/financeiro.css
  - sistema/index.php
  - sistema/usuarios.php
  - sistema/lancamentos.php
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/assets/js/dashboard.js
  - sistema/perfil.php
  - sistema/login.php
  - sistema/cadastro.php
  - sistema/projecao.php
warnings: []
deferred: []
---

<intent-contract>

## Intent

**Traces:** E06-REQ-01, E06-REQ-02, E06-REQ-11, INV-1, INV-2, INV-3, INV-4, OKR-6

**Problem:** Sufixos multi-palavra em `.fin-field-suffix` (`% do CDI`, `% a.a.`) são sobrepostos pelo texto e placeholder em `projecao.php` porque `erp_design_system.css` fixa `padding-right: 32px !important`. Além disso, em viewports `<= 640px`, faltam wrappers `.table-responsive`, classes fluidas substituindo larguras inline, `flex-wrap` em `.painel > h4`, espaçamento entre botões de notificação, padding lateral em `body.login-page` e reposicionamento dinâmico da legenda dos gráficos de rosca em `dashboard.js`.

**Approach:** Aplicar todas as correções de estilo via `sistema/assets/css/financeiro.css` (classes auxiliares e media query `<= 640px`), ajustar o markup das telas afetadas removendo larguras inline, adicionar listener de `resize` em `sistema/assets/js/dashboard.js` e registrar versão/validação conforme política do projeto.

## Boundaries & Constraints

**Always:** `INV-1` (preservar arquitetura `Caddy -> fin_app -> fin_db` na VM compartilhada), `INV-2` (compatibilidade PHP 7.4+ e MariaDB 10.5), `INV-3` (manter escopo por `perfil_id()`), `INV-4` (suítes `tools/ci/testes_*.php`, `validar_php.sh` e `validar_js_embutido.sh` verdes). Seguir `sistema/documentacao/PADROES_INTERFACE.md`.

**Never:** Nunca alterar `sistema/assets/css/admin_layout.css` nem `sistema/assets/css/erp_design_system.css`. Não alterar regras de negócio em `sistema/servicos/*Service.php`. Não adiantar trabalho dos tickets 6.2 (Categorias, `.modo-leitura`, Cenário microcopy), 6.3 (`.erp-empty-state`, `ERP.btnLoading`, erros) ou 6.4 (tokens `38px`, switches, badges, modais `#0f172a`, paginação `10`).

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
| --- | --- | --- | --- | --- |
| E06-REQ-01 | Sufixo longo em `projecao.php` | `#p-pct` (`% do CDI`) com valor `100` e `#p-cdi` (`% a.a.`) com placeholder `CDI de hoje` | `padding-right` via classe `.fin-field-suffix-lg` impede sobreposição do texto/placeholder pelo `.fin-suffix` | Fallback seguro em `investimentos.php` mantém `32px` para `%` |
| E06-REQ-02 | Tabelas no dashboard e usuários | Viewport `375x812` em `index.php` e `#us-matriz` em `usuarios.php` | `.table-responsive` absorve largura excedente sem overflow horizontal no `body` ou `#modal-usuario` | Sem truncamento destrutivo de colunas |
| E06-REQ-02 | Campos e painéis mobile | Viewport `375x812` em `lancamentos.php`, `cenario.php`/`cenario.js`, `perfil.php`, `login.php`, `cadastro.php` | Busca fluida (`min-width: 0` em mobile), `.painel > h4` com `flex-wrap: wrap`, inputs `#pf-tab` via classe `.pf-input-pct`, botões em `perfil.php` com `gap: 8px`, `body.login-page` com `padding: 16px` | Sem estilos inline fixando larguras |
| E06-REQ-02 | Resize de gráficos rosca | Redimensionamento cruzando `640px` em `index.php` (`dashboard.js`) | `ch-cat` e `ch-rec-cat` alternam `legend.position` entre `bottom` (`< 640px`) e `right` (`>= 640px`) | Ignora atualização se gráfico não existir ou posição não mudar |

</intent-contract>

## Code Map

- `sistema/assets/css/financeiro.css` -- Folha complementar permitida; adicionar `.fin-field-suffix-lg`, `.campo-busca`, `.us-col-perm`, `.pf-input-pct`, `flex-wrap: wrap` em `.painel h4` (L46), `padding: 16px` em `body.login-page` (L85) e ajustes em `@media (max-width: 640px)` (L186-212).
- `sistema/projecao.php` -- Campos `#p-pct` (L10) e `#p-cdi` (L14) com `.fin-field-suffix`; aplicar classe modificadora de espaçamento largo.
- `sistema/index.php` -- Tabelas *Próximos vencimentos* (L93-98) e *Meu desempenho* (L105-124) sem `.table-responsive`.
- `sistema/usuarios.php` -- Tabela `#us-matriz` (L183-190) sem `.table-responsive` e com `<td style="width:200px">` (L186).
- `sistema/lancamentos.php` -- Campo de busca (L223) com `style="flex:1;min-width:180px"` sobrescrevendo o mobile.
- `sistema/assets/js/cenario.js` -- Inputs de `#pf-tab` (L101-102) com `style="width:90px;display:inline-block"`.
- `sistema/perfil.php` -- Botões de notificação (L74-76) sem container flex com `gap`.
- `sistema/assets/js/dashboard.js` -- Inicialização de `ch-cat` (L31-37) e `ch-rec-cat` (L39-45); adicionar listener de `resize` com debounce.
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Registro obrigatório pós-alteração em `sistema/`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/assets/css/financeiro.css` -- Adicionar `.fin-field-suffix.fin-field-suffix-lg > .form-control { padding-right: 76px !important; }` (e `.fin-field-suffix.fin-field-suffix-md > .form-control { padding-right: 58px !important; }` ou usar `76px` com `min-width: 165px` no campo `#p-cdi`), `flex-wrap: wrap` em `.painel h4` (L46), `padding: 16px` em `body.login-page` (L85), `.filtros .campo-busca { flex: 1; min-width: 180px; }` (com `min-width: 0` em `@media (max-width: 640px)`), `.us-col-perm { width: 200px; }` (e `width: auto; min-width: 140px;` em `<= 640px`) e `.pf-input-pct { width: 90px; display: inline-block; }` (e `width: 72px;` em `<= 640px`) -- Centraliza responsividade sem tocar em `admin_layout.css` ou `erp_design_system.css`.
- [x] `sistema/projecao.php` -- Adicionar `fin-field-suffix-lg` em `#p-pct` (L10) e `fin-field-suffix-md` (ou `fin-field-suffix-lg` + `campo-cdi`) em `#p-cdi` (L14) -- Impede sobreposição de `% do CDI` e `% a.a.` sobre valor e placeholder.
- [x] `sistema/index.php` -- Envolver as tabelas de *Próximos vencimentos* (L93-98) e *Meu desempenho* (L105-124) com `<div class="table-responsive">...</div>` -- Elimina overflow horizontal nos painéis do dashboard em `375px`.
- [x] `sistema/usuarios.php` -- Envolver a tabela de `#us-matriz` (L183-190) com `<div class="table-responsive">...</div>` e trocar `style="width:200px"` (L186) por `class="us-col-perm"` -- Garante modal `#modal-usuario` fluido em mobile.
- [x] `sistema/lancamentos.php` -- Trocar `style="flex:1;min-width:180px"` (L223) por `class="campo campo-busca"` -- Permite que a media query mobile aplique `min-width: 0`.
- [x] `sistema/assets/js/cenario.js` -- Substituir `style="width:90px;display:inline-block"` por classe `pf-input-pct` nos inputs de `#pf-tab` (L101-102) -- Remove largura fixa inline no modal de perfil e faixas.
- [x] `sistema/perfil.php` -- Envolver `#btn-notif`, `#btn-notif-teste` e `#btn-notif-off` (L74-76) em `<div class="d-flex flex-wrap gap-2">...</div>` -- Garante espaçamento de `8px` quando botões quebram linha.
- [x] `sistema/assets/js/dashboard.js` -- Adicionar listener `resize` (com debounce de ~150ms) atualizando `options.plugins.legend.position` (`window.innerWidth < 640 ? 'bottom' : 'right'`) em `ch-cat` e `ch-rec-cat` quando houver mudança -- Ajusta legenda dinamicamente ao rotacionar/redimensionar.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão/build, registrar entrada no topo de `config_novidades.php` (hora `America/Sao_Paulo`) e registrar validação executada -- Cumpre política do projeto e `E06-REQ-11`.

**Acceptance Criteria:**
- E06-REQ-01: WHEN `projecao.php` renders `#p-pct` (`% do CDI`) and `#p-cdi` (`% a.a.`), `financeiro.css` shall reserve right padding preventing overlap with input text and placeholder.
- E06-REQ-02: WHEN `index.php`, `usuarios.php`, `lancamentos.php`, `cenario.php`, `perfil.php`, `login.php`, or `cadastro.php` renders at `<= 640px`, the UI shall wrap tables in `.table-responsive`, replace inline widths with CSS classes, wrap `.painel > h4`, add `8px` button gaps, and apply `16px` horizontal padding to `body.login-page`.
- E06-REQ-02: WHEN the viewport crosses `640px` in `index.php`, `dashboard.js` shall update `ch-cat` and `ch-rec-cat` legend position between `bottom` and `right`.
- E06-REQ-11: WHEN Slice 1 edits complete, `validar_php.sh`, `validar_js_embutido.sh`, and `testes_dominio.php` shall exit `0` without errors.

## Implementation Notes

## Plan Change Log

## Review Triage Log

### 2026-12-06 — Review pass
- verdicts: 0 findings — high 0, medium 0, low 0, false 0, maybe-false 0
- findings: none

## Design Notes

- Em `financeiro.css`, usar classes modificadoras (`.fin-field-suffix-lg` com `76px` e `.fin-field-suffix-md` com `58px`) em vez de alterar `.fin-field-suffix` globalmente preserva o padding compacto de `32px` onde o sufixo é apenas `%` (`investimentos.php`, `importar_extrato.php`).
- Em `dashboard.js`, guardar a posição atual (`var posAtual = window.innerWidth < 640 ? 'bottom' : 'right';`) para chamar `chart.update()` apenas quando `novaPos !== posAtual`, evitando re-renderizações desnecessárias durante `resize`.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: `Sintaxe PHP OK.` (exit 0)
- `bash tools/ci/validar_js_embutido.sh` -- expected: `JS embutido OK` (exit 0)
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: `TODOS OS TESTES PASSARAM` (exit 0)
- `bash tools/ci/validar_repositorio.sh` -- expected: `Repositorio OK` (exit 0)

## Auto Run Result

Status: built

- **Summary:** Implementado o Slice 1 da auditoria de UX (`E06-REQ-01`, `E06-REQ-02`, `E06-REQ-11`) com correção de sobreposição de sufixos multi-palavra em `projecao.php`, wrappers `.table-responsive`, substituição de larguras fixas inline por classes responsivas, `flex-wrap: wrap` em `.painel h4`, `gap: 8px` nos botões de notificação em `perfil.php`, `padding: 16px` em `body.login-page` e reposicionamento dinâmico da legenda dos gráficos de rosca em `dashboard.js`, com atualização para `v1.18.27` (`20261206.8`).
- **Files changed:**
  - `sistema/assets/css/financeiro.css` -- Classes `.fin-field-suffix-lg`, `.fin-field-suffix-md`, `.campo-busca`, `.campo-cdi`, `.us-col-perm`, `.pf-input-pct`, `flex-wrap: wrap` em `.painel h4`, `padding: 16px` em `body.login-page` e regras `<= 640px`.
  - `sistema/projecao.php` -- Aplicadas `fin-field-suffix-lg` em `#p-pct` e `campo-cdi` + `fin-field-suffix-md` em `#p-cdi`.
  - `sistema/index.php` -- Tabelas de *Próximos vencimentos* e *Meu desempenho* envolvidas em `.table-responsive`.
  - `sistema/usuarios.php` -- Tabela `#us-matriz` envolvida em `.table-responsive` com `class="us-col-perm"`.
  - `sistema/lancamentos.php` -- Campo de busca migrado para `class="campo campo-busca"`.
  - `sistema/assets/js/cenario.js` -- Inputs de `#pf-tab` migrados para `class="form-control pf-input-pct"`.
  - `sistema/perfil.php` -- Botões de notificação envolvidos em `<div class="d-flex flex-wrap gap-2">`.
  - `sistema/assets/js/dashboard.js` -- Listener `resize` com debounce de 150ms atualizando `legend.position` (`bottom`/`right`) em `ch-cat` e `ch-rec-cat`.
  - `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Release `1.18.27` (`20261206.8`) e registro de validação.
- **Review findings breakdown:** 0 achados no passe `quick` (`patched`: 0 high, 0 medium, 0 low; `deferred`: 0; `rejected`: 0).
- **Follow-up review recommendation:** `false` (`patched`: 0 high, 0 medium, 0 low).
- **Verification performed:**
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -> `Sintaxe PHP OK.` (exit `0`)
  - `bash tools/ci/validar_js_embutido.sh` -> `JS embutido OK (13 bloco(s) em 9 arquivo(s); assets JS validados).` (exit `0`)
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -> `TODOS OS TESTES PASSARAM` (exit `0`)
  - `bash tools/ci/validar_repositorio.sh` -> `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (exit `0`)
- **Residual risks:** Renderização visual em viewport `375x812` e redimensionamento interativo cruzando `640px` em navegador não foram executados neste ambiente CLI sem browser headless.
