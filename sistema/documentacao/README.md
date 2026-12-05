# Documentação do Sistema Financeiro

Índice da documentação técnica, arquitetural e operacional do projeto.

## Contexto Agêntico e Planejamento (Raiz do Repositório)

| Documento | Quando consultar |
|---|---|
| [AGENTS.md](../../AGENTS.md) | Regras de governança, idioma, comandos Docker e convenções carregadas em toda sessão |
| [Iniciativa ativa (BMad)](../../_bmad-output/initiative-organizacao-e-qualidade/initiative-organizacao-e-qualidade.md) | Épicos, OKRs, invariantes e backlog priorizado de melhorias |
| [Diagnóstico de Prontidão Agêntica](../../_bmad-output/agent-readiness-sistema-financeiro/agent-readiness-sistema-financeiro.md) | Telemetria do repositório, decisões `AD-1`..`AD-3` e plano de remediação |

## Documentos Vivos (Referência Contínua)

| Documento | Quando consultar |
|---|---|
| [PADROES_ARQUITETURA_E_CODIGO.md](PADROES_ARQUITETURA_E_CODIGO.md) | Ao criar ou alterar telas, endpoints `api_*.php`, `servicos/*Service.php`, acesso a banco, segurança ou CI |
| [PADROES_INTERFACE.md](PADROES_INTERFACE.md) | Ao criar ou alterar UI, KPIs, tabelas, formulários, modais, gráficos ou CSS/JS |
| [REQUISITOS_E_REGRAS_DE_NEGOCIO.md](REQUISITOS_E_REGRAS_DE_NEGOCIO.md) | Antes de alterar cálculos, fluxos de lançamento, faturas, investimentos, cenário ou importação |
| [DOCUMENTACAO_TECNICA.md](DOCUMENTACAO_TECNICA.md) | Visão de infraestrutura (`fin_app`, `fin_db`, Caddy), modelo de dados e módulos implementados |
| [DICIONARIO_DADOS.md](DICIONARIO_DADOS.md) | Referência completa das 21 tabelas de `sql/schema.sql` (colunas, tipos, defaults, chaves, índices, FKs e escopo `perfil_id`) |
| [ALTERACOES_DE_BANCO.md](ALTERACOES_DE_BANCO.md) | Ao criar ou aplicar migrações em `sql/alteracoes/` e `sql/schema.sql` (inclui regra de autorização/backup em produção) |
| [VALIDACOES_FUNCIONALIDADES.md](VALIDACOES_FUNCIONALIDADES.md) | Ao registrar evidências de validação após alterações em `sistema/`, `sql/` ou `docker/` |

## Registros Históricos / Pontuais

| Documento | Assunto |
|---|---|
| [PWA_E_NOTIFICACOES_20261101.md](PWA_E_NOTIFICACOES_20261101.md) | Implantação de PWA e notificações push |
