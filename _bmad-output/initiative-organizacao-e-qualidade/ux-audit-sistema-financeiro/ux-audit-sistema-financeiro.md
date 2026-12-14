---
title: "Auditoria de UX e Design — Sistema Financeiro"
template: ux-audit
label: "UX Audit"
version: 1.1.0
category: ux-audit
status: final
created: "2026-12-06"
updated: "2026-12-11"
sources:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/servicos/LayoutService.php
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/assets/css/financeiro.css
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
---

# Auditoria de UX e Design — Sistema Financeiro

> **Versão 1.1.0 (2026-12-11): reauditoria pós-v1.18.31.** Verifica o que o épico de remediação de UX (histórias 6.1 a 6.4) corrigiu e mede a prontidão do código para o **tema escuro**, agora com acessibilidade WCAG 2.x AA no escopo. A auditoria original (v1.0.0, 06/12) está preservada em [ux-audit-v1.0.0-2026-12-06.md](ux-audit-v1.0.0-2026-12-06.md).

## Table of Contents

- [Executive scorecard](#executive-scorecard)
- [Audit scope and baseline](#audit-scope-and-baseline)
- [Status dos achados da v1.0.0](#status-dos-achados-da-v100)
- [Prontidão para o tema escuro](#prontidão-para-o-tema-escuro)
- [Accessibility and keyboard](#accessibility-and-keyboard)
- [Remediation backlog](#remediation-backlog)

## Executive scorecard

**Veredicto geral:** `Pass` na UI atual e `Friction` para o tema escuro. A maior parte dos atritos da v1.0.0 foi corrigida e verificada no código. O que bloqueia o tema escuro é arquitetural: o CSS não tem nenhuma variável (`var(--...)` = 0 nos três arquivos) e carrega cerca de 560 cores hex fixas, além de cores em 28 pontos de JavaScript (gráficos) e em 8 estilos inline de PHP. Acessibilidade, que antes estava fora de escopo, agora tem lacunas reais de foco, movimento e semântica.

| Dimensão | v1.0.0 | v1.1.0 | Resumo |
|---|---|---|---|
| Usability and task clarity | `Friction` | `Pass` | Categorias, microcopy de Cenário, favoritos e permissões corrigidos. Restam dicas de senha e duplo envio nas telas públicas (não reverificado/persiste). |
| Visual hierarchy and craft | `Friction` | `Pass` | Alturas 32/36px, badges legados, KPIs, modais e sufixos corrigidos. |
| State and edge coverage | `Friction` | `Pass` | `.vazio` legado praticamente zerado; sobra `.notif-vazio` na lista de avisos. |
| Accessibility and keyboard | `N/A` | `Friction` | Foco visível quase só em `financeiro.css`, 9 regras `outline` removidas, sem `prefers-reduced-motion` nas folhas principais, 6 usos de `aria-`. |
| Responsive and consistency | `Friction` | `Pass` | Verificado por código; sem renderização em pixels. |
| **Prontidão para o tema escuro** (nova) | n/a | `Friction` | Sem tokens; hex em CSS, JS, PHP e serviços; cores de categoria vêm do banco. |

**Top 3 bloqueios agora:**
1. **Nenhum token de cor.** Sem camada de variáveis, qualquer tema escuro seria uma segunda folha de ~560 sobrescritas frágeis.
2. **Gráficos com cor fixa.** `Chart.defaults.color`, grade e séries estão em hex em `dashboard.js`, `projecao.js` e `inv_painel.js`; precisam ler tokens e ser recriados ao trocar de tema.
3. **Contraste do tema claro abaixo de AA:** 11 usos de texto `#94a3b8` (2,6:1), 11 de texto `#0284c7` (4,1:1), 8 de verde/laranja claros como texto (3,2 a 3,3:1) e 18 bordas `#cbd5e1` (1,5:1).

**Primeira fatia recomendada:** Slice 5 (fundação de tokens), porque as demais dependem dela.

## Audit scope and baseline

- **Alvo:** `sistema/` na branch `develop`, versão `v1.18.31` (build `20261206.12`).
- **Contrato de referência:** [PADROES_INTERFACE.md](../../../sistema/documentacao/PADROES_INTERFACE.md) e os contratos aprovados do tema: [DESIGN.md](../ux-system-tema-escuro-e-design/DESIGN.md) e [EXPERIENCE.md](../ux-system-tema-escuro-e-design/EXPERIENCE.md).
- **Método:** auditoria estática por código (CSS, PHP, JS), com contagens reproduzíveis por `grep`, mais verificação de cada achado da v1.0.0 contra o código atual. Contraste calculado pela fórmula WCAG 2.x.
- **Limitação:** sem renderização ao vivo; quebras visuais dependentes de dados reais não foram medidas em pixels.
- **Meta de acessibilidade:** WCAG 2.x AA (decisão do usuário em 11/12/2026).

## Status dos achados da v1.0.0

| Achado | Status | Evidência |
|---|---|---|
| U-1, U-2 Categorias (tipo pré-selecionado, pai por tipo, ordenação) | Corrigido | História 6.2 |
| U-3 Microcopy "Atualizar agora" para não-admin | Corrigido | `cenario.js:154,191` condiciona a `podeAtualizar` |
| U-4 Critérios de senha no primeiro acesso | Não reverificado | `login.php:81`, `cadastro.php:64,66` |
| U-5 Duplo envio nas telas públicas | Persiste | `login.php` e `cadastro.php` não carregam `app.js` nem `erp_dialogs.js` |
| U-6 Texto denso em Projeção | Não reverificado | `projecao.php` |
| U-7 Paginação de Lançamentos | Parcial | Aviso de truncamento existe (`lancamentos.php:261,263`); padrão inicial de 25 não reconferido |
| U-8 Falha silenciosa em favoritos | Corrigido | `.catch(function () {})` não existe mais em `lancamentos.js` |
| V-1 a V-7 (sufixo, KPIs, 38px, switches, badges, modais) | Corrigido | 0 ocorrências de `height: 32/36px` inline e de `badge badge-`; história 6.4 |
| Estados vazios `.vazio` | Corrigido, com sobra | Restam 2 usos de `.notif-vazio` em `app.js:540,542` (lista de avisos) |
| Permissões em `.modo-leitura` | Corrigido | `.fin-so-edicao` presente nas quatro telas |
| R-1, R-2 `.table-responsive` | Corrigido | Presente em `index.php` e `usuarios.php` |
| R-6 padding de login | Corrigido | `financeiro.css:87` |
| R-7 legenda ao redimensionar | Corrigido | `dashboard.js:83-92` |
| Código morto e backdrop em `app.js` | Não reverificado | `cartoes.php`, `app.js:55` |

## Prontidão para o tema escuro

**Nota da dimensão:** `Friction`

| # | Evidência (contagem) | Achado | Impacto no tema escuro |
|---|---|---|---|
| D-1 | `admin_layout.css` 227 hex, `erp_design_system.css` 168, `financeiro.css` 164; 0 `var(--` | Nenhum token de cor. | Sem camada semântica, o escuro exige reescrever cada regra. |
| D-2 | `dashboard.js` 7, `projecao.js` 9, `inv_painel.js` 9, `erp_dialogs.js` 3 (28 no total) | Cores de gráfico, grade, eixos e ícone/texto de diálogos fixas em hex. | Gráficos ficam claros num fundo escuro e ilegíveis. |
| D-3 | `cartoes.php:156`, `cenario.php:8`, `contas.php:108,145`, `index.php:131`, `investimentos.php:131,282`, `usuarios.php:115` (8 em 7 arquivos) | Estilos inline com cor (`#475569`, `#f1f5f9`, `#16a34a`, `#dc2626`). | Texto cinza-escuro sobre fundo escuro. Escopo pequeno e mapeado. |
| D-4 | `PerfilService.php:63-65`, `DashboardService.php:37,55` | Paleta padrão de categorias e fallback `#94a3b8` definidos no PHP. | Cores de categoria precisam ser legíveis no escuro. |
| D-5 | `categorias.php:12,102` | Cor da categoria é escolhida pelo usuário e guardada no banco (padrão `#64748b`). Aparece em bolinhas e fatias dos gráficos. | Cores muito escuras somem no tema escuro; é o único ponto em que a cor não pertence ao design system. |
| D-6 | `LayoutService.php:10-24` | Cores dos ícones do menu (`#38bdf8`, `#22c55e`...), sobre sidebar já escura. | Baixo risco; conferir contraste sobre `{colors.surface-inverse-dark}`. |
| D-7 | `manifest.php:22-23`, `login.php:59`, `LayoutService.php:43` | `theme-color` e `background_color` fixos em `#0f172a`. | Aceitável nos dois temas; manter. |
| D-8 | `<style>` embutido só em `bd.php` e `cadastro.php` | Pouco CSS fora das folhas. | Baixo esforço. |
| D-9 | `assets/icons/*.png` | Ícones do PWA são imagens fixas. | Sem impacto; nenhum `<img>` em telas. |

**Contraste do tema claro atual (calculado):**

| Uso | Ocorrências | Razão | Meta |
|---|---|---|---|
| `color: #94a3b8` (texto atenuado) | 11 | 2,6:1 | 4,5:1 |
| `color: #0284c7` (texto primário) | 11 | 4,1:1 | 4,5:1 |
| `color: #16a34a/#d97706/#f59e0b/#10b981` (texto) | 8 | 3,2 a 3,3:1 | 4,5:1 |
| borda `#cbd5e1` em campos | 18 | 1,5:1 | 3:1 |

Correções propostas em [DESIGN.md](../ux-system-tema-escuro-e-design/DESIGN.md#colors).

## Accessibility and keyboard

**Nota da dimensão:** `Friction` (antes fora de escopo)

| # | Evidência | Achado | Impacto |
|---|---|---|---|
| A-1 | `outline: none/0` em 3 regras de `admin_layout.css` e 6 de `erp_design_system.css`; `:focus-visible` só em `financeiro.css` | Foco de teclado removido sem substituto confirmado. | Navegação por teclado sem indicação em controles. Reverificar cada regra. |
| A-2 | `prefers-reduced-motion` só em `financeiro.css`; 30 `transition` nas outras duas folhas | Animações ignoram a preferência de movimento. | Falha WCAG 2.3.3 (AAA) e boa prática AA; relevante para a troca de tema. |
| A-3 | 6 usos de `aria-` em PHP; 2 `aria-label` em `LayoutService.php` | Quase sem semântica ARIA em modais, menus, tabelas ordenáveis e botões só com ícone. | Leitores de tela perdem contexto. |
| A-4 | Botões `erp-btn-acao` só com ícone (`fa-trash`, `fa-pencil`) e `title` | Nome acessível depende de `title`. | Ícones sem rótulo para tecnologias assistivas. |
| A-5 | Nenhum `@media print` de tema, nenhum `forced-colors` | Impressão e contraste forçado não tratados. | Relevante ao introduzir o tema escuro. |

## Remediation backlog

Fatias em ordem de dependência, prontas para a Sofia (`bmad-agent-po`) fatiar. Os slices 1 a 4 da v1.0.0 estão concluídos (épico 6).

### Slice 5 (`High`) — Fundação de tokens de cor, sem mudança visual
- **Target:** `admin_layout.css`, `erp_design_system.css`, `financeiro.css`, estilos inline D-3, `PADROES_INTERFACE.md`.
- **Fix:** declarar tokens semânticos em `:root` (valores do tema claro de [DESIGN.md](../ux-system-tema-escuro-e-design/DESIGN.md)) e trocar hex por `var(--...)` nas três folhas; remover os 8 estilos inline de cor em favor de classes. Aplicar só os 4 ajustes de contraste do claro (11 + 11 + 8 + 18 ocorrências) e registrar a mudança visual mínima.
- **Verification:** captura antes e depois das telas principais sem diferença visível além dos ajustes de contraste; gate de CI que bloqueia hex novo fora do bloco de tokens.

### Slice 6 (`High`) — Seletor de tema e persistência na conta
- **Target:** `sql/alteracoes/`, `sql/schema.sql`, `ALTERACOES_DE_BANCO.md`, `usuarios`, service de perfil, novo endpoint `api_*.php` (CSRF), `LayoutService.php`, `header.php`, `login.php`, `cadastro.php`.
- **Fix:** coluna de preferência (`auto`, `claro`, `escuro`; padrão `auto`) com SQL idempotente e backup; leitura no service; gravação por endpoint; seletor na navbar e nas telas públicas; `data-tema` renderizado no servidor e cópia em `localStorage` para o PWA offline; `color-scheme` e `meta theme-color`.
- **Verification:** troca ao vivo sem recarregar; persiste entre dispositivos; sem flash na primeira pintura; falha de gravação mostra o toast e mantém o tema local.

### Slice 7 (`High`) — Tema escuro nos componentes
- **Target:** as três folhas CSS, `erp_dialogs.js`, modais, tabelas, campos, badges, KPIs, sidebar e navbar.
- **Fix:** bloco `[data-tema="escuro"]` com os valores `-dark` de DESIGN.md, `@media print` sempre claro, estados vazio, loading, erro, leitura e desabilitado nos dois temas.
- **Verification:** percorrer as 14 telas nos dois temas; todos os pares de DESIGN.md com razão calculada.

### Slice 8 (`Medium`) — Gráficos e cores de categoria
- **Target:** `dashboard.js`, `projecao.js`, `inv_painel.js`, `PerfilService.php`, `DashboardService.php`, `categorias.php`.
- **Fix:** ler tokens com `getComputedStyle` na renderização, destruir e recriar instâncias ao trocar de tema; derivar no escuro a cor de cada categoria (decisão do usuário: ajuste automático de luminosidade até 3:1 sobre `{colors.surface-dark}`, sem alterar `categorias.cor` no banco).
- **Verification:** os seis gráficos legíveis nos dois temas; categoria com cor escura visível no escuro.

### Slice 9 (`Medium`) — Acessibilidade AA
- **Target:** as três folhas CSS, `LayoutService.php`, modais e tabelas.
- **Fix:** `:focus-visible` global com anel dos tokens e revisão das 9 regras `outline`; `prefers-reduced-motion` e `forced-colors`; `aria-label` nos botões só de ícone; papéis ARIA em menus e modais.
- **Verification:** navegar uma tela de cada tipo só com teclado; verificador de contraste automatizado nos pares de tokens.

### Slice 10 (`Low`) — Resíduos da v1.0.0
- **Target:** `login.php`, `cadastro.php`, `app.js:540,542`, `cartoes.php`, `app.js:55`.
- **Fix:** dicas dos critérios de senha, bloqueio de duplo envio nas telas públicas, `.notif-vazio` canônico, limpeza de código morto, proteção do backdrop quando `ERP.confirm` está aberto; reconferir U-6 e U-7.
- **Verification:** teste manual nas telas públicas e na lista de avisos.
