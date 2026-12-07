---
id: 2
type: story
title: "Fluxo de Categorias, permissões em .modo-leitura e microcopy de Cenário"
parent: "epic-remediacao-ux"
covers: ["E06-REQ-03", "E06-REQ-04", "E06-REQ-05", "E06-REQ-11"]
okrs: ["OKR-6"]
invariants: ["INV-1", "INV-2", "INV-3", "INV-4"]
context:
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/categorias.php
  - sistema/lancamentos.php
  - sistema/cartoes.php
  - sistema/contas.php
  - sistema/cenario.php
  - sistema/assets/js/cenario.js
  - sistema/importar_extrato.php
  - sistema/importar_fatura.php
  - sistema/login.php
  - sistema/cadastro.php
  - sistema/projecao.php
after: [1]
refined: true
hitl: false
risk: medium
---

# Fluxo de Categorias, permissões em .modo-leitura e microcopy de Cenário

## Description

Executa o **Slice 2** da auditoria de UX: corrige o fluxo de criação e ordenação em Categorias (`U-1`, `U-2`), elimina exposição de ações em `.modo-leitura` (incluindo importações), ajusta a microcopy de Cenário (`U-3`) e melhora dicas de senha/submit público e legibilidade na Projeção (`U-4`, `U-5`, `U-6`).

## Requirements

- **E06-REQ-03 — Pré-seleção e filtro de pai em Categorias:** WHEN `+ Nova categoria` is clicked on `categorias.php`, the modal shall preselect the matching `tipo` and filter `pai_id` options.
- **E06-REQ-03 — Ordenação hierárquica em Categorias:** WHEN `categorias.php` table renders or sorts, the UI shall preserve parent-child grouping instead of mixing subcategories via flat alphabetical `data-sort`.
- **E06-REQ-04 — Ocultação de CTAs em `.modo-leitura`:** IF the user holds read-only permission, THEN `lancamentos.php`, `cartoes.php`, `contas.php`, and `cenario.php` shall hide edit CTAs.
- **E06-REQ-04 — Microcopy condicional em Cenário:** IF `#c-atualizar` is absent for non-admin users, THEN `cenario.js` shall omit *"Clique em Atualizar agora"* from empty and error messages.
- **E06-REQ-05 — Bloqueio de importações para leitores:** IF a read-only user opens `importar_extrato.php` or `importar_fatura.php`, THEN the UI shall display a clear permission warning and disable import submission.
- **E06-REQ-04 — Critérios de senha, proteção de submit e escaneabilidade:** WHEN `login.php`, `cadastro.php`, or `projecao.php` renders, the UI shall show password rules, lock submit buttons, and break dense prose.
- **E06-REQ-11 (OKR-6) — Validação de sintaxe e domínio:** WHEN Slice 2 edits complete, the builder shall pass `validar_php.sh`, `validar_js_embutido.sh`, and `testes_dominio.php`.

## Invariants & Boundaries

- Binding invariants: `INV-1` (VM compartilhada), `INV-2` (PHP 7.4+ / MariaDB 10.5), `INV-3` (`perfil_id()`), `INV-4` (suítes verdes antes e depois).
- Must not change: Regras de autorização no backend (`permissao_exigir()` nas APIs) ou lógica de cálculo em `*Service.php`.

## Verification

| Case / ID | Input / Condition | Expected Observable Output | Check Method |
| --- | --- | --- | --- |
| E06-REQ-03 | Clique em `+ Nova categoria` no card *Receitas* e ordenação na tabela | Modal abre com `Receita` selecionada, `pai_id` filtrado e hierarquia pai › filha preservada | Teste funcional na UI |
| E06-REQ-04 | Sessão com perfil `leitor` em `lancamentos.php`, `cartoes.php`, `contas.php`, `cenario.php` | Nenhum botão de importação, aplicação ou perfil/faixas visível | Teste com usuário leitor |
| E06-REQ-04 | Sessão não-admin em `cenario.php` sem dados | Mensagem não cita botão inexistente `#c-atualizar` | Teste funcional em `cenario.php` |
| E06-REQ-05 | Sessão `leitor` acessa `importar_extrato.php` e `importar_fatura.php` | Aviso de permissão exibido e envio bloqueado | Teste funcional na UI |
| E06-REQ-11 | `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` | Saída `0` sem erros | CLI Docker `php:7.4-cli` |

Verify: Testar criação de subcategoria de receita, acesso com usuário `leitor` sem CTAs expostos, e `cenario.php` com usuário não-admin.

## References

- parent — _bmad-output/initiative-organizacao-e-qualidade/tickets/epic-remediacao-ux/epic-remediacao-ux.md, section Requirements
- ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md, section Remediation backlog (Slice 2)
- design — sistema/documentacao/PADROES_INTERFACE.md
