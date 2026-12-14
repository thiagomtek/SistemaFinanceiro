---
title: "Auditoria de UX e Design — Sistema Financeiro"
template: ux-audit
label: "UX Audit"
version: 1.0.0
category: ux-audit
status: final
superseded_by: ux-audit-sistema-financeiro.md
created: "2026-12-06"
updated: "2026-12-06"
sources:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/servicos/LayoutService.php
  - sistema/assets/css/financeiro.css
---

# Auditoria de UX e Design — Sistema Financeiro

## Table of Contents

- [Executive scorecard](#executive-scorecard)
- [Audit scope and baseline](#audit-scope-and-baseline)
- [Usability and task clarity](#usability-and-task-clarity)
- [Visual hierarchy and craft](#visual-hierarchy-and-craft)
- [State and edge coverage](#state-and-edge-coverage)
- [Responsive and consistency](#responsive-and-consistency)
- [Remediation backlog](#remediation-backlog)

## Executive scorecard

**Veredicto geral:** `Friction` — O Sistema Financeiro possui uma base arquitetural de UI bem definida ([PADROES_INTERFACE.md](../../../sistema/documentacao/PADROES_INTERFACE.md)), com cabeçalho único, modais padronizados e boa proteção XSS. No entanto, apresenta atritos reais de conclusão de tarefa, exposição indevida de ações em perfil somente leitura, fragmentação entre componentes canônicos e legados (`.erp-empty-state` vs `.vazio`, `.erp-badge` vs `.badge`, `.erp-switch` vs checkboxes crus) e quebras pontuais no mobile.

| Dimensão | Nota | Resumo |
|---|---|---|
| Usability and task clarity | `Friction` | Fluxo de Categorias confunde tipo/pai e ordenação; microcopy de Cenário cita botão inexistente para não-admins; Projeção tem texto denso. |
| Visual hierarchy and craft | `Friction` | Sufixo `% do CDI`/`% a.a.` cobre o input; KPIs sem ícone ou em grade de 5 cards; alturas `32px/36px` e badges/checkboxes legados. |
| State and edge coverage | `Friction` | `.vazio` legado em 5 telas e gráficos zerados sem estado vazio; CTAs de importação/aplicação visíveis em `.modo-leitura`; `ERP.btnLoading` ausente em telas JS. |
| Accessibility and keyboard | `N/A` | Fora do escopo solicitado pelo usuário. |
| Responsive and consistency | `Friction` | Tabelas sem `.table-responsive` (`index.php`, `usuarios.php`), `min-width`/`width` inline bloqueando quebra no mobile e `.card` vazio em `cartoes.php`. |

**Top 3 bloqueios de maior impacto para o usuário:**
1. **Quebras mobile e sobreposição de input:** Tabelas sem `.table-responsive` em `index.php:93,105` e `usuarios.php:183-190`, larguras fixas inline em `lancamentos.php:223` e `cenario.js:101-102`, e sufixo `.fin-field-suffix` cobrindo texto em `projecao.php:10,14`.
2. **Atrito em Categorias e vazamento visual em `.modo-leitura`:** Modal de `categorias.php:89,128-132` abre como Despesa a partir de Receitas e mistura pais; CTAs em `lancamentos.php:235`, `cartoes.php:143`, `contas.php:115` e `cenario.php:26` permanecem visíveis para usuários leitores.
3. **Inconsistência de estados vazios e tokens:** Coexistência de `.vazio`/texto simples com `.erp-empty-state`, `.badge` legado com `.erp-badge`, checkboxes nativos com `.erp-switch` e alturas `32px/36px` fora do padrão `38px`.

**Primeira fatia recomendada:** Executar o **Slice 1** (correções de responsividade mobile e sobreposição de `.fin-field-suffix`), seguido do **Slice 2** (fluxo de Categorias, permissões em `.modo-leitura` e microcopy de Cenário).

## Audit scope and baseline

- **Alvo auditado:** Código-fonte completo do frontend em `sistema/` (branch `develop`, idêntica à `main` em `sistema/` conforme `git diff main..develop --stat -- sistema/`), versão `v1.18.26` (`build 20261206.7`, `06/12/2026`).
- **Contrato de referência:** [PADROES_INTERFACE.md](../../../sistema/documentacao/PADROES_INTERFACE.md), complementado por [admin_layout.css](../../../sistema/assets/css/admin_layout.css), [erp_design_system.css](../../../sistema/assets/css/erp_design_system.css) e [financeiro.css](../../../sistema/assets/css/financeiro.css).
- **Método:** Auditoria estática integral dos templates PHP, modais, folhas de estilo e scripts JS (`Opção 2` escolhida pelo usuário; inspeção ao vivo no Chrome não executada por ausência de `DevToolsActivePort` ativo, e usuário temporário de teste já removido do banco).
- **Superfícies inspecionadas (14 telas + layout base):**
  - Layout e diálogos globais: `LayoutService.php`, `header.php`, `footer.php`, `app.js`, `erp_dialogs.js`
  - Acesso e conta: `login.php`, `cadastro.php`, `perfil.php`
  - Visão geral: `index.php` (`dashboard.js`), `projecao.php` (`projecao.js`), `cenario.php` (`cenario.js`)
  - Movimentações: `lancamentos.php` (`lancamentos.js`), `importar_extrato.php`
  - Cadastros e cartões: `contas.php`, `cartoes.php`, `fatura.php`, `fatura_modais.php`, `importar_fatura.php`, `categorias.php`, `investimentos.php` (`inv_painel.js`)
  - Administração: `usuarios.php`
- **Fora de escopo:** Conformidade formal de acessibilidade (WCAG AA, ARIA, navegação por teclado), dispensada explicitamente pelo usuário.
- **Limitação declarada:** Como não houve renderização em navegador ao vivo, quebras visuais que dependam exclusivamente de dados reais extremos ou cálculo dinâmico de largura em runtime não foram medidas em pixels e serão sinalizadas quando inferidas do CSS/HTML.

## Usability and task clarity

**Nota da dimensão:** `Friction`

Os fluxos principais são compreensíveis, com boa linguagem de domínio em `pt-BR`, confirmações destrutivas via `ERP.confirm` e feedback por `ERP.toast`. Porém, há atritos pontuais que levam o usuário a errar formulários, procurar botões inexistentes ou perder contexto no mobile:

| # | Superfície / Evidência | Achado | Impacto para o usuário |
|---|---|---|---|
| U-1 | `sistema/categorias.php:89, 128-132` | O botão `+ Nova categoria` no card de *Receitas* abre o modal com `Despesa` selecionado por padrão, e o `<select name="pai_id">` mistura categorias-pai de receita e despesa. | Usuário cadastra receita como despesa por engano ou escolhe pai incompatível e só descobre após erro no POST. |
| U-2 | `sistema/categorias.php:97` | `th[data-sort="texto"]` ordena todas as linhas alfabeticamente, misturando subcategorias e categorias-pai. | Quebra a leitura hierárquica pai › filha ao clicar para ordenar. |
| U-3 | `sistema/cenario.js:145, 180` vs `sistema/cenario.php:10` | Mensagens vazias/erro instruem *"Clique em Atualizar agora"*, mas o botão `#c-atualizar` só é renderizado para `usuario_admin_sistema()`. | Usuários comuns procuram um botão que não existe na tela. |
| U-4 | `sistema/login.php:80` vs `sistema/cadastro.php:65` | No primeiro acesso (`$primeiroAcesso`), o input exige `minlength="10" maxlength="72"` sem texto auxiliar com os critérios de senha. | Usuário só descobre as regras após falhar o envio. |
| U-5 | `sistema/login.php:85`, `sistema/cadastro.php:68` | Telas públicas não carregam `app.js`/`erp_dialogs.js`; botões de envio não travam nem mostram carregamento no submit. | Risco de duplo envio em conexões lentas. |
| U-6 | `sistema/projecao.php:52`, `sistema/projecao.js:92-101` | Explicação abaixo de `#t-proj` é um parágrafo denso (~1.100 caracteres em `12px`), enquanto `#p-media-info` usa `<details>`; detalhes das células dependem de `title` nativo. | Baixa escaneabilidade e detalhes inacessíveis via toque no celular. |
| U-7 | `sistema/lancamentos.php:68-70` | Listagem inicia em `25` itens por página (contrato §4 define `10`) e limita `Todos` a `5.000` sem aviso de truncamento quando `$tot['n'] > 5000`. | Comportamento diferente das demais telas e corte silencioso em históricos muito grandes. |
| U-8 | `sistema/assets/js/lancamentos.js:143` | `.catch(function () {})` silencia falhas ao buscar `api_favoritos.php`. | Área de favoritos aparece vazia sem aviso de erro. |

**Pontos positivos verificados:**
- Navegação lateral organizada por intenção (`VISÃO GERAL`, `MOVIMENTAÇÕES`, `CADASTROS`, `ADMINISTRAÇÃO`) em [`LayoutService.php`](../../../sistema/servicos/LayoutService.php).
- Blocos educativos bem estruturados em `<details class="info-media">` na Projeção (`sistema/projecao.php:18-29`) e textos explicativos claros em `perfil.php:72-80`.

## Visual hierarchy and craft

**Nota da dimensão:** `Friction`

A base visual do sistema é sólida — todas as telas autenticadas usam `.content-header` único com breadcrumb à direita, KPIs sem `.small-box` legado, modais `.fin-modal` e prefixos/sufixos embutidos sem `input-group-prepend`. Contudo, há desvios recorrentes de acabamento e tokens em relação ao [PADROES_INTERFACE.md](../../../sistema/documentacao/PADROES_INTERFACE.md):

| # | Superfície / Evidência | Achado | Impacto para o usuário |
|---|---|---|---|
| V-1 | `sistema/projecao.php:10, 14` + `erp_design_system.css:299` | `.fin-field-suffix > .form-control` fixa `padding-right: 32px !important`, mas os sufixos `% do CDI` e `% a.a.` ultrapassam 32px. | O rótulo do sufixo cobre o texto digitado e o `placeholder="CDI de hoje"`. |
| V-2 | `sistema/index.php:129-132`, `importar_extrato.php:317-321`, `importar_fatura.php:211-215` | Cards `.kpi` renderizados sem `.kpi-icone` circular à direita (e com `font-size: 15px/16px/17px` inline nas importações). | Quebra a identidade visual dos KPIs e reduz o destaque numérico. |
| V-3 | `sistema/fatura.php:119-125`, `sistema/cenario.js:25`, `sistema/projecao.js:29-30` | `fatura.php` e `cenario.js` exibem 5 KPIs em grade de 4 colunas (1 card órfão na 2ª linha); `projecao.js` reduz `#k-final` para `17px`. | Assimetria na grade e peso visual desigual entre métricas irmãs. |
| V-4 | `index.php:65`, `projecao.php:15`, `cenario.php:10`, `lancamentos.php:225`, `fatura.php:108-115`, `importar_extrato.php:340-417`, `importar_fatura.php:260`, `usuarios.php:186`, `app.js:380` | Inputs/botões com `height: 32px` ou `36px` inline (fora do padrão `38px`) e `<select>` de paginação sem `.form-control`. | Desalinhamento vertical nas barras de filtro e tabelas. |
| V-5 | `lancamentos.php:394,429-433`, `login.php:82`, `projecao.php:13`, `cenario.php:50`, `importar_fatura.php:259,274`, `usuarios.php:137,179` | Checkboxes nativos crus no lugar de `.erp-switch` / `.erp-checkbox`. | Aparência inconsistente com `contas.php` e `investimentos.php` e menor área de toque. |
| V-6 | `lancamentos.php:286,309-311`, `cartoes.php:199,224`, `importar_extrato.php:314,421`, `importar_fatura.php:251,265` | Badges `.badge.badge-*` legados em vez de `.erp-badge`. | Mistura de dois sistemas visuais de status na mesma aplicação. |
| V-7 | `lancamentos.php:414`, `categorias.php:89,126-134`, `fatura_modais.php:8-27`, `contas.php:131`, `investimentos.php:163`, `importar_extrato.php:342` | `#modal-excluir` força cabeçalho `#dc2626` (em vez de `#0f172a`); `categorias.php` omite `.card-tools` no botão `+ Nova categoria` e não usa `.form-grid`; ações misturam `.erp-btn-acao` e `.cli-btn-acao`. | Quebra de ritmo entre modais, desalinhamento do CTA de criação e menor destaque em ação destrutiva. |

**Pontos positivos verificados:**
- Adoção consistente de `.fin-field-prefix` / `.fin-field-suffix` em `contas.php`, `cartoes.php`, `investimentos.php`, `lancamentos.php` e `fatura_modais.php`.
- Gráficos Chart.js bem padronizados com destruição de instância anterior e formatação `pt-BR`.

## State and edge coverage

**Nota da dimensão:** `Friction`

| Superfície / Evidência | Estado | Achado |
|---|---|---|
| `contas.php:122`, `fatura.php:128`, `index.php:87,92,103`, `projecao.php:31`, `cenario.php:13` | Vazio / Carregando | Usam `.vazio` legado em vez de `.erp-empty-state` (contrato §4). |
| `investimentos.php:195,213`, `usuarios.php:105,139,147`, `importar_extrato.php:382`, `importar_fatura.php:246`, `projecao.js:87,160,165`, `cenario.js:145,194,199,222,230` | Vazio | Usam texto simples (`<p class="text-muted">` ou `<tr>` simples) ou não exibem estado vazio explícito (caso da lista de usuários ativos em `usuarios.php:105` e revisão vazia nas importações). |
| `index.php:85,90` + `dashboard.js:47-55` | Vazio (gráficos) | Gráficos *Receitas × despesas* (`ch-rd`) e *Patrimônio projetado* (`ch-proj`) renderizam eixos zerados em vez de estado vazio amigável quando não há dados. |
| `projecao.js:113,126`, `cenario.js:249-263`, `importar_extrato.php:260-261,492-497`, `importar_fatura.php:152-153,170-173` | Carregamento | Manipulam `disabled`/`innerHTML` ou `<span class="lendo">` manualmente em vez de `ERP.btnLoading` (contrato §5). |
| `projecao.js:169`, `lancamentos.js:143` | Erro / Falha de API | `projecao.js` mostra apenas `<span class="text-danger">` sem botão de tentar novamente; `lancamentos.js` silencia falhas de `api_favoritos.php` com `.catch(function () {})`. |
| `lancamentos.php:235`, `cartoes.php:143`, `contas.php:115`, `cenario.php:26`, `importar_extrato.php`, `importar_fatura.php` | Permissão (`.modo-leitura`) | Botões *Importar extrato*, *Importar fatura*, *Aplicar em investimento* e *Perfil e faixas* não têm `.fin-so-edicao` nem checagem `permissao_pode`, ficando visíveis para leitores; páginas de importação não bloqueiam/avisam na UI quando acessadas por leitor. |

## Responsive and consistency

**Nota da dimensão:** `Friction`

### Quebras e riscos mobile (`<= 640px`)

| # | Superfície / Evidência | Achado | Impacto |
|---|---|---|---|
| R-1 | `sistema/index.php:93, 105` | Tabelas *Próximos vencimentos* e *Meu desempenho* dentro de `.painel` não possuem wrapper `.table-responsive`. | Descrições longas + badges podem causar overflow horizontal no card em telas de 375px. |
| R-2 | `sistema/usuarios.php:183-190` | Tabela `#us-matriz` dentro de `#modal-usuario` não tem `.table-responsive` e fixa `<td style="width:200px">`. | Comprime rótulos ou estoura largura do modal em smartphones estreitos. |
| R-3 | `sistema/lancamentos.php:223` | `<div class="campo" style="flex:1;min-width:180px">` sobrescreve `min-width: 0` da media query em `financeiro.css:195`. | Impede ajuste fluido do campo de busca na grade mobile. |
| R-4 | `sistema/cenario.js:101-102`, `sistema/cenario.php:26` (`financeiro.css:46`) | Inputs de `#pf-tab` têm `width:90px` inline e `.painel > h4` não define `flex-wrap: wrap`. | Força scroll horizontal no modal e aperta o botão `Perfil e faixas` contra o título `<h4>`. |
| R-5 | `sistema/perfil.php:74-76` | Três botões de notificação sem `gap` ou margem inferior quando quebram linha. | Botões ficam colados verticalmente quando visíveis juntos no mobile. |
| R-6 | `sistema/login.php:70`, `sistema/cadastro.php:51` (`financeiro.css:85`) | `body.login-page` não possui `padding` horizontal. | `.login-box` encosta nas laterais da tela em viewports `< 400px`. |
| R-7 | `sistema/dashboard.js:35, 43` | Posição da legenda dos gráficos de rosca (`bottom` vs `right`) é calculada apenas no carregamento inicial. | Não se reposiciona ao rotacionar o aparelho ou redimensionar a janela. |

### Consistência estrutural e de comportamento

- `sistema/cartoes.php:139-147`: usa `.card` vazio (sem `.card-body`) apenas como barra de título/botões acima de `.grid-cards`.
- `sistema/cartoes.php:164-178, 241, 267-271`: variável `$visiveis` é código morto (nunca usada no loop) e o modal *Ver todas as faturas* clona uma tabela já inicializada com `data-tabela-interativa`.
- `sistema/usuarios.php:134, 142, 149`: tabelas de cadastro público usam `table-striped` sem `table-hover`.
- `sistema/assets/js/app.js:55`: clique no backdrop de `.modal` não verifica se há diálogo `ERP.confirm` aberto acima.

## Remediation backlog

Fatias ordenadas por impacto no usuário, prontas para implementação via `bmad-build`:

### Slice 1 (`High`) — Responsividade mobile e sobreposição de `.fin-field-suffix`
- **Target surfaces/files:** `sistema/assets/css/financeiro.css`, `sistema/index.php:93,105`, `sistema/usuarios.php:183-190`, `sistema/lancamentos.php:223`, `sistema/cenario.php:26`, `sistema/cenario.js:101-102`, `sistema/perfil.php:74-76`, `sistema/login.php:70`, `sistema/cadastro.php:51`.
- **Fix:** Garantir espaço adequado em `.fin-field-suffix` para sufixos multi-palavra (`% do CDI`, `% a.a.`); envolver tabelas de `index.php` e `#us-matriz` em `.table-responsive`; substituir larguras fixas inline (`min-width:180px`, `width:200px`, `width:90px`) por classes responsivas; adicionar `flex-wrap: wrap` em `.painel > h4`, `gap: 8px` nos botões de notificação em `perfil.php` e `padding: 16px` em `body.login-page`.
- **Verification check:** Validar em viewport `375x812` ausência de overflow horizontal no `body`, cards e modais, e confirmar em `projecao.php` que `% do CDI` e `% a.a.` não cobrem o texto/placeholder.

### Slice 2 (`High`) — Fluxo de Categorias, permissões em `.modo-leitura` e microcopy de Cenário
- **Target surfaces/files:** `sistema/categorias.php:89,97,128-132`, `sistema/lancamentos.php:235`, `sistema/cartoes.php:143`, `sistema/contas.php:115`, `sistema/cenario.php:26`, `sistema/cenario.js:145,180`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`.
- **Fix:** Pré-selecionar `tipo` no modal de `categorias.php` conforme o botão clicado (*Receitas* vs *Despesas*) e filtrar `<select name="pai_id">` pelo tipo; preservar hierarquia pai › filha ao ordenar ou remover `data-sort` da tabela agrupada; adicionar `.fin-so-edicao` / `permissao_pode` nos CTAs de importação, aplicação e perfil de alocação (e aviso/bloqueio nas páginas de importação para leitores); restringir a frase *"Clique em Atualizar agora"* em `cenario.js` apenas quando `#c-atualizar` existir.
- **Verification check:** Testar criação de subcategoria de receita, acesso com usuário `leitor` (nenhum botão de edição/importação exposto) e renderização de `cenario.php` com usuário não-admin.

### Slice 3 (`Medium`) — Estados vazios canônicos (`.erp-empty-state`), loading e tratamento de erro
- **Target surfaces/files:** `sistema/contas.php:122`, `sistema/fatura.php:128`, `sistema/index.php:85,87,90,92,103`, `sistema/projecao.php:31`, `sistema/cenario.php:13`, `sistema/investimentos.php:195,213`, `sistema/usuarios.php:105,139,147`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/projecao.js:113,126,169`, `sistema/cenario.js:249-263`, `sistema/assets/js/lancamentos.js:143`.
- **Fix:** Substituir `.vazio` e mensagens soltas por `.erp-empty-state` (incluindo gráficos zerados no dashboard); usar `ERP.btnLoading` nos submits JS de projeção, cenário e importações; exibir alerta com botão de tentar novamente em `projecao.js:169` e `ERP.toast.error` quando `api_favoritos.php` falhar.
- **Verification check:** Abrir todas as telas com perfil sem lançamentos/contas/cartões e simular erro `500` em `api_favoritos.php` / `api_projecao_risco.php`.

### Slice 4 (`Medium`) — Padronização de tokens (`38px`, KPIs, `.erp-switch`, `.erp-badge`, modais e paginação)
- **Target surfaces/files:** `sistema/index.php:65,129-132`, `sistema/projecao.php:15`, `sistema/cenario.php:10`, `sistema/lancamentos.php:68-70,225,286,309-311,394,414,429-433`, `sistema/fatura.php:108-125`, `sistema/fatura_modais.php:8-27`, `sistema/categorias.php:89,126-134`, `sistema/cartoes.php:139-147,164-178,199,224`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/usuarios.php:137,179,186`, `sistema/assets/js/app.js:55,380`.
- **Fix:** Padronizar inputs/botões para `38px` e adicionar `.form-control` ao `<select>` de paginação; incluir `.kpi-icone` nos KPIs faltantes e equilibrar grades de 5 cards; migrar checkboxes crus para `.erp-switch`/`.erp-checkbox` e `.badge` para `.erp-badge`; padronizar `#modal-excluir` (`#0f172a`), `.card-tools` em `categorias.php`, `.form-grid` nos modais empilhados, `data-pp-inicial="10"` + aviso de limite em `lancamentos.php` e proteção de backdrop em `app.js:55`.
- **Verification check:** Rodar `validar_php.sh` e `validar_js_embutido.sh` e conferir alinhamento visual das barras `.filtros` e modais.
