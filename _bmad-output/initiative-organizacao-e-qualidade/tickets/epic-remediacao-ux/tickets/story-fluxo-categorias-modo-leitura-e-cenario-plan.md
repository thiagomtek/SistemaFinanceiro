---
title: 'Fluxo de Categorias, permissões em .modo-leitura e microcopy de Cenário'
type: feature
ticket: '2'
created: '2026-12-06'
status: done
baseline_revision: '76ade9d361845fd0058a132b3639db87f253e40e'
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
  - sistema/categorias.php
  - sistema/lancamentos.php
  - sistema/cartoes.php
  - sistema/contas.php
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/importar_extrato.php
  - sistema/importar_fatura.php
  - sistema/login.php
  - sistema/cadastro.php
  - sistema/projecao.php
warnings: []
deferred: []
---

<intent-contract>

## Intent

**Traces:** E06-REQ-03, E06-REQ-04, E06-REQ-05, E06-REQ-11, INV-1, INV-2, INV-3, INV-4, OKR-6

**Problem:** Em `categorias.php`, `+ Nova categoria` no card de *Receitas* abre com `Despesa` selecionada, `pai_id` mistura receitas e despesas, e `th[data-sort="texto"]` quebra a hierarquia pai › filha. Além disso, CTAs de importação, aplicação e perfil ficam visíveis em `.modo-leitura` (`lancamentos.php`, `cartoes.php`, `contas.php`, `cenario.php`), páginas de importação não exibem aviso/bloqueio visual para leitores, `cenario.js` cita `#c-atualizar` para não-admins, `login.php` omite regras de senha no primeiro acesso, telas públicas não travam duplo submit e `projecao.php` tem parágrafos densos.

**Approach:** Ajustar `categorias.php` para pré-selecionar `tipo`, filtrar `pai_id` por tipo e remover ordenação plana da tabela; proteger CTAs com `permissao_pode()` + `.fin-so-edicao` e bloquear visualmente `importar_extrato.php` / `importar_fatura.php` para quem não edita `importacoes`; condicionar a microcopy de `cenario.js` à presença de `#c-atualizar`; adicionar dica de senha em `login.php`, trava de submit em `login.php`/`cadastro.php` e `<details class="info-media">` em `projecao.php`.

## Boundaries & Constraints

**Always:** `INV-1` (preservar publicação `Caddy -> fin_app -> fin_db` na VM compartilhada), `INV-2` (compatibilidade PHP 7.4+ e MariaDB 10.5), `INV-3` (escopo por `perfil_id()`), `INV-4` (suítes `tools/ci/testes_*.php`, `validar_php.sh` e `validar_js_embutido.sh` verdes). Seguir `sistema/documentacao/PADROES_INTERFACE.md`.

**Never:** Nunca alterar `sistema/assets/css/admin_layout.css` nem `sistema/assets/css/erp_design_system.css`. Não alterar regras de autorização backend (`permissao_exigir()`) ou lógica de cálculo em `sistema/servicos/*Service.php`. Não adiantar trabalho dos tickets 6.3 (`.erp-empty-state`, `ERP.btnLoading`, erros) ou 6.4 (tokens `38px`, `.erp-switch`, `.erp-badge`, modais `#0f172a`, paginação `10`).

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
| --- | --- | --- | --- | --- |
| E06-REQ-03 | Nova categoria de Receita | Clique em `+ Nova categoria` no card *Receitas* (`categorias.php`) | Modal abre com `tipo = receita`, `pai_id` lista apenas pais de receita; trocar `tipo` re-filtra e limpa `pai_id` incompatível | `pai_id` resetado para `""` se incompatível |
| E06-REQ-03 | Tabela agrupada em Categorias | Renderização de `categorias.php` | Ordem hierárquica pai › filha preservada sem `th[data-sort]` quebrando agrupamento | Paginação e busca preservadas |
| E06-REQ-04 | CTAs em `.modo-leitura` | Sessão `leitor` em `lancamentos.php`, `cartoes.php`, `contas.php`, `cenario.php` | CTAs *Importar extrato*, *Importar fatura*, *Aplicar em investimento* e *Perfil e faixas* ocultos | Checagem combinada `permissao_pode` + `.fin-so-edicao` |
| E06-REQ-04 | Microcopy em Cenário | Sessão não-admin em `cenario.php` sem leitura do dia ou sem IPCA | `cenario.js` omite *"Clique em Atualizar agora"* quando `#c-atualizar` não existe | Fallback seguro para admin quando `#c-atualizar` existe |
| E06-REQ-05 | Importação sem permissão de edição | Sessão com `importacoes = ver` em `importar_extrato.php` ou `importar_fatura.php` | Exibe `.alert.alert-warning` explícito e desabilita botões/envio de importação | Backend segue bloqueando POST via `auth_check.php` |
| E06-REQ-04 | Login, Cadastro e Projeção | `$primeiroAcesso` em `login.php`; submit em `login.php`/`cadastro.php`; tabela em `projecao.php` | `login.php` exibe regra de senha (`10–72` chars); submit trava botão com spinner; `projecao.php` usa `<details class="info-media">` | `pageshow` restaura botão se usuário voltar |

</intent-contract>

## Code Map

- `sistema/categorias.php` -- Botões `+ Nova categoria` (L89), `th[data-sort]` (L97), `<select name="tipo">` (L128) e `<select name="pai_id">` (L130-132). Reutilizar `categorias_do_perfil()` já ordenada pai › filha.
- `sistema/lancamentos.php` -- CTA *Importar extrato* (L235) sem `permissao_pode('importacoes', 'editar')` / `.fin-so-edicao`.
- `sistema/cartoes.php` -- CTA *Importar fatura* (L143) sem `permissao_pode('importacoes', 'editar')` / `.fin-so-edicao`.
- `sistema/contas.php` -- CTA *Aplicar em investimento* (L115) sem `permissao_pode('investimentos', 'editar')` / `.fin-so-edicao`.
- `sistema/cenario.php` -- CTA *Perfil e faixas* (L26) sem `permissao_pode('projecao', 'editar')` / `.fin-so-edicao`.
- `sistema/assets/js/cenario.js` -- Funções `renderDia` (L145) e `renderPercebida` (L180) citando `Atualizar agora` sem checar `$('c-atualizar')`.
- `sistema/importar_extrato.php` -- Envio (L254-272) e revisão (L326-356) sem aviso/bloqueio UI quando `!permissao_pode('importacoes', 'editar')`.
- `sistema/importar_fatura.php` -- Envio (L144-155) e revisão (L233-284) sem aviso/bloqueio UI quando `!permissao_pode('importacoes', 'editar')`.
- `sistema/login.php` -- Campo `#senha` em `$primeiroAcesso` (L80) e botão submit (L85).
- `sistema/cadastro.php` -- Botão submit (L68).
- `sistema/projecao.php` -- Parágrafo explicativo denso abaixo de `#t-proj` (L52) e `#t-risco-inst` (L63); reutilizar `<details class="info-media">` (L18).
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Registro obrigatório pós-alteração em `sistema/`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/categorias.php` -- Adicionar `data-tipo-padrao="<?= e($tipo) ?>"` mantendo `data-novo` em `+ Nova categoria` (L89); remover `data-sort="texto"` e `<i class="fa fa-sort"></i>` do `<th>` (L97); adicionar `data-tipo="<?= e($p['tipo']) ?>"` nas `<option>` de `pai_id` (L131); adicionar `<script>` para pré-selecionar `tipo` ao clicar em `+ Nova categoria` e filtrar `pai_id` ao abrir modal ou mudar `tipo` -- Resolve `U-1` e `U-2` (`E06-REQ-03`).
- [x] `sistema/lancamentos.php`, `sistema/cartoes.php`, `sistema/contas.php`, `sistema/cenario.php` -- Ocultar com `permissao_pode(..., 'editar')` e classe `fin-so-edicao` os CTAs *Importar extrato* (`lancamentos.php:235`), *Importar fatura* (`cartoes.php:143`), *Aplicar em investimento* (`contas.php:115`) e *Perfil e faixas* (`cenario.php:26`) -- Elimina vazamento de ações em `.modo-leitura` (`E06-REQ-04`).
- [x] `sistema/assets/js/cenario.js` -- Em `renderDia` (L145) e `renderPercebida` (L180), checar `!!$('c-atualizar')` para omitir *"Clique em Atualizar agora"* quando usuário não for admin -- Resolve `U-3` (`E06-REQ-04`).
- [x] `sistema/importar_extrato.php`, `sistema/importar_fatura.php` -- Verificar `$podeImportar = permissao_pode('importacoes', 'editar')`; quando falso, exibir `.alert.alert-warning` com ícone de cadeado e desabilitar botões/controles de envio e confirmação -- Cumpre `E06-REQ-05`.
- [x] `sistema/login.php`, `sistema/cadastro.php`, `sistema/projecao.php` -- Em `login.php`, exibir `<small class="text-muted">` com regras de senha quando `$primeiroAcesso` (`U-4`); em `login.php` e `cadastro.php`, adicionar script anti-duplo submit com spinner e reset em `pageshow` (`U-5`); em `projecao.php`, converter os blocos densos de L52 e L63 para `<details class="info-media">` com lista escaneável (`U-6`) -- Cumpre `E06-REQ-04`.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão/build, registrar entrada no topo de `config_novidades.php` (hora `America/Sao_Paulo`) e registrar validação -- Cumpre política do projeto e `E06-REQ-11`.

**Acceptance Criteria:**
- E06-REQ-03: WHEN `+ Nova categoria` is clicked on `categorias.php` or the table renders, the modal shall preselect the card `tipo`, filter `pai_id` options by `tipo`, and preserve parent-child ordering.
- E06-REQ-04: IF the user holds read-only or non-admin permission, THEN `lancamentos.php`, `cartoes.php`, `contas.php`, `cenario.php`, and `cenario.js` shall hide edit CTAs and omit `#c-atualizar` hints.
- E06-REQ-05: IF a user without `importacoes` edit permission opens `importar_extrato.php` or `importar_fatura.php`, THEN the page shall display an explicit permission warning and disable submission controls.
- E06-REQ-04: WHEN `login.php`, `cadastro.php`, or `projecao.php` renders or submits, the UI shall display password rules on first access, lock submit buttons during POST, and present projection notes inside collapsible `<details class="info-media">`.
- E06-REQ-11: WHEN Slice 2 edits complete, `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php`, and `validar_repositorio.sh` shall exit `0` without errors.

## Implementation Notes

## Plan Change Log

## Review Triage Log

### 2026-12-06 — Review pass
- verdicts: 2 findings — high 0, medium 1, low 1, false 0, maybe-false 0
- findings:
  - `low` `patch` `sistema/importar_fatura.php:313` — Listener `[data-rest]` marcava/desmarcava `.chk-rest` mesmo com `disabled` quando `!$podeImportar`; corrigido com guarda `if (!c.disabled)` antes de atualizar `c.checked`.
  - `medium` `patch` `sistema/login.php:97`, `sistema/cadastro.php:81` — Listener `submit` retornava sem `e.preventDefault()` quando `btn.disabled` já era verdadeiro; corrigido adicionando `e.preventDefault();` em ambos os arquivos.

## Design Notes

- Em `categorias.php`, manter `data-novo` em `+ Nova categoria` preserva a ocultação automática por `.modo-leitura [data-novo]` em `financeiro.css`; o listener local usa `setTimeout(..., 0)` após o clique para aplicar `data-tipo-padrao` depois do `limparModal()` de `app.js`.
- Para `U-2`, remover `data-sort="texto"` do `<th>` em `categorias.php` é preferível a ordenação customizada porque `categorias_do_perfil()` já retorna os registros agrupados por pai › filha, e ordenação descendente em texto plano ainda inverteria pai e filhos.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: `Sintaxe PHP OK.` (exit 0)
- `bash tools/ci/validar_js_embutido.sh` -- expected: `JS embutido OK` (exit 0)
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: `TODOS OS TESTES PASSARAM` (exit 0)
- `bash tools/ci/validar_repositorio.sh` -- expected: `Repositorio OK` (exit 0)

**Manual checks (if no CLI):**
- Testar criação de subcategoria de receita em `categorias.php`, acesso com usuário `leitor` nas telas alteradas e renderização de `cenario.php` com usuário não-admin.

## Auto Run Result

Status: built

- **Summary:** Implementado o Slice 2 da auditoria de UX (`E06-REQ-03`, `E06-REQ-04`, `E06-REQ-05`, `E06-REQ-11`) com pré-seleção de `tipo`, filtro de `pai_id` e preservação da hierarquia pai › filha em `categorias.php`, ocultação de CTAs em `.modo-leitura` (`lancamentos.php`, `cartoes.php`, `contas.php`, `cenario.php`), aviso/bloqueio visual em `importar_extrato.php` e `importar_fatura.php`, microcopy condicional em `cenario.js`, regras de senha em `login.php`, trava anti-duplo submit em `login.php`/`cadastro.php` e notas escaneáveis em `<details class="info-media">` em `projecao.php`, com release `v1.18.28` (`20261206.9`).
- **Files changed:**
  - `sistema/categorias.php` -- Pré-seleção de `tipo` via `data-tipo-padrao`, filtro dinâmico de `pai_id` por `data-tipo` e remoção de `th[data-sort="texto"]` para preservar agrupamento pai › filha.
  - `sistema/lancamentos.php`, `sistema/cartoes.php`, `sistema/contas.php`, `sistema/cenario.php` -- CTAs protegidos com `permissao_pode(..., 'editar')` e `.fin-so-edicao`.
  - `sistema/assets/js/cenario.js` -- Instrução *"Clique em Atualizar agora"* condicionada à existência de `#c-atualizar`.
  - `sistema/importar_extrato.php`, `sistema/importar_fatura.php` -- Alerta de modo leitura e desabilitação de controles quando `!permissao_pode('importacoes', 'editar')` (incluindo guarda `!c.disabled` em `[data-rest]`).
  - `sistema/login.php`, `sistema/cadastro.php` -- Dica de senha no primeiro acesso (`login.php`) e script anti-duplo submit com `e.preventDefault()` e restauração em `pageshow`.
  - `sistema/projecao.php` -- Notas densas convertidas para `<details class="info-media">` com listas escaneáveis.
  - `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Release `1.18.28` (`20261206.9`) e registro de validação.
- **Review findings breakdown:** 2 achados no passe `quick` (`patched`: 0 high, 1 medium, 1 low; `deferred`: 0; `rejected`: 0).
- **Follow-up review recommendation:** `false` (`patched`: 0 high, 1 medium, 1 low).
- **Verification performed:**
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -> `Sintaxe PHP OK.` (exit `0`)
  - `bash tools/ci/validar_js_embutido.sh` -> `JS embutido OK (16 bloco(s) em 12 arquivo(s); assets JS validados).` (exit `0`)
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -> `TODOS OS TESTES PASSARAM` (exit `0`)
  - `bash tools/ci/validar_repositorio.sh` -> `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (exit `0`)
- **Residual risks:** Testes interativos em navegador (criação de subcategoria de receita em `categorias.php`, sessão `leitor` nas telas alteradas e `cenario.php` com não-admin) não foram executados neste ambiente CLI sem browser headless.
