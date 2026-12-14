---
id: 1
type: story
title: "Tokens de cor nas folhas base (admin_layout e erp_design_system), sem mudança visual"
parent: epic-tema-escuro-e-acessibilidade
covers: ["E07-REQ-01", "E07-REQ-20"]
okrs: ["OKR-7"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4", "INV-5"]
context:
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/assets/css/admin_layout.css
  - sistema/assets/css/erp_design_system.css
  - sistema/servicos/LayoutService.php
after: []
refined: true
hitl: false
risk: medium
---

# Tokens de cor nas folhas base (admin_layout e erp_design_system), sem mudança visual

## Description

Executa a primeira metade do **Slice 5** da auditoria v1.1.0 (achado D-1): cria a camada de tokens semânticos do tema claro em `:root` e migra `admin_layout.css` (227 hex) e `erp_design_system.css` (168 hex) para `var(--...)`, sem mudar nenhuma cor renderizada.

## Requirements

- **E07-REQ-01 — Tokens declarados:** WHEN `admin_layout.css` or `erp_design_system.css` loads, the `:root` block shall declare each light-theme semantic token of `DESIGN.md#colors`.
- **E07-REQ-01 — Papéis distintos para os 4 valores a corrigir:** WHEN a color literal serves text, link, success or warning text, or field border, the migration shall give each role its own token holding the current value.
- **E07-REQ-01 — Zero hex fora do bloco:** WHEN the migration finishes, `admin_layout.css` and `erp_design_system.css` shall contain no color literal outside the `:root` token block.
- **E07-REQ-01 — Valores preservados:** WHEN any screen renders in the light theme, each element shall keep the computed color, background and border it had before the migration.
- **E07-REQ-01 — Sem hex remanescente por exceção:** IF a color has no matching semantic token, THEN the builder shall add a role token and list it in the plan, never keep the literal.
- **E07-REQ-20 (OKR-7) — Validação e registro:** WHEN the story finishes, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh` and `testes_dominio.php`, and update `config_versao.php`, `config_novidades.php` and `VALIDACOES_FUNCIONALIDADES.md`.

## Invariants & Boundaries

- Binding invariants: `INV-1` (VM compartilhada), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (suítes verdes antes e depois), `INV-5` (tema só altera aparência).
- Must not change: nenhuma cor renderizada, medida ou regra de negócio; `financeiro.css`, JS e PHP ficam para as histórias 2 e 6; nenhum valor escuro nesta história.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E07-REQ-01 | `grep` de hex em `admin_layout.css` e `erp_design_system.css` fora de `:root` | 0 ocorrências | `grep` reproduzível, registrado na validação |
| E07-REQ-01 | Estilos computados de elementos-chave nas telas principais, antes e depois | Valores idênticos | Script de comparação de `getComputedStyle` ou capturas lado a lado |
| E07-REQ-01 | Tokens de `DESIGN.md#colors` do tema claro | Todos presentes em `:root` com o mesmo valor | Inspeção do bloco `:root` contra o front matter |
| E07-REQ-20 | `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` | Saída `0` sem erros | CLI Docker `php:7.4-cli` |

Verify: Em desenvolvimento, abrir dashboard, lançamentos e usuários antes e depois: nenhuma diferença visível, e `grep -c '#[0-9a-fA-F]\{3,8\}'` fora de `:root` nas duas folhas retorna 0.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-tema-escuro-e-acessibilidade/epic-tema-escuro-e-acessibilidade.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 5)
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/DESIGN.md#colors
- design — _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/EXPERIENCE.md#accessibility-floor
- standards — sistema/documentacao/PADROES_INTERFACE.md

## Notes

- Assumption: Os nomes dos tokens seguem as chaves de `DESIGN.md#colors` (`--bg-app`, `--surface`, `--text-muted` etc.), com prefixo comum definido no plano.
- Assumption: Valores com transparência (`rgba`) e gradientes também entram como tokens; o tratamento fica no plano e é listado ali.
- Risco: ~395 trocas em duas folhas compartilhadas por todas as telas. Uma troca errada muda cor de forma silenciosa, por isso a comparação de estilos computados é obrigatória, não opcional.
