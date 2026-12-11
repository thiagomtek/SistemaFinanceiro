---
title: 'Tokens em financeiro.css, estilos inline, contraste do claro e gate de CI'
type: feature
ticket: 'story-tokens-em-financeiro-css-estilos-inline-contraste-do-claro-e'
created: '2026-12-11'
status: built
baseline_revision: '8b68c6024062ce3073dae9a6aa63acadc8f793cb'
route: full
route_source: auto
risk: medium
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - sistema/documentacao/PADROES_INTERFACE.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E07-REQ-02, E07-REQ-03, E07-REQ-04, E07-REQ-05, E07-REQ-20; OKR-7; INV-1, INV-2, INV-3, INV-4, INV-5

**Problem:** `financeiro.css` (111 linhas com literais de cor) e 8 estilos inline em 6 telas PHP ainda têm cor fixa, bloqueando o tema escuro; o claro tem 4 pares abaixo de AA.

**Approach:** Reusar os tokens de `admin_layout.css` (criar só os que faltam), trocar os inline por classes, aplicar os 4 ajustes de contraste só no claro e criar um gate de CI (`tools/ci/validar_cores_css.sh`) contra literal de cor fora de `:root`.

## Boundaries & Constraints

**Always:** INV-1..INV-5; `admin_layout.css` carrega antes de `financeiro.css`; a única mudança visual do claro são os 4 ajustes de contraste, listados com razão em VALIDACOES_FUNCIONALIDADES.md; fundo de botão primário não muda.

**Never:** cores em JavaScript (história 6), valores escuros (história 4), `manifest.php`/`theme-color`, regra de negócio, `*Service.php`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E07-REQ-02 | CSS por tokens | grep de literal de cor fora de `:root` em financeiro.css | 0 ocorrências | — |
| E07-REQ-03 | Sem inline de cor estático | grep dos 6 PHP | 0 `style` com cor fixa | cor dinâmica de categoria/conta (`$est['cor']`) é dado do usuário e fica |
| E07-REQ-04 | Contraste do claro | 4 pares | texto ≥ 4,5:1, borda de campo ≥ 3:1 | — |
| E07-REQ-05 | Gate | hex fora de `:root` em uma das 3 folhas | falha com arquivo:linha | passa no estado final |

</frozen-after-approval>

## Code Map

- `sistema/assets/css/financeiro.css` -- 111 linhas com cor; sem bloco `:root`.
- `sistema/assets/css/admin_layout.css` -- `:root` com tokens; ajustes de valor de contraste.
- `sistema/assets/css/erp_design_system.css` -- usos de `--text-subtle` (ícone/placeholder) a repontar.
- `sistema/{cartoes,cenario,contas,index,investimentos,usuarios}.php` -- inline de cor.
- `tools/ci/validar_cores_css.sh`, `tools/ci/testes_ci_gates.sh`, `.github/workflows/ci.yml` -- gate.

## Tasks & Acceptance

**Execution:**
- [ ] Converter literais de `financeiro.css` para `var(--...)` (mesmo valor), criando tokens só se faltarem.
- [ ] Trocar inline estático de cor por classes em financeiro.css.
- [ ] Ajustes de contraste do claro (4 pares) e registro de cada uso.
- [ ] Gate de CI, teste e ci.yml; PADROES_INTERFACE.md; versão, novidades, validações.

**Acceptance Criteria:**
- E07-REQ-02/03/04/05/20 conforme matriz e comandos de Verification.

## Implementation Notes

Rota full por tamanho; implementada diretamente nesta sessão, sem subagentes.

## Design Notes

- Equivalência: resolver `var()` pelo `:root` e comparar regra a regra com o commit anterior; diferenças só nos ajustes de contraste.
- DESIGN.md dá `border-control` = `#94a3b8`, que mede 2,56:1 sobre branco (< 3:1 exigido pela história); ver nota em Implementation Notes ao implementar.

## Verification

**Commands:**
- `bash tools/ci/validar_cores_css.sh`, `bash tools/ci/testes_ci_gates.sh`, `bash tools/ci/validar_js_embutido.sh` -- expected: 0
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0

Decisões registradas na implementação: (1) `--border-control` passou de `#94a3b8` (2,56:1, contradiz o ≥3:1 da história) para `#8596ae` (3,01:1); DESIGN.md precisa acompanhar. (2) Os 4 ajustes foram aplicados por valor de token (`--primary-text`, `--success-text-soft`, `--warning-text-soft`, `--border-control`) e por repontar usos claros de `--text-subtle`/`--border-strong`; lista completa em VALIDACOES_FUNCIONALIDADES.md (v1.18.33). (3) Cores dinâmicas de categoria/conta ficam inline (história 7.6). Sem revisão formal por subagentes; verificação por equivalência estática e testes.
