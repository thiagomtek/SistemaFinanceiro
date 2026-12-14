---
tracker_id: ""
type: initiative
title: "Organização, Qualidade e Validação Contínua do Sistema Financeiro"
okrs: [OKR-1, OKR-2, OKR-3, OKR-4, OKR-5, OKR-6, OKR-7]
sources:
  - _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-system-tema-escuro-e-design/ux-system-tema-escuro-e-design.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - README.md
companions:
  - _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md
  - _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md
risk: medium
status: done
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
| OKR-5 | Resolução dos bugs da revisão de código | 62 achados (14 `high`, 45 `medium`, 3 `low`) | 14 bugs `high` corrigidos com testes | + correções `medium` de serviços/telas/CLI entregues | Todos os 62 achados resolvidos com suítes HTTP/JS/PHP verdes | `revisao-bugs-sistema-financeiro.md` e `tools/ci/testes_*.php` | `epic-correcao-bugs-revisao` |
| OKR-6 | Remediação dos achados da auditoria de UX | Veredicto `Friction` em 4 fatias (mobile/sufixos, categorias/leitura/microcopy, estados vazios/loading/erro, tokens/KPIs/badges) | Fatias 1 e 2 (`High`) entregues sem overflow mobile ou vazamento em `.modo-leitura` | + Fatia 3 (`.erp-empty-state`, `ERP.btnLoading`, tratamento de erro) entregue | Todas as 4 fatias entregues com lint PHP/JS verde e registro em `VALIDACOES_FUNCIONALIDADES.md` | `ux-audit-sistema-financeiro.md` e `tools/ci/validar_*.sh` | `epic-remediacao-ux` |
| OKR-7 | Prontidão e entrega do tema escuro com acessibilidade AA | 0 `var(--...)`, ~560 hex em 3 folhas CSS, sem tema escuro, acessibilidade `Friction` | Tokens em 100% das folhas com gate de CI, contraste do claro em AA e seletor com persistência na conta | + tema escuro completo, gráficos e cores de categoria nos dois temas | + acessibilidade AA e resíduos da v1.0.0 fechados, 14 telas conferidas nos dois temas | Gate de CI de hex, cálculo de contraste dos pares de tokens e `ux-audit-sistema-financeiro.md` | `epic-tema-escuro-e-acessibilidade` |

## Capabilities

| ID | Capability / Workstream | Owning Children | OKRs Moved |
| --- | --- | --- | --- |
| CAP-1 | CI, Segurança, Banco `bd.php` e Qualidade de Código | `epic-ci-e-seguranca` | OKR-1 |
| CAP-2 | Dicionário de Dados e Higiene da Documentação Viva | `epic-banco-e-documentacao` | OKR-2 |
| CAP-3 | Modularização de Serviços e Validação dos Módulos | `epic-modularizacao-e-validacao` | OKR-3 |
| CAP-4 | Alinhamento de UI ao Padrão e Pendências P3 | `epic-ui-e-pendencias-p3` | OKR-4 |
| CAP-5 | Correção de Bugs e Endurecimento Pós-Revisão | `epic-correcao-bugs-revisao` | OKR-5 |
| CAP-6 | Remediação de UX, Responsividade Mobile e Consistência Visual | `epic-remediacao-ux` | OKR-6 |
| CAP-7 | Tema Escuro e Acessibilidade AA | `epic-tema-escuro-e-acessibilidade` | OKR-7 |

## Invariants

- **INV-1 — Preservação da publicação em produção:** Nenhuma tarefa desta iniciativa deve derrubar serviços na VM compartilhada nem alterar a arquitetura `Caddy -> fin_app -> fin_db`.
- **INV-2 — Compatibilidade de runtime:** Todo código PHP deve permanecer compatível com PHP 7.4+ e todo SQL compatível com MariaDB 10.5.
- **INV-3 — Isolamento por perfil:** Toda consulta e mutação de dados de negócio deve permanecer escopada por `perfil_id()` (exceto tabelas globais como `usuarios`).
- **INV-4 — Portão de testes antes de refatorar:** Nenhuma alteração estrutural ou modularização ocorre sem que as suítes `tools/ci/testes_*.php` correspondentes estejam verdes antes e depois.

## Done when

- Todos os 4 épicos (`CAP-1` a `CAP-4`) entregues e validados sem regressão nas 14 suítes `tools/ci/testes_*.php`.
- CI executando `validar_php.sh`, `validar_repositorio.sh`, `validar_js_embutido.sh`, `testes_seguranca.php` e validação de schema/migrações em MariaDB 10.5 (`OKR-1`).
- `DICIONARIO_DADOS.md` publicado, `README.md` alinhado e documentação pesada reorganizada (`OKR-2`).
- `ExtratoService.php` modularizado (`OKR-3`) e alinhamento de UI + pendências P3 concluídos com registro em `VALIDACOES_FUNCIONALIDADES.md` (`OKR-4`).
- Correção dos 62 achados da revisão de código (`OKR-5`) e remediação das 4 fatias da auditoria de UX (`OKR-6`) concluídas e validadas.
- Tema Automático/Claro/Escuro com preferência na conta e acessibilidade WCAG 2.x AA entregues e validados nos dois temas (`OKR-7`, `CAP-7`).

## Boundaries

- Non-goal: Alterar o modelo de publicação na VM, reiniciar Caddy/Docker/VM, ou migrar serviços existentes para classes estáticas (`AD-1`).
- Touch point: `sql/schema.sql` e `sql/alteracoes/` — fonte de verdade do schema; owner: `epic-banco-e-documentacao`.

## References

- [companion — _bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md]
- [standards — sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md]
- [design — sistema/documentacao/PADROES_INTERFACE.md]
- [research — _bmad-output/initiative-organizacao-e-qualidade/research-seguranca-autenticacao-bd-e-apis/research-seguranca-autenticacao-bd-e-apis.md]
- [research — _bmad-output/initiative-organizacao-e-qualidade/research-nucleo-financeiro-e-servicos/research-nucleo-financeiro-e-servicos.md]
- [research — _bmad-output/initiative-organizacao-e-qualidade/research-modulos-avancados-crons-e-erp/research-modulos-avancados-crons-e-erp.md]
- [research — _bmad-output/initiative-organizacao-e-qualidade/research-sql-docker-e-testes-ci/research-sql-docker-e-testes-ci.md]
- [review — _bmad-output/initiative-organizacao-e-qualidade/revisao-bugs-sistema-financeiro.md]
- [decisions — _bmad-output/initiative-organizacao-e-qualidade/duvidas-revisao-codigo.md]
- [ux-audit — _bmad-output/initiative-organizacao-e-qualidade/ux-audit-sistema-financeiro/ux-audit-sistema-financeiro.md]

## Notes

- Decision (2026-12-05): Usuário aprovou manter arquitetura de publicação atual e focar em melhorias e validação de todos os módulos, iniciando pela organização em BMad (`agent-readiness` finalizado e revisado via `bmad-review`).
- Decision (2026-12-06): Auditoria de UX (`ux-audit-sistema-financeiro.md`) adotada na iniciativa com novo épico `epic-remediacao-ux` (`CAP-6` / `OKR-6`) convertendo as 4 fatias de remediação em histórias refinadas para `bmad-build`.
- Decision (2026-12-11): Reauditoria de UX v1.1.0 e sistema de design do tema escuro (`DESIGN.md`, `EXPERIENCE.md`) adotados na iniciativa com novo épico `epic-tema-escuro-e-acessibilidade` (`CAP-7` / `OKR-7`), com 8 histórias que cobrem os slices 5 a 10. Meta WCAG 2.x AA, decidida pelo usuário, passa a estar no escopo.
- Decision (2026-12-11): O `Done when` da iniciativa foi ampliado com o `OKR-7`; o `status: done` da iniciativa deixa de valer enquanto o épico 7 estiver aberto (o rollup vem de `tickets.py status`).
