# Padrões de Interface

Especificação canônica de UI/UX do `sistemaFinanceiro` (`sistema/assets/css/admin_layout.css`, `sistema/assets/css/erp_design_system.css` e `sistema/assets/css/financeiro.css`).

---

## 1. Estrutura da Página e Cabeçalho Único

- **Layout base**: navbar branca, sidebar escura com seções `nav-header`, conteúdo principal com `.content-header` e cards internos.
- **`.content-header` único**: layout flex com título (`h1`, `#0f172a`, ícone semântico) e subtítulo à esquerda, e `ul.breadcrumb` (`Início / Tela`) sempre à direita.
- **Proibido** envolver o conteúdo em um card externo repetindo o título/subtítulo abaixo do `.content-header`.
- **Proximidade ação-alvo**: botões primários de criação (`+ Novo...`) ficam no `card-header` da própria listagem/tabela, nunca soltos no topo da página.

---

## 2. KPIs Compactos

- Grid de 4 colunas (`col-xl-3 col-lg-3 col-md-6 col-6`) usando o formato `.erp-kpi-card` / `.kpi`:
  - Fundo `#ffffff`, borda `#e2e8f0`, raio `10px`, borda esquerda `4px` semântica:
    - Verde (`success`): receita / positivo
    - Vermelho (`danger`): despesa / risco
    - Azul (`info` / `primary`): informação / saldo
    - Laranja (`warning`): atenção / pendência
    - Roxo: cartão
  - Rótulo em caixa alta à esquerda, valor em destaque (`20px`, peso `800`), detalhe auxiliar abaixo e ícone circular (`42x42px`) suave à direita.
- **Proibido** usar `.small-box` legado ou rodapés genéricos nos KPIs. Texto/ícone branco apenas sobre fundo escuro.

---

## 3. Formulários, Inputs e Unidades

- Altura padrão dos campos: `38px` (`min-height: 38px`).
- Símbolos de unidade (`R$`, `%`) devem ser **embutidos dentro do campo** (`.fin-field-prefix` / `.fin-field-suffix`), nunca via `input-group-prepend` cinza, e sem repetir o símbolo na `<label>`.
- Filtros agrupados em `.filtros`; usar pílulas para filtros equivalentes.
- Formato `pt-BR` para moeda (BRL) e datas (`dd/mm/aaaa`).

---

## 4. Tabelas, Paginação e Estado Vazio

- **Sem scroll vertical interno**: `max-height` com scroll vertical em tabelas é proibido; usar `table-responsive` apenas para scroll horizontal quando necessário.
- **Estilo**: `table-striped table-hover`, fonte `13px`, cabeçalho `#f8fafc`, números alinhados à direita, status (`erp-badge`) e ações (`cli-btn-acao` / `erp-btn-acao`) centralizados.
- **Paginação tripartite**: resumo de registros à esquerda, páginas centralizadas (sem bullets em `.pagination`) e seletor de itens por página (`10, 20, 25, 50, 100, Todos`, iniciando em `10`) à direita. Quando a tabela puder crescer indefinidamente, aplicar limite máximo de segurança na opção `Todos` (ex.: 1.000 registros com aviso; **Lançamentos usa 5.000**, decidido em 13/12/2026) ou paginação server-side.
- **Estado vazio**: usar componente explícito `.erp-empty-state`.
- **Segurança XSS**: escapar todo texto vindo da API antes de inserir via `innerHTML` (incluindo aspas `&quot;`/`&#39;` em atributos HTML), proibir interpolação em handlers inline (`onclick`) e validar esquema `http(s)` em `href`/`src`.

---

## 5. Modais, Diálogos e Gráficos

- **Modais (`fin-modal`)**: cabeçalho escuro (`#0f172a`), rodapé `#f8fafc` alinhado à direita, tamanhos `erp-modal-md` / `erp-modal-lg`, aproveitamento horizontal com inputs lado a lado em grid Bootstrap.
- **Diálogos e feedback (`sistema/assets/js/erp_dialogs.js`)**: usar `ERP.toast.*`, `ERP.confirm` (obrigatório em ações destrutivas) e `ERP.btnLoading`.
- **Tooltips**: chamar `$('[data-toggle="tooltip"]').tooltip('dispose')` antes de re-renderizar containers dinâmicos e reinicializar em seguida para evitar popovers órfãos.
- **Gráficos (Chart.js local em `sistema/assets/js/`)**: destruir a instância anterior antes de recriar; título com ícone; formato `pt-BR`; duplo eixo Y em gráficos mistos (`bar` + `line`).
- **Gráficos e tema:** nenhum literal de cor em `dashboard.js`, `projecao.js` e `inv_painel.js` (gate em `tools/ci/testes_cores_tema.js`). Séries, grade, eixo e tooltip vêm dos tokens `--grafico-*` (definidos nos quatro blocos de `admin_layout.css`) lidos por `FinTema.paleta()` e `FinTema.aplicarPadroesChart()` (`assets/js/tema_cores.js`). Registre o desenho com `FinTema.aoDesenhar(fn)` ou ouça o evento `fin:tema-alterado` (disparado por `tema.js` quando o tema efetivo muda, inclusive no Automático) e **destrua e recrie** as instâncias. Cor de categoria nunca vai direto para a tela: use `FinTema.corCategoria(hex)` em gráficos e `data-cor="#hex"` em `.cor-bolinha` (o módulo aplica o ajuste de luminosidade no escuro, até 3:1 sobre `--surface`, e não altera o valor guardado).
- **Assets**: sempre via `asset_url()` para cache-busting.

---

## 6. Camada de Tokens de Cor

- `:root` de `assets/css/admin_layout.css` é a **única** fonte de cores. `erp_design_system.css` e `financeiro.css` carregam depois dela e só usam `var(--token)` (`cadastro.php` carrega `admin_layout.css` e `financeiro.css`, sem `erp_design_system.css`).
- **Sem literal de cor fora do bloco `:root`** (`#hex`, `rgb()/rgba()`, `hsl()/hsla()`) nas três folhas; `tools/ci/validar_cores_css.sh` falha com arquivo e linha (roda no `ci.yml`).
- Ao precisar de uma cor nova, reutilize o token semântico (`--text-muted`, `--surface`, `--border-control`, `--success`...) e só crie token novo em `:root` se faltar, no padrão `<matiz>-<tom>` (`-text` quando for cor de texto).
- Telas PHP não carregam `style` com cor fixa: crie uma classe em `financeiro.css`. Cores vindas de dados do usuário (categoria/conta em `$est['cor']`) seguem inline e são tratadas por `data-cor` + `FinTema.aplicarMarcadores()` (ver Gráficos e tema).
- Contraste do tema claro (WCAG 2.x): texto atenuado `--text-muted` (4,76:1), texto primário `--primary-text` (5,93:1), sucesso/alerta como texto `--success-text-soft`/`--warning-text-soft` (5,02:1) e borda de campo `--border-control` (3,01:1). `--text-subtle` e `--border-strong` não servem para texto nem borda de campo sobre fundo claro.
- **Tema escuro:** os valores escuros vivem em dois blocos idênticos de `admin_layout.css`, logo após o `:root`: `:root[data-tema="escuro"]` e `@media (prefers-color-scheme: dark) { :root:not([data-tema="claro"]) }` (Automático sem JS). Ao criar ou alterar um token, edite **os dois**; `python3 tools/ci/validar_tema_escuro.py` confere paridade, valores de `DESIGN.md` e contraste. Só regras que precisam de papel diferente no escuro usam tokens próprios: `--field-bg` (fundo de campo), `--surface-raised` (hover de tabela) e `--text-on-inverse` (texto sobre sidebar e cabeçalho de modal); `--text-on-accent` é o texto sobre preenchimentos de destaque (claros no escuro).
- **Modais, badges, estados e impressão (história 7.5):** `.erp-badge-*` e `.badge-*` usam os tokens `--badge-<status>-bg`/`--badge-<status>-text` (claro = valor atual; escuro = pares `badge-*-dark` de `DESIGN.md`). O véu do modal vem de `--overlay-slate-900-65` (`rgba(2, 6, 23, 0.7)` no escuro). Controles desabilitados usam `opacity: var(--disabled-opacity)` (`1` no claro, `0.6` no escuro). A marca `.faixa-atual` usa `--faixa-marca`. `erp_dialogs.js` não tem cor literal: só `var(--token)`. O bloco `@media print { html:root:not(#impressao) { ... } }` de `admin_layout.css` repete **todos** os tokens do `:root`, então impressão e PDF saem sempre claros; ao criar ou alterar um token claro, atualize também esse bloco (o validador confere a identidade).

- **Acessibilidade (história 7.7, WCAG 2.x AA):** nunca remova `outline` sem substituto; o foco global é `:focus-visible { outline: 2px solid var(--focus-ring) }` (`admin_layout.css`) e campos com `:focus` próprio repetem o mesmo anel. Botão/link só de ícone (`erp-btn-acao`, `cli-btn-acao`, `btn-icone`, setas de mês) leva `aria-label` estático (não depender de `title` nem de JS). Cada folha base tem `@media (prefers-reduced-motion: reduce)` e `@media (forced-colors: active)`; a troca de tema anima só `background-color`/`color` por até 150ms (classe `tema-transicao`, posta por `tema.js`). Menus (usuário, sino, tema) expõem `aria-expanded`, fecham com Esc e devolvem o foco; modais dinâmicos (`ERP.modal`) têm `role="dialog"`, `aria-modal`, `aria-labelledby` e devolvem o foco ao fechar. `tools/ci/validar_acessibilidade.py` (no `ci.yml`) falha em `outline: none/0` sem substituto, folha sem movimento reduzido/contraste forçado e botão só de ícone sem `aria-label`.

## 7. Alinhamento Pendente

Itens de alinhamento visual e pendências P3 são rastreados em `_bmad-output/initiative-organizacao-e-qualidade/tickets/epic-ui-e-pendencias-p3/epic-ui-e-pendencias-p3.md`.
