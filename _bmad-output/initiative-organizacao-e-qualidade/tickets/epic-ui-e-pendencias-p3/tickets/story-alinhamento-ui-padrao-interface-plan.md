---
title: 'Alinhamento de UI ao padrão de interface'
type: feature
ticket: 1
created: '2026-12-06'
status: built
baseline_revision: '7112219d75b68d4b6c6fb3c9422ea8e33c25f7ec'
route: full
route_source: auto
risk: low
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/contas.php
  - sistema/cartoes.php
  - sistema/categorias.php
  - sistema/investimentos.php
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E04-REQ-01, E04-REQ-02, E04-REQ-03, E04-REQ-04, INV-1, INV-2, INV-3, INV-4, OKR-4

**Problem:** As telas `contas.php`, `cartoes.php`, `categorias.php` e `investimentos.php` (incluindo `inv_painel.js`) ainda não possuem tooltips nos KPIs com descarte seguro no re-render, ordenação dinâmica por coluna, paginação tripartite com limite de segurança em `Todos`, nem os controles `erp-switch`/`erp-checkbox` do design system.

**Approach:** Criar helpers reutilizáveis em `sistema/assets/js/app.js` (tooltips com `tooltip('dispose')`, ordenação client-side com `fa-sort*` e paginação tripartite com teto de 1.000 linhas em `Todos`) e aplicá-los nas quatro telas alvo, convertendo checkboxes crus para `erp-switch` e garantindo escape XSS em atributos e textos dinâmicos.

## Boundaries & Constraints

**Always:**
- `INV-1`: Não alterar infraestrutura/serviços da VM compartilhada.
- `INV-2`: Manter compatibilidade estrita com PHP 7.4+ e MariaDB 10.5.
- `INV-3`: Preservar escopo por `perfil_id()` sem alterar regras de negócio nos serviços.
- `INV-4`: Validar sintaxe PHP (`validar_php.sh`), JS embutido (`validar_js_embutido.sh`) e testes de domínio (`testes_dominio.php`) antes e depois das alterações, atualizando versão, novidades e `VALIDACOES_FUNCIONALIDADES.md`.

**Never:**
- Não alterar os arquivos de tema base `sistema/assets/css/admin_layout.css` nem `sistema/assets/css/erp_design_system.css`.
- Não alterar regras de negócio em `sistema/servicos/*Service.php` nem criar alterações de banco de dados.
- Não implementar itens da Story `4.2` (atalho de despesa, logos/cores de contas, favoritos de descrição, rosca de receitas por categoria e "Meu desempenho").

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E04-REQ-01 | Re-render de KPIs com tooltips | `renderResumo` no `#modal-painel` ou carga inicial nas 4 telas | Chama `$('[data-toggle="tooltip"]').tooltip('dispose')` antes de atualizar DOM e reinicializa tooltips | Ignora graciosamente se jQuery/tooltip não estiver carregado |
| E04-REQ-02 | Ordenação por coluna e paginação tripartite | Clique em `th[data-sort]` ou mudança em seletor `10..100, Todos` | Alterna `asc`/`desc` (`fa-sort-up`/`fa-sort-down`) preservando tipos numérico/data/texto; `Todos` exibe até 1.000 linhas com aviso se exceder | Tabela vazia exibe estado sem erro e paginação oculta/zerada |
| E04-REQ-03 | Controles `erp-switch` / `erp-checkbox` | Renderização de `#modal-transferir`, `#modal-aplicar`, `#modal-resgatar` | Inputs de alternância usam markup `.erp-switch` mantendo `name`, `id`, `value` e estado `checked` originais | Submissão de formulário continua enviando `1` quando marcado |
| E04-REQ-04 | Escape XSS em dados dinâmicos | Dados de API com `<script>`, `"`, `'` em `#pn-lotes` e tooltips | Todos os valores dinâmicos passam por `escapeHtml()` / `Number()` antes de `innerHTML` | Valores `null`/`undefined` tratados sem exibir `"null"` |

</frozen-after-approval>

## Code Map

- `sistema/assets/js/app.js` -- já define `escapeHtml(s)` global (L214-218); adicionar helpers reutilizáveis `inicializarTooltips(escopo)`, `aplicarTabelaInterativa(tabela, opcoes)` (ordenação `fa-sort*` + paginação tripartite com cap 1.000 e aviso).
- `sistema/assets/css/financeiro.css` -- estilos complementares de `.paginacao-tri` (L154-155); adicionar apenas estilos mínimos para cabeçalhos ordenáveis (`th[data-sort]`) sem tocar `admin_layout.css` nem `erp_design_system.css`.
- `sistema/contas.php` -- 2 KPIs em `.kpi-grid` (L98-101, sem `<table>` na tela, listagem em `.grid-cards`); checkbox `#tr-ef` em `#modal-transferir` (L164).
- `sistema/cartoes.php` -- 4 KPIs em `.kpi-grid` (L132-137); tabelas de faturas `t-fat-<id>` (L214-239) e clonagem no `#modal-faturas` (L259-274).
- `sistema/categorias.php` -- 2 tabelas (despesa e receita, L96-113) atualmente sem `<thead>`; sem KPIs nem checkboxes.
- `sistema/investimentos.php` -- 8 KPIs PHP (L104-121); 2 tabelas principais (Carteira e Inativos, L144-173); 3 tabelas no `#modal-painel` (L200-211); checkboxes `#ap-ef` (L252) e `#rs-ef` (L271).
- `sistema/assets/js/inv_painel.js` -- `kpi()` (L18-21), `renderResumo(d)` (L38-49) e `renderMov(d)` (L82-120, `#pn-lotes`, `#pn-proj`, `#pn-movs`); escapar `l.dias` e `l.aliquota_ir` em `#pn-lotes` e tratar `m.obs` nulo.
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- registro obrigatório de versão, novidades (horário de Brasília) e validação.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/assets/js/app.js` e `sistema/assets/css/financeiro.css` -- Criar helpers globais para tooltips (`tooltip('dispose')`), ordenação client-side (`fa-sort*`) e paginação tripartite (`10, 20, 25, 50, 100, Todos` com teto de 1.000 linhas e aviso) -- Evita duplicação de lógica JS entre as telas.
- [x] `sistema/contas.php` -- Adicionar `data-toggle="tooltip"` nos 2 KPIs e converter checkbox `#tr-ef` de `#modal-transferir` para `.erp-switch` -- Alinha KPIs e formulário de transferência sem alterar regras de negócio.
- [x] `sistema/cartoes.php` -- Adicionar `data-toggle="tooltip"` nos 4 KPIs, `<thead>` ordenável e paginação tripartite nas tabelas de faturas (e no `#modal-faturas` quando aplicável) -- Atende tooltips e interação de tabela em cartões.
- [x] `sistema/categorias.php` -- Adicionar `<thead>` com colunas ordenáveis (`fa-sort*`) e paginação tripartite nas tabelas de despesas e receitas -- Padroniza as duas listagens de categorias.
- [x] `sistema/investimentos.php` e `sistema/assets/js/inv_painel.js` -- Adicionar `data-toggle="tooltip"` nos KPIs PHP/JS com `tooltip('dispose')` em `renderResumo`, ordenação e paginação tripartite nas tabelas de carteira/inativos e painel, `.erp-switch` em `#ap-ef`/`#rs-ef`, e escape XSS em `#pn-lotes`/`m.obs` -- Conclui alinhamento e segurança XSS em investimentos.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php` e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão/build, adicionar novidade no topo e registrar evidências após rodar validações -- Cumpre `INV-4` e política de entrega do repositório.

**Acceptance Criteria:**
- E04-REQ-01: WHEN KPI cards render or refresh dynamically in `contas.php`, `cartoes.php`, `investimentos.php`, or `inv_painel.js`, the UI shall attach `data-toggle="tooltip"` explanations and call `$('[data-toggle="tooltip"]').tooltip('dispose')` before re-rendering.
- E04-REQ-02: WHEN users interact with data tables in `cartoes.php`, `categorias.php`, and `investimentos.php`, the UI shall support click-to-sort columns (`fa-sort*`) and tripartite pagination (`10..100, Todos`) with a 1,000-row cap and notice on `Todos`.
- E04-REQ-03: WHEN toggle inputs render in `contas.php` (`#tr-ef`) and `investimentos.php` (`#ap-ef`, `#rs-ef`), the UI shall use `.erp-switch` markup without modifying `admin_layout.css` or `erp_design_system.css`.
- E04-REQ-04: WHEN dynamic API data renders in `inv_painel.js` or tooltips, the frontend shall escape HTML text/attributes via `escapeHtml()`/`Number()` and pass `validar_php.sh` and `validar_js_embutido.sh` with exit code `0`.

## Implementation Notes

Implementação concluída com helpers globais em `sistema/assets/js/app.js`, ajustes de UI nas telas alvo, correções pós-revisão (`resetarOrdenacao` em tabelas clonadas e `data-sort-val` numérico em `inv_painel.js`), e atualização de versão (`1.18.25`), novidades e `VALIDACOES_FUNCIONALIDADES.md`. Validações `validar_php.sh`, `validar_js_embutido.sh` e `testes_dominio.php` passaram com saída `0`.

## Plan Change Log

## Review Triage Log

- Pass 1 (quick): `high=0, medium=1, low=1, false=0, maybe-false=0`
  - `sistema/cartoes.php` (L261-271) / `sistema/assets/js/app.js` (L50-105): **low** | **patch** — `cloneNode(true)` preserva `aria-sort` e ícones `fa-sort-up`/`fa-sort-down` sem `tbl._erpTabelaState`; resetar `aria-sort="none"` e `i.fa` no ramo `if (!state)` de `aplicarTabelaInterativa`.
  - `sistema/assets/js/inv_painel.js` (L99-100): **medium** | **patch** — células de `IOF` e `IR` em `#pn-t-lotes` concatenam a alíquota sem `data-sort-val`, distorcendo a ordenação numérica em `valorCelula()`; adicionar `data-sort-val` com `Number(l.iof || 0)` e `Number(l.ir || 0)`.

## Design Notes

- Em `sistema/contas.php`, a listagem de contas usa cards (`.grid-cards`) e não `<table>`; portanto, ordenação de colunas (`fa-sort*`) e paginação tripartite de tabelas aplicam-se às telas com `<table>` (`cartoes.php`, `categorias.php`, `investimentos.php`), enquanto `contas.php` recebe tooltips nos KPIs e `.erp-switch` no modal de transferência.
- Consolidar ordenação e paginação tripartite em um helper único em `sistema/assets/js/app.js` (ex.: `ERP.tabelaInterativa(el, opts)` / `window.aplicarTabelaInterativa`) em vez de repetir código inline em cada tela PHP, mantendo `validar_js_embutido.sh` limpo e fácil de manter.
- Exemplo de uso do helper em `<table data-tabela-interativa data-pp-inicial="10">`:
  ```html
  <th data-sort="texto">Nome <i class="fa fa-sort"></i></th>
  <th data-sort="numero" class="text-right">Valor <i class="fa fa-sort"></i></th>
  ```

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: saída `0` sem erros de sintaxe PHP 7.4.
- `bash tools/ci/validar_js_embutido.sh` (ou via container com `node` + `php:7.4-cli`) -- expected: saída `0` para JS embutido e `sistema/assets/js/*.js`.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: saída `0` com todos os testes de domínio passando.

**Manual checks (if no CLI):**
- Inspecionar markup gerado e diff para confirmar ausência de alterações em `admin_layout.css` e `erp_design_system.css`, presença de `tooltip('dispose')`, `.erp-switch`, `fa-sort*`, paginação tripartite e escape XSS.
