---
id: 2
type: story
title: "Tokens em financeiro.css, estilos inline, contraste do claro e gate de CI contra hex novo"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-02", "E07-REQ-03", "E07-REQ-04", "E07-REQ-05", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/financeiro.css
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/cartoes.php
  - sistema/cenario.php
  - sistema/contas.php
  - sistema/index.php
  - sistema/investimentos.php
  - sistema/usuarios.php
  - tools/ci/validar_repositorio.sh
  - tools/ci/testes_ci_gates.sh
  - .github/workflows/ci.yml
after: [1]
refined: true
hitl: false
risk: medium
---

# Tokens em financeiro.css, estilos inline, contraste do claro e gate de CI contra hex novo

## Description

Executa a segunda metade do **Slice 5** da auditoria v1.1.0 (D-1, D-3 e contraste do claro): migra `financeiro.css` (164 hex), troca os 8 estilos inline de cor por classes, aplica os 4 ajustes de contraste do tema claro e ativa um gate de CI contra hex novo.

## Requirements

- **E07-REQ-02 — `financeiro.css` por tokens:** WHEN `financeiro.css` loads, it shall contain no color literal outside the `:root` token block.
- **E07-REQ-03 — Inline por classes:** WHEN `cartoes.php`, `cenario.php`, `contas.php`, `index.php`, `investimentos.php` or `usuarios.php` render, they shall carry no inline `style` with a color.
- **E07-REQ-04 — Texto atenuado:** WHEN the light theme renders muted text, its color shall be `{colors.text-muted}` with ratio of at least 4.5:1 over white.
- **E07-REQ-04 — Primário como texto:** WHEN the light theme renders primary-colored text smaller than large size, its color shall reach 4.5:1 over its background.
- **E07-REQ-04 — Verde e laranja como texto:** WHEN the light theme renders success or warning text, it shall use `{colors.success}` or `{colors.warning}`.
- **E07-REQ-04 — Borda de campo:** WHEN the light theme renders a field border, it shall use `{colors.border-control}` with ratio of at least 3:1.
- **E07-REQ-04 — Mudança visual registrada:** WHEN the contrast adjustments finish, the builder shall list each changed use and its new ratio in `VALIDACOES_FUNCIONALIDADES.md`.
- **E07-REQ-05 — Gate de CI:** IF a color literal appears outside the token block in the three stylesheets, THEN the CI gate shall fail with the file and line.
- **E07-REQ-05 — Gate verde no estado final:** WHEN the story finishes, the gate shall pass on the repository and run in `.github/workflows/ci.yml`.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh` and the affected `testes_*.php`, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1`, `INV-2`, `INV-3`, `INV-4`, `INV-5`.
- Must not change: nenhuma cor além dos 4 ajustes de contraste; cores em JavaScript (história 6), valores escuros (história 4) e `manifest.php`/`theme-color` (D-7, mantidos).
- Doc: `PADROES_INTERFACE.md` passa a descrever a camada de tokens e a regra "sem hex fora do bloco".

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-02 | `grep` de hex em `financeiro.css` fora de `:root` | 0 ocorrências | `grep` reproduzível |
| E07-REQ-03 | `grep` de `style=".*color` nos 6 arquivos de D-3 | 0 ocorrências com cor | `grep` reproduzível |
| E07-REQ-04 | Os 4 pares do claro de `DESIGN.md#contraste-verificado-wcag-2x-calculado` | Razões 4,5:1 (texto) e 3:1 (borda), calculadas | Cálculo WCAG anexado à validação |
| E07-REQ-05 | Hex inserido de propósito em uma folha | Gate falha indicando arquivo e linha | Teste em `tools/ci/testes_ci_gates.sh` |
| E07-REQ-05 | Repositório no estado final | Gate passa | Execução local e no `ci.yml` |
| E07-REQ-20 | `validar_php.sh`, `validar_js_embutido.sh`, `testes_*.php` afetadas | Saída `0` | CLI Docker `php:7.4-cli` |

Verify: Capturas antes e depois das telas principais mostram só os ajustes de contraste; inserir `#123456` em `financeiro.css` faz o gate falhar e removê-lo o faz passar.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 5) e Prontidão para o tema escuro (D-1, D-3)
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#colors
- standards — sistema/documentacao/PADROES_INTERFACE.md

## Notes

- Assumption: O gate é um script novo em `tools/ci/` chamado por `ci.yml` e coberto por `testes_ci_gates.sh`; nome e detalhes ficam no plano.
- Assumption: O cálculo de contraste anexado à validação vira base do verificador automatizado da história 7.
- Assumption: O texto primário pequeno do claro usa um valor com 4,5:1 (a tabela de `DESIGN.md` sugere `#0369a1`) ou reserva `#0284c7` só para fundos; o plano escolhe e registra. O fundo de botões primários não muda.
- Risco: 8 arquivos PHP de tela e 4 ajustes de cor que mudam a aparência do claro. O ajuste não pode alterar o fundo de botões primários, só texto pequeno.
