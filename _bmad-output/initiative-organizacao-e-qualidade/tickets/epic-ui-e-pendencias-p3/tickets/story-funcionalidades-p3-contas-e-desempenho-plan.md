---
title: 'Entrega das 5 funcionalidades P3 (contas, favoritos e desempenho)'
type: feature
ticket: 2
created: '2026-12-06'
status: built
baseline_revision: '5dfb18663ad2310f14181224e1821598eb7f6014'
route: full
route_source: auto
risk: medium
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
context:
  - README.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/index.php
  - sistema/contas.php
  - sistema/lancamentos.php
  - sql/schema.sql
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E04-REQ-05, E04-REQ-06, E04-REQ-07, INV-1, INV-2, INV-3, INV-4, OKR-4

**Problem:** As cinco pendências P3 do `README.md` ainda não existem no sistema: contas não possuem cor/ícone customizável nem atalho direto para adicionar despesa, o modal de lançamentos não oferece favoritos de descrição reutilizáveis, e o dashboard carece do gráfico de rosca de receitas por categoria e do painel "Meu desempenho".

**Approach:** Estender `contas` (colunas `cor` e `icone`) e criar a tabela `descricoes_favoritas` com SQL idempotente MariaDB 10.5, centralizar as novas regras e agregações em `CadastroService.php` e `DashboardService.php` escopadas por `perfil_id()`, expor `api_favoritos.php` sob `PermissaoService`, e atualizar `contas.php`, `lancamentos.php`/`lancamentos.js` e `index.php`/`dashboard.js` seguindo `PADROES_INTERFACE.md`.

## Boundaries & Constraints

**Always:**
- `INV-1`: Não alterar infraestrutura, contêineres ou serviços da VM compartilhada.
- `INV-2`: Manter compatibilidade estrita com PHP 7.4+ e MariaDB 10.5 (e conversor `tools/ci/sqlite_schema.php`).
- `INV-3`: Escopar todas as consultas, gravações e validações por `perfil_id()`, respeitando `PermissaoService` (`PAGINA_MODULO`) e `.modo-leitura`.
- `INV-4`: Garantir `validar_php.sh`, `validar_js_embutido.sh` e todas as suítes `tools/ci/testes_*.php` afetadas verdes antes e depois, além de atualizar `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md`.

**Never:**
- Não alterar regras existentes de cálculo de saldo/fatura em `CadastroService.php` (`saldos_por_conta`, `saldos_previstos_por_conta`), `LancamentoService.php` ou `DashboardService.php` (`resumo_mes`, `despesas_por_categoria`).
- Não modificar `sistema/assets/css/admin_layout.css` nem `sistema/assets/css/erp_design_system.css`.
- Não reutilizar `lancamentos.ignorar` nem aceitar ícones/cores arbitrários sem whitelist/validação `#RRGGBB`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E04-REQ-05 | Conta com cor e ícone personalizados | `POST` em `contas.php` com `cor=#0ea5e9` e `icone=fa-wallet` | Persiste `cor` e `icone` na conta do `perfil_id()` e exibe nos cards de `contas.php` e `index.php` | Cor fora de `#RRGGBB` ou ícone fora da whitelist assume padrão (`#2563eb`, `fa-university`) |
| E04-REQ-05 | Atalho "Adicionar despesa" na conta | Clique no atalho do card da conta `id=7` | Abre `lancamentos.php?novo=1&tipo=despesa&conta_id=7` com modal `#modal-lanc` pré-selecionado | Usuário em `modo-leitura` não vê o botão de criação |
| E04-REQ-05 | Favoritos de descrição isolados por perfil | `POST`/`DELETE` em `api_favoritos.php` com CSRF válido | Salva/lista/aplica/exclui favorito no `perfil_id()` atual sem vazar para outro perfil | Método inválido retorna `405`; sem CSRF retorna `403`; perfil sem acesso retorna `403` |
| E04-REQ-06 | Rosca de receitas por categoria | `index.php` com receitas em múltiplas categorias no mês `$mes` | Renderiza `<canvas id="ch-rec-cat">` em `pt-BR`, destruindo instância prévia do Chart.js | Sem receitas no mês exibe mensagem de estado vazio sem erro JS |
| E04-REQ-06 | Painel "Meu desempenho" | `meu_desempenho($mes)` chamado com receitas/despesas do mês e anterior | Retorna taxa de poupança, resultado e variações vs mês anterior escopados por `perfil_id()` | `$ym` inválido ou mês anterior zerado retorna `0`/indicador neutro sem divisão por zero |
| E04-REQ-07 | Migração SQL idempotente | Execução dupla de `sql/alteracoes/20261206_03_contas_estilo_e_favoritos.sql` em MariaDB 10.5 | Primeira e segunda execuções concluem sem erro; `sql/schema.sql` e docs sincronizados | `sqlite_schema.php` converte `sql/schema.sql` sem erro nos testes |

</frozen-after-approval>

## Code Map

- `sql/alteracoes/20261206_03_contas_estilo_e_favoritos.sql` e `sql/schema.sql` -- `contas` (L54–63) recebe `cor` e `icone`; criar tabela `descricoes_favoritas` (`perfil_id`, `tipo`, `descricao`, `categoria_id`, `conta_id`, `valor`) compatível com MariaDB 10.5 e `tools/ci/sqlite_schema.php`.
- `sistema/documentacao/ALTERACOES_DE_BANCO.md` e `sistema/documentacao/DICIONARIO_DADOS.md` -- registrar nova migração e documentar novas colunas/tabela.
- `sistema/servicos/CadastroService.php` -- reutilizar `contas_do_perfil()` (L6–9) e `pertence_ao_perfil()` (L42–51); adicionar constantes `CONTA_ICONES` / `conta_normalizar_estilo()` e CRUD `favoritos_do_perfil()`, `favorito_salvar()`, `favorito_excluir()` escopados por `perfil_id()`.
- `sistema/servicos/PermissaoService.php` -- registrar `'api_favoritos.php' => 'lancamentos'` em `PAGINA_MODULO` (L24–31).
- `sistema/api_favoritos.php` -- novo endpoint JSON (`$API_JSON = true`, `auth_check.php`, `csrf_exigir()` em `POST`/`DELETE`, `json_out()`) para listar, salvar e excluir favoritos de descrição.
- `sistema/contas.php` -- handler `acao=salvar` (L11–32), cards em `.grid-cards` (L123–146) com cor/ícone da conta e botão atalho "Adicionar despesa" (`lancamentos.php?novo=1&tipo=despesa&conta_id=ID` oculto em `.modo-leitura`), e campos `cor`/`icone` no `#modal-conta` (L215–226).
- `sistema/lancamentos.php` e `sistema/assets/js/lancamentos.js` -- no `#modal-lanc` (L367–377), adicionar seletor/botão `♥` para aplicar ou salvar favorito via `finFetchJson('api_favoritos.php', ...)`; em `lancamentos.js` (L75–82), ler `?novo=1&tipo=...&conta_id=...` da URL ao abrir o modal.
- `sistema/servicos/DashboardService.php` -- espelhar `despesas_por_categoria()` (L30–46) para criar `receitas_por_categoria(string $ym)` e adicionar `meu_desempenho(string $ym)` usando `resumo_mes()`.
- `sistema/index.php` e `sistema/assets/js/dashboard.js` -- exibir `cor`/`icone` no painel `Saldo por conta` (L99–105), adicionar painel `Receitas por categoria` (`ch-rec-cat`) e `Meu desempenho`, e em `dashboard.js` (L1–40) armazenar instâncias Chart.js por ID e chamar `.destroy()` antes de recriar.
- `tools/ci/testes_dominio.php` (e/ou `tools/ci/testes_p3.php`) -- cobrir estilo de contas, favoritos por `perfil_id()`, `receitas_por_categoria()` e `meu_desempenho()`.
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- incrementar versão/build, registrar novidade em horário de Brasília e registrar evidências de validação.

## Tasks & Acceptance

**Execution:**
- [x] `sql/alteracoes/20261206_03_contas_estilo_e_favoritos.sql`, `sql/schema.sql`, `sistema/documentacao/ALTERACOES_DE_BANCO.md` e `sistema/documentacao/DICIONARIO_DADOS.md` -- Criar migração idempotente (colunas `contas.cor`/`contas.icone` + tabela `descricoes_favoritas`), espelhar em `schema.sql` e atualizar documentação de banco -- Cumpre `E04-REQ-07` e `INV-2`.
- [x] `sistema/servicos/CadastroService.php`, `sistema/servicos/PermissaoService.php` e `sistema/api_favoritos.php` -- Implementar normalização de cor/ícone de conta, serviço de favoritos por `perfil_id()` e endpoint JSON autenticado com CSRF -- Centraliza regras em serviço e isola dados por perfil (`E04-REQ-05`, `INV-3`).
- [x] `sistema/contas.php`, `sistema/lancamentos.php` e `sistema/assets/js/lancamentos.js` -- Adicionar seletor de cor/ícone e atalho "Adicionar despesa" em contas, suporte a pré-preenchimento via URL e UI de favoritos de descrição (`♥`) no modal de lançamentos -- Entrega os 3 itens P3 de contas/transações respeitando `.modo-leitura` (`E04-REQ-05`).
- [x] `sistema/servicos/DashboardService.php`, `sistema/index.php` e `sistema/assets/js/dashboard.js` -- Implementar `receitas_por_categoria()` e `meu_desempenho()`, exibir cor/ícone das contas no resumo, renderizar rosca de receitas e painel "Meu desempenho", e destruir instâncias Chart.js antes de recriar -- Entrega os 2 itens P3 do dashboard (`E04-REQ-06`).
- [x] `tools/ci/testes_dominio.php` (ou `tools/ci/testes_p3.php`), `sistema/config_versao.php`, `sistema/config_novidades.php` e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Adicionar testes automatizados para todos os casos da matriz, rodar validações e registrar versão/novidades/evidência -- Garante `E04-REQ-07` e `INV-4`.

**Acceptance Criteria:**
- E04-REQ-05: WHEN the user creates or edits an account in `contas.php` or saves a description favorite in `lancamentos.php`, the system shall persist account color/icon and favorites scoped by `perfil_id()`, and the account card shortcut shall open `#modal-lanc` pre-selected for `despesa` and that `conta_id`.
- E04-REQ-06: WHEN `sistema/index.php` renders for a month `$mes`, the system shall display the Chart.js revenues-by-category doughnut (`ch-rec-cat`, destroying prior instances before recreate) and the "Meu desempenho" panel in `pt-BR` scoped by `perfil_id()`.
- E04-REQ-07: WHEN `validar_php.sh`, `validar_js_embutido.sh`, and affected `tools/ci/testes_*.php` suites run after final edits, all checks shall exit `0` with synchronized SQL migration, schema, dictionary, version, and validation docs.

## Implementation Notes

Implementadas as 5 funcionalidades P3 na branch `develop` (v1.18.26 / build `20261206.7`), com patch pós-revisão em `sistema/assets/js/lancamentos.js` (`DOMContentLoaded` para `?novo=1&tipo=...&conta_id=...`). Validações `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php`, `testes_revisao.php` e `testes_seguranca.php` passaram com saída `0`.

## Plan Change Log

## Review Triage Log

- Pass 1 (quick): `high=1, medium=0, low=0, false=0, maybe-false=0`
  - `sistema/assets/js/lancamentos.js` (L89–112): **high** | **patch** — `abrir.click()` para `?novo=1&tipo=...&conta_id=...` é executado sincronamente antes do `DOMContentLoaded` em que `sistema/assets/js/app.js` (L2, L41) registra o listener `[data-modal]`, impedindo a abertura do modal `#modal-lanc`.

## Design Notes

- **Idempotência MariaDB 10.5 sem procedimentos complexos:** Usar `ALTER TABLE contas ADD COLUMN IF NOT EXISTS cor ...` e `CREATE TABLE IF NOT EXISTS descricoes_favoritas (...)` (suportados nativamente no MariaDB 10.5) e espelhar diretamente em `sql/schema.sql` para manter compatibilidade com `tools/ci/sqlite_schema.php`.
- **Chart.js com destruição segura em `dashboard.js`:**
  ```js
  window._dashCharts = window._dashCharts || {};
  function criarGrafico(id, cfg) {
    var el = document.getElementById(id);
    if (!el) { return null; }
    if (window._dashCharts[id]) { window._dashCharts[id].destroy(); }
    window._dashCharts[id] = new Chart(el, cfg);
    return window._dashCharts[id];
  }
  ```
- **Indicadores de "Meu desempenho":** Calcular em `meu_desempenho(string $ym)` a partir de `resumo_mes($ym)` e `resumo_mes($ymAnterior)`: receitas efetivadas/previstas, despesas efetivadas/previstas, resultado do mês, taxa de poupança (`(rec - desp) / rec * 100` quando `rec > 0`) e variação percentual de receitas e despesas em relação ao mês anterior.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: saída `0` sem erros de sintaxe PHP 7.4.
- `bash tools/ci/validar_js_embutido.sh` -- expected: saída `0` para JS embutido e `sistema/assets/js/*.js`.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: saída `0` com todos os testes passando (incluindo os novos testes P3).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_revisao.php && docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_seguranca.php` -- expected: saída `0`.

**Manual checks (if no CLI):**
- Verificar em MariaDB 10.5 (quando aplicável) que `20261206_03_contas_estilo_e_favoritos.sql` roda duas vezes sem erro e que `contas`, `lancamentos` e `index.php` renderizam em pt-BR sem erros no console.