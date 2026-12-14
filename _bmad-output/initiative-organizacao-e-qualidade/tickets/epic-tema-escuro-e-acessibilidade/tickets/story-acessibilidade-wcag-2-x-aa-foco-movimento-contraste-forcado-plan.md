---
title: 'Acessibilidade WCAG 2.x AA: foco, movimento, contraste forçado e ARIA'
type: feature
ticket: 'story-acessibilidade-wcag-2-x-aa-foco-movimento-contraste-forcado'
created: '2026-12-11'
status: built
baseline_revision: 'b937ddaa56d147d47284156e2850cd7d2bea5dce'
route: oneshot
route_source: auto
risk: medium
review: none
review_source: pinned
lenses_ran: []
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - sistema/documentacao/PADROES_INTERFACE.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E07-REQ-16, E07-REQ-17, E07-REQ-18, E07-REQ-20; OKR-7; INV-1, INV-2, INV-3, INV-4, INV-5

**Problem:** Auditoria v1.1.0 A-1 a A-5: 9 regras `outline: none/0` sem substituto garantido, `prefers-reduced-motion` só em financeiro.css, sem `forced-colors`, botões só de ícone dependendo de JS/`title` para o nome acessível.

**Approach:** Anel global `:focus-visible` (2px, token focus-ring), substitutos nas 9 regras, movimento reduzido e contraste forçado nas três folhas, transição ≤150ms só de fundo/cor na troca de tema, `aria-label` estático nos botões só de ícone e ARIA em modais dinâmicos/menus; gate de CI reproduzível. Sem mudar layout, medidas nem regras de negócio; claro idêntico exceto o anel.

</frozen-after-approval>

## Implementation Notes

Rota oneshot por decisão autônoma (mudança transversal porém mecânica). Verificador de contraste de pares já existe (validar_tema_escuro.py, história 2/4).

## Verification

- validar_php.sh, validar_js_embutido.sh, validar_cores_css.sh, validar_tema_escuro.py, testes_cores_tema.js, testes_dominio/seguranca/http, novo gate validar_acessibilidade.sh.

## Review Triage Log

Revisão por subagente não executada nesta sessão autônoma; autorrevisão do diff e gate novo (`validar_acessibilidade.py`) no lugar. Evidência completa em `VALIDACOES_FUNCIONALIDADES.md` (v1.18.38). Sem achados fora de escopo corrigidos.
