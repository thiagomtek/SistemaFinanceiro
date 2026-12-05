---
tracker_id: ""
type: initiative
title: "Organização, Qualidade e Validação Contínua do Sistema Financeiro"
okrs: [OKR-1, OKR-2, OKR-3, OKR-4]
sources:
  - _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - README.md
companions:
  - _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md
risk: medium
---

# Organização, Qualidade e Validação Contínua do Sistema Financeiro

## Description

Iniciativa para estruturar DevOps/CI, banco de dados, padrões de código/interface, modularização de serviços e backlog de melhorias e validação de todos os módulos do `sistemaFinanceiro`, mantendo intacta a arquitetura de publicação compartilhada na VM (`fin_app`, `fin_db`, Caddy).

## Outcome

O time e os agentes passam a desenvolver, validar e evoluir todos os módulos do `sistemaFinanceiro` com portões automáticos de CI, documentação enxuta, banco documentado e histórias prontas para execução sem depender do repositório do ERP.

## OKRs

| ID | Measure | Baseline | Passable | Good | Excellent | How Measured | Owning Children |
| --- | --- | --- | --- | --- | --- | --- | --- |
| OKR-1 | Cobertura de portões automáticos no CI | `validar_php.sh` + 14 suítes SQLite | `validar_repositorio.sh` e `validar_js_embutido.sh` ativos | + job MariaDB 10.5 no CI e `bd.php` endurecido | + teste estrutural de CSRF/`$API_JSON` e `Cache-Control: no-store` | Execução de `.github/workflows/ci.yml` e `tools/ci/` | `epic-ci-e-seguranca` |
| OKR-2 | Higiene de documentação e banco | Docs ~196 KB (2 >50 KB), sem dicionário de dados | `MIGRACAO` consolidado, `README.md` alinhado e histórico antigo de `VALIDACOES` arquivado | + `REQUISITOS` particionado e `DICIONARIO_DADOS.md` completo | 100% das tabelas documentadas e índice sem arquivos >50 KB | Tamanho em `sistema/documentacao/` e cobertura de `sql/schema.sql` | `epic-banco-e-documentacao` |
| OKR-3 | Modularidade e cobertura de testes | `ExtratoService.php` com 1.143 linhas; 14 suítes SQLite | `ExtratoService.php` modularizado com fachada e `testes_extrato.php` verde | + revisão de lacunas nas 14 suítes `testes_*.php` | Todos os serviços no escopo <500 linhas com validação registrada | Linhas por serviço e `tools/ci/testes_*.php` | `epic-modularizacao-e-validacao` |
| OKR-4 | Alinhamento de UI e entrega P3 | 4 pendências de UI + 5 itens P3 | Tooltips, ordenação, paginação e switches aplicados | + 3 itens P3 entregues e validados | 100% da UI alinhada e os 5 itens P3 entregues e validados | `PADROES_INTERFACE.md` e `VALIDACOES_FUNCIONALIDADES.md` | `epic-ui-e-pendencias-p3` |

## Capabilities

| ID | Capability / Workstream | Owning Children | OKRs Moved |
| --- | --- | --- | --- |
| CAP-1 | CI, Segurança, Banco `bd.php` e Qualidade de Código | `epic-ci-e-seguranca` | OKR-1 |
| CAP-2 | Dicionário de Dados e Higiene da Documentação Viva | `epic-banco-e-documentacao` | OKR-2 |
| CAP-3 | Modularização de Serviços e Validação dos Módulos | `epic-modularizacao-e-validacao` | OKR-3 |
| CAP-4 | Alinhamento de UI ao Padrão e Pendências P3 | `epic-ui-e-pendencias-p3` | OKR-4 |

## Invariants

- **INV-1 — Preservação da publicação em produção:** Nenhuma tarefa desta iniciativa deve derrubar serviços na VM compartilhada nem alterar a arquitetura `Caddy -> fin_app -> fin_db`.
- **INV-2 — Compatibilidade de runtime:** Todo código PHP deve permanecer compatível com PHP 7.4+ e todo SQL compatível com MariaDB 10.5.
- **INV-3 — Isolamento por perfil:** Toda consulta e mutação de dados de negócio deve permanecer escopada por `perfil_id()` (exceto tabelas globais como `usuarios` e `SELECT` no ERP `tagcomercio`).
- **INV-4 — Portão de testes antes de refatorar:** Nenhuma alteração estrutural ou modularização ocorre sem que as suítes `tools/ci/testes_*.php` correspondentes estejam verdes antes e depois.

## Done when

- Todos os 4 épicos (`CAP-1` a `CAP-4`) entregues e validados sem regressão nas 14 suítes `tools/ci/testes_*.php`.
- CI executando `validar_php.sh`, `validar_repositorio.sh`, `validar_js_embutido.sh`, `testes_seguranca.php` e validação de schema/migrações em MariaDB 10.5 (`OKR-1`).
- `DICIONARIO_DADOS.md` publicado, `README.md` alinhado e documentação pesada reorganizada (`OKR-2`).
- `ExtratoService.php` modularizado (`OKR-3`) e alinhamento de UI + pendências P3 concluídos com registro em `VALIDACOES_FUNCIONALIDADES.md` (`OKR-4`).

## Boundaries

- Non-goal: Alterar o modelo de publicação na VM, reiniciar Caddy/Docker/VM, ou migrar serviços existentes para classes estáticas (`AD-1`).
- Non-goal: Escrever nas tabelas do `Sistema-ERP` (`tagcomercio`).
- Touch point: `sql/schema.sql` e `sql/alteracoes/` — fonte de verdade do schema; owner: `epic-banco-e-documentacao`.

## References

- [companion — _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md]
- [standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md]
- [design — sistema/documentacao/PADROES_INTERFACE.md]

## Notes

- Decision (2026-12-05): Usuário aprovou manter arquitetura de publicação atual e focar em melhorias e validação de todos os módulos, iniciando pela organização em BMad (`agent-readiness` finalizado e revisado via `bmad-review`).
