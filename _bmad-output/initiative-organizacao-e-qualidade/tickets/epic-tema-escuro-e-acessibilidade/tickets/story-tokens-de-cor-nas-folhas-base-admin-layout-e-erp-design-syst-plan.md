---
title: 'Tokens de cor nas folhas base (admin_layout e erp_design_system), sem mudança visual'
type: refactor
ticket: 'story-tokens-de-cor-nas-folhas-base-admin-layout-e-erp-design-syst'
created: '2026-12-11'
status: built
baseline_revision: '536bd8d47bdfe3eb106c475127c4b8746d26fd4c'
route: oneshot
route_source: auto
risk: medium
review: none
review_source: pinned
lenses_ran: []
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E07-REQ-01, E07-REQ-20, OKR-7, INV-1, INV-2, INV-3, INV-4, INV-5

**Problem:** As duas folhas base têm 395 literais de cor e nenhum `var(--)`, o que impede o tema escuro.

**Approach:** Declarar tokens do tema claro em `:root` e trocar todo literal por `var(--token)` com o mesmo valor, sem mudar cor renderizada. Nada de valor escuro, `financeiro.css`, JS ou PHP de tela (histórias 7.2 e seguintes).

</frozen-after-approval>

## Implementation Notes

- Execução oneshot por script (transformação mecânica, classificada por propriedade: texto, fundo, borda, sombra). Script e cópias originais ficaram fora do repositório.
- Os 136 tokens ficam num único `:root` em `admin_layout.css`, que sempre carrega antes de `erp_design_system.css` (`LayoutService.php`, `login.php`) e de `financeiro.css`; `cadastro.php` só carrega `admin_layout.css`. Evita duplicar valores entre folhas.
- Tokens: nomes de `DESIGN.md#colors` onde há correspondência (`--surface`, `--bg-app`, `--text-muted`, `--primary`, `--danger-bg`...); demais como `<matiz>-<tom>` (ex.: `--emerald-500`), com sufixo `-text` quando o uso é cor de texto e prefixos `shadow-`, `overlay-`, `tint-`, `line-` para transparências (`--shadow-slate-900-10`).
- Papéis separados para os 4 valores a corrigir (mesmo valor atual): `--text-subtle` (#94a3b8), `--primary-text` (#0284c7 em texto), `--success-text-soft` (#16a34a), `--warning-text-soft` (#d97706), `--border-strong` (#cbd5e1, borda de campo). A correção de contraste é da história 7.2.
- Adicionados sem uso ainda: `--focus-ring`, `--neutral-bg`, `--primary-text-on`, para cobrir todos os tokens claros do DESIGN.md.
- `transparent` mantido (não depende de tema). CRLF e BOM originais preservados.
- Versão 1.18.32, novidades e `VALIDACOES_FUNCIONALIDADES.md` atualizados.

## Verification

**Commands:**
- `grep` de `#hex|rgb(a)|white` fora de `:root` nas duas folhas -- esperado: 0
- `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` -- esperado: saída 0 (obtido)

**Manual checks:** equivalência estática dos valores (var substituída pelo valor == original) obtida; capturas em navegador não feitas.
