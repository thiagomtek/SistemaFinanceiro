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
| [REQUISITOS_E_REGRAS_DE_NEGOCIO.md](REQUISITOS_E_REGRAS_DE_NEGOCIO.md) | Índice mestre das 86 regras `RN-*`, requisitos funcionais/não funcionais e links para os domínios em `requisitos/` |
| [DOCUMENTACAO_TECNICA.md](DOCUMENTACAO_TECNICA.md) | Visão de infraestrutura (`fin_app`, `fin_db`, Caddy), modelo de dados e módulos implementados |
| [DICIONARIO_DADOS.md](DICIONARIO_DADOS.md) | Referência completa das 21 tabelas de `sql/schema.sql` (colunas, tipos, defaults, chaves, índices, FKs e escopo `perfil_id`) |
| [ALTERACOES_DE_BANCO.md](ALTERACOES_DE_BANCO.md) | Ao criar ou aplicar migrações em `sql/alteracoes/` e `sql/schema.sql` (inclui regra de autorização/backup em produção) |
| [VALIDACOES_FUNCIONALIDADES.md](VALIDACOES_FUNCIONALIDADES.md) | Validações recentes (`v1.15.0` em diante) e índice para o histórico em `validacoes_historico/` |

## Requisitos e Regras de Negócio por Domínio (`requisitos/`)

| Documento | Escopo |
|---|---|
| [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) | Núcleo Mobills, `RN-01` a `RN-24`, `RF-01` a `RF-32`, `RNF-01` a `RNF-08`, carga inicial e decisões `D-01` a `D-07` |
| [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) | Investimentos, CDI, extratos e projeção (`RN-I1`–`RN-I9`, `RN-E1`–`RN-E12`, `RN-P1`–`RN-P3`, `RN-25`–`RN-31`, `RN-32` histórico, `RN-36`–`RN-43`) |
| [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) | Risco frente à Selic, cenário macro/inflação e sugestões por classe (`RN-44` a `RN-49f`) |
| [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) | Notificações push (`RN-32`–`RN-35`), cadastro público, administrador único e segurança (`RN-50`–`RN-53`) |

## Registros Históricos / Pontuais

| Documento | Assunto |
|---|---|
| [VALIDACOES_v1.0_a_v1.12.md](validacoes_historico/VALIDACOES_v1.0_a_v1.12.md) | Histórico de validações das versões `v1.0.0` a `v1.12.1` (28 entradas) |
| [VALIDACOES_v1.13_a_v1.14.md](validacoes_historico/VALIDACOES_v1.13_a_v1.14.md) | Histórico de validações das versões `v1.13.0` a `v1.14.6` (19 entradas) |
| [PWA_E_NOTIFICACOES_20261101.md](PWA_E_NOTIFICACOES_20261101.md) | Implantação de PWA e notificações push |
