---
id: 6
type: story
title: "Gráficos e cores de categoria legíveis nos dois temas"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-14", "E07-REQ-15", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5", "INV-6"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/js/dashboard.js
  - sistema/assets/js/projecao.js
  - sistema/assets/js/inv_painel.js
  - sistema/assets/js/erp_dialogs.js
  - sistema/servicos/PerfilService.php
  - sistema/servicos/DashboardService.php
  - sistema/categorias.php
  - sistema/index.php
  - sistema/projecao.php
  - sistema/investimentos.php
after: [5]
refined: true
hitl: false
risk: medium
---

# Gráficos e cores de categoria legíveis nos dois temas

## Description

Executa o **Slice 8** da auditoria v1.1.0: os seis gráficos leem cores dos tokens do tema ativo e são recriados ao trocar de tema, e as cores de categoria do usuário são ajustadas no escuro até 3:1, sem tocar em `categorias.cor`.

## Requirements

- **E07-REQ-14 — Cores por tokens:** WHEN `dashboard.js`, `projecao.js` or `inv_painel.js` renders a chart, it shall read series, grid, axis, legend and tooltip colors from the active tokens with `getComputedStyle`.
- **E07-REQ-14 — Sem hex em gráficos:** WHEN the story finishes, the three scripts shall hold no color literal other than the documented fallback.
- **E07-REQ-14 — Recriação ao trocar:** WHEN the theme changes, each chart shall be destroyed and recreated with the tokens of the new theme.
- **E07-REQ-14 — Modo Automático:** WHEN the system theme changes while the choice is `auto`, the charts shall update the same way.
- **E07-REQ-14 — Seis gráficos:** WHEN the story finishes, the six charts of the dashboard, projection and investment panel shall remain legible in both themes.
- **E07-REQ-15 — Ajuste no escuro:** WHEN the dark theme shows a category color with contrast below 3:1 over `{colors.surface-dark}`, the UI shall raise its HSL lightness stepwise until 3:1.
- **E07-REQ-15 — Matiz e saturação:** WHEN the UI adjusts a category color, it shall keep hue and saturation.
- **E07-REQ-15 — Onde vale:** WHEN a category dot, chart slice or other category marker renders in the dark theme, it shall use the adjusted color.
- **E07-REQ-15 — Tema claro:** WHEN the light theme renders a category color, the UI shall use the stored value.
- **E07-REQ-15 — Banco intacto:** IF the user changes or saves a category, THEN the system shall store the chosen color and never the adjusted one.
- **E07-REQ-15 — Regra única:** WHEN several screens adjust a category color, they shall call one shared function.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` and the gate of story 2, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1`, `INV-2`, `INV-3`, `INV-4`, `INV-5`, `INV-6` (cor de categoria intacta no banco).
- Must not change: dados exibidos nos gráficos, regras de `DashboardService.php` e `PerfilService.php`; tema claro dos gráficos (valores iguais ao atual, exceto os ajustes de contraste da história 2); o valor `#64748b` padrão e a paleta padrão gravados.
- Cores padrão do PHP (D-4) só mudam se necessário para legibilidade; nunca o dado já gravado.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-14 | Alternar o tema em `index.php`, `projecao.php` e `investimentos.php` | Seis gráficos legíveis; grade, eixos, legenda e tooltip no tema ativo | Teste manual |
| E07-REQ-14 | Trocar o tema do sistema com `Automático` | Gráficos acompanham sem recarregar | Emulação de `prefers-color-scheme` |
| E07-REQ-14 | `grep` de hex em `dashboard.js`, `projecao.js`, `inv_painel.js` | Só o fallback documentado | `grep` reproduzível |
| E07-REQ-15 | Categoria `#1e293b` no escuro | Cor exibida ≥ 3:1 sobre `#111a2c`, mesmo matiz | Cálculo WCAG e inspeção |
| E07-REQ-15 | Salvar categoria com o escuro ativo | `categorias.cor` igual ao escolhido | Consulta ao banco de teste |
| E07-REQ-15 | Mesma categoria no claro | Valor guardado | Inspeção |
| E07-REQ-20 | Validadores e gate | Saída `0` | CLI Docker `php:7.4-cli` |

Verify: Criar uma categoria `#1e293b`, abrir o dashboard no escuro: bolinha e fatia visíveis; conferir no banco que `categorias.cor` continua `#1e293b` e que os seis gráficos mudam de tema sem recarregar.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 8)
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#components
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#cores-de-categoria-definidas-pelo-usuário
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#component-patterns
- standards — sistema/documentacao/PADROES_INTERFACE.md

## Notes

- Assumption: O ajuste de categoria roda no navegador (função compartilhada em `app.js` ou módulo comum), porque o tema muda ao vivo sem recarregar; o PHP continua entregando o valor guardado. Onde a função mora fica para o plano.
- Assumption: "Seis gráficos" segue a contagem da auditoria (`dashboard.js`, `projecao.js`, `inv_painel.js`); o plano lista cada instância encontrada.
- Dependência de fonte: a função precisa dos tokens do tema escuro da história 4 para ler `{colors.surface-dark}`.
