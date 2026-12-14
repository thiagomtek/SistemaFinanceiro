---
title: 'Tema escuro na base: layout, navegação, cartões, tabelas, campos e botões'
type: feature
ticket: 'story-tema-escuro-na-base-layout-navegacao-cartoes-tabelas-campos'
created: '2026-12-11'
status: built
baseline_revision: '0ac1234fd4c4f525a419ce80abd69e4cde4c5e2e'
route: full
route_source: auto
risk: medium
review: none
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/mockups/previa-tema-escuro.html
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/servicos/LayoutService.php
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E07-REQ-10, E07-REQ-20, OKR-7, INV-1, INV-2, INV-3, INV-4, INV-5

**Problem:** As folhas base já têm tokens de cor só para o claro (histórias 1 a 3); o seletor de tema muda `data-tema`, mas nada muda na tela.

**Approach:** Bloco de tokens escuros em `admin_layout.css` com os valores de `DESIGN.md#colors`, aplicado a `:root[data-tema="escuro"]` e, sem JS, a `@media (prefers-color-scheme: dark)` com `:root:not([data-tema="claro"])`. Poucas trocas de `var()` em regras (valor idêntico no claro) para papéis que só o escuro diferencia.

## Boundaries & Constraints

**Always:** INV-1 (sem Docker, Caddy ou banco), INV-2 (PHP 7.4, CSS puro), INV-3 (nada de dados por perfil envolvido), INV-4 (suítes e gates verdes), INV-5 (nenhuma medida muda entre temas). Valores escuros só dentro de blocos `:root[...]`; o gate `validar_cores_css.sh` continua exigindo zero literal de cor fora deles. Tema claro idêntico ao da história 2 (regra a regra, com `var()` resolvido).

**Never:** alterar o tema claro; tocar `financeiro.css` (história 5: modais, estados, badges, módulos), gráficos e cores de categoria (história 6), transição/`prefers-reduced-motion` (história 7); `filter: invert()`; branco puro como texto ou preto puro como fundo no escuro; sombra decorativa em cartões.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E07-REQ-10 | Escuro explícito | `<html data-tema="escuro">` | Tokens `-dark` de DESIGN.md; `color-scheme: dark` | n/a |
| E07-REQ-10 | Automático, SO escuro, sem JS | sem `data-tema`, `prefers-color-scheme: dark` | Mesmo resultado do escuro | n/a |
| E07-REQ-10 | Automático, SO escuro, com JS | `data-tema="claro"` resolvido pelo script | Claro (escolha vence o SO) | n/a |
| E07-REQ-10 | Claro | qualquer | Computado idêntico à história 2 | n/a |
| E07-REQ-10 | Pares de contraste | tokens escuros da base | Razão ≥ meta de cada linha de DESIGN.md | Script falha com saída ≠ 0 |
| E07-REQ-20 | Gates | CLI Docker `php:7.4-cli` | `validar_php.sh`, `validar_js_embutido.sh`, `validar_cores_css.sh` com saída 0 | n/a |

</frozen-after-approval>

## Code Map

- `sistema/assets/css/admin_layout.css` -- `:root` (linhas 13 a 149) tem 170 tokens claros; adicionar os tokens novos (`--surface-raised`, `--field-bg`, `--text-on-inverse`) no claro e os dois blocos escuros após o `:root`; trocar `var()` em regras: hover de tabela (`bg-app` para `surface-raised`), fundo de campos (`.form-control`, `textarea`, `:focus`: `surface` para `field-bg`), texto sobre superfície escura (`.brand-link`, `.user-panel .info a`, `.nav-link:hover`, `.nav-arrow`, `.nav-treeview .nav-link:hover`: `text-on-accent` para `text-on-inverse`).
- `sistema/assets/css/erp_design_system.css` -- `.erp-modal .form-control`/`.erp-select-limite` (fundo: `field-bg`); `.erp-modal .modal-header`, `.modal-title`, `.close:hover` (texto: `text-on-inverse`, para não quebrar o cabeçalho que usa `surface-inverse`).
- `sistema/assets/css/financeiro.css` -- não editar (já tem `color-scheme` por `data-tema`/`prefers-color-scheme` da história 3).
- `tools/ci/validar_cores_css.sh` -- hoje só ignora `:root {`; passar a reconhecer `:root[...]` e `:root:not(...)` como bloco de tokens.
- `tools/ci/validar_tema_escuro.py` (novo) -- calcula contraste WCAG dos pares de DESIGN.md com os valores lidos do CSS, confere que os dois blocos escuros são idênticos e que o claro resolvido é igual ao de `0c53c45`.
- `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`, `sistema/documentacao/PADROES_INTERFACE.md` (seção 6: tokens escuros e regras).

## Tasks & Acceptance

**Execution:**
- [x] `admin_layout.css` -- tokens novos no claro (valor igual ao de quem substituem) e blocos escuros -- base do tema
- [x] `admin_layout.css`, `erp_design_system.css` -- trocas de `var()` listadas no Code Map -- papéis que só o escuro distingue
- [x] `tools/ci/validar_cores_css.sh` -- aceitar `:root[...]` -- gate verde com blocos escuros
- [x] `tools/ci/validar_tema_escuro.py` -- contraste, paridade dos blocos e equivalência do claro -- evidência reproduzível
- [x] versão, novidades, validações, padrões -- exigência do AGENTS.md

**Acceptance Criteria:**
- E07-REQ-10: WHEN `data-tema="escuro"`, the base stylesheets shall resolve every DESIGN.md `-dark` token to its exact hex.
- E07-REQ-10: WHEN `data-tema` is absent and the system prefers dark, the page shall resolve the same values.
- E07-REQ-10: WHEN dark renders cards, navbar, sidebar, fields and primary button, they shall use `surface-dark` + `border-dark`, `surface-dark`, `surface-inverse-dark`, `surface-sunken-dark` + `border-control-dark`, and `primary-text-on-dark` over `primary-dark`.
- E07-REQ-10: WHEN a dark pair of DESIGN.md renders, its calculated ratio shall meet its target.
- E07-REQ-20: WHEN the story finishes, `validar_php.sh`, `validar_js_embutido.sh`, `validar_cores_css.sh` shall exit 0 and version, novidades and validações shall be updated.

## Implementation Notes

- Plano aprovado pelo usuário via sessão coordenadora (autorização para seguir sem checkpoints). Implementado direto (sem subagente) e sem revisão formal (`review: none`).
- 131 tokens escuros em `admin_layout.css`: 25 de `DESIGN.md` com hex exato, 106 derivados por papel (incluindo `--surface-raised`, `--field-bg`, `--text-on-inverse`, `--text-on-accent` escuro).
- `.faixa-atual` (marca em `financeiro.css`) usa `--slate-800` (`#334155` no escuro) sobre trilha `--blue-300` (`#2b5d94`): contraste baixo; ajustar na história 7.5.
- Evidência: `tools/ci/validar_tema_escuro.py` (paridade, valores de DESIGN.md, contraste, equivalência do claro) e conferência no navegador (dashboard, usuários, lançamentos). Registrada em `VALIDACOES_FUNCIONALIDADES.md` v1.18.35.

## Plan Change Log

## Review Triage Log

## Design Notes

- **Escrita única, dois blocos:** CSS não compartilha declarações entre `[data-tema]` e `@media`; os blocos ficam lado a lado e o script falha se divergirem.
- **Tokens além de DESIGN.md (derivados, a validar com o usuário):** os 170 tokens de paleta (`blue-50`, `emerald-500`, `amber-800-text` etc.) não têm valor escuro em DESIGN.md. Regra: fundos tingidos (`-50/-100/-200`) viram tons escuros do mesmo matiz; preenchimentos de destaque (`-500/-600/-700`) e textos (`-text`) viram o `-dark` do status correspondente; sombras ≤ 8% e coloridas viram `transparent`; véus de modal seguem `rgba(2,6,23,0.7)`.
- **Texto sobre destaque:** `--text-on-accent` vira `#0b1220` no escuro (preenchimentos de destaque ficam claros, como o botão primário de DESIGN.md). Sobre superfícies escuras (sidebar, cabeçalho de modal) usa-se o novo `--text-on-inverse` (`#ffffff` no claro, `#f8fafc` no escuro).
- **Aceite visual parcial esperado:** modais (corpo/rodapé), badges, estados e módulos de `financeiro.css` herdam os tokens, mas só são ajustados na história 5; gráficos e categorias na 6.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: saída 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_js_embutido.sh` -- expected: saída 0
- `bash tools/ci/validar_cores_css.sh` -- expected: saída 0
- `python3 tools/ci/validar_tema_escuro.py` -- expected: saída 0 com razões impressas

**Manual checks (if no CLI):**
- Sistema rodando em `Escuro` e em `Automático` com SO escuro: dashboard, lançamentos e usuários sem bloco branco nem texto cinza-escuro sobre fundo escuro; claro igual ao anterior.
