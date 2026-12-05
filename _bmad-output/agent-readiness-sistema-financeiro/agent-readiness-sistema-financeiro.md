---
title: "Prontidão Agêntica — sistemaFinanceiro"
template: agent-readiness
version: 1.0.0
category: codebase-readiness
status: final
created: "2026-12-05"
updated: "2026-12-05"
mode: fast
sources:
  - AGENTS.md
  - .github/workflows/ci.yml
  - composer.json
  - sistema/bd.php
  - sistema/api_cenario_perfil.php
  - sistema/documentacao/DOCUMENTACAO_TECNICA.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/documentacao/PADROES_INTERFACE.md
  - sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md
  - sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md
---

# Prontidão Agêntica — sistemaFinanceiro

## Executive scorecard

**Veredito geral:** **Adequado com atritos localizados.** O núcleo de domínio e a suíte SQLite em memória funcionam bem (`validar_php.sh` e `testes_dominio.php` passando). Os principais atritos são documentação pesada (`VALIDACOES_FUNCIONALIDADES.md` ~100 KB), serviços monolíticos (`ExtratoService.php` com 1.143 linhas) e lacunas de CI (sem validação de JS embutido, checagem de segredos ou MariaDB 10.5).

| Dimensão | Nota | Principal achado |
|---|---|---|
| Consistência de padrões | Adequate | 4 APIs `POST` usam `csrf_exigir()` + `json_out(['ok' => ...])` e 5 `GET` retornam payload direto; todos os 29 serviços são funções procedurais (nota L40 de `DOCUMENTACAO_TECNICA.md` divergente) |
| Higiene de atenção e docs | Friction | `VALIDACOES_FUNCIONALIDADES.md` (100 KB) e `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (54 KB) são grandes demais para leitura integral |
| Higiene de comentários | Strong | Código limpo e objetivo; comentários curtos de domínio/invariantes |
| Modularidade e contexto | Friction | `ExtratoService.php` (1.143 linhas, 43 funções) e `RendaFixaService.php` (656 linhas, 26 funções) |
| Loops de feedback e guardrails | Adequate | 14 suítes SQLite rápidas via Docker `php:7.4-cli`, mas faltam MariaDB 10.5 no CI, `validar_js_embutido.sh` e `validar_repositorio.sh` |
| Prontidão de banco e dados | Adequate | Migrações idempotentes em `sql/alteracoes/` + `sql/schema.sql`, mas falta dicionário de dados e timeout/timezone em `bd.php` |

**Primeira fatia recomendada:** Adicionar `tools/ci/validar_repositorio.sh` (arquivos rastreados) e `tools/ci/validar_js_embutido.sh` (8 telas PHP com `<script>` inline) no `.github/workflows/ci.yml`, sem alterar a arquitetura de publicação em produção.

## Repository baseline

- **Volume de código (`sistema/`, `sql/`, `tools/`):** 92 arquivos PHP, 10 JS, 10 SQL, 9 Markdown (~12.724 linhas PHP/JS em `sistema/`).
- **Stack e runtime:** PHP 7.4+ (`composer.json` platform `7.4.33`), MariaDB 10.5 (`fin_db`), Apache/PHP (`fin_app`) atrás de Caddy na VM compartilhada; testes locais/CI em `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli`.
- **Guardrails verificados hoje:** `validar_php.sh` (`Sintaxe PHP OK.`) + `testes_dominio.php` (`TODOS OS TESTES PASSARAM`) + mais 13 suítes `tools/ci/testes_*.php` em SQLite em memória + `composer:2.2 validate --no-check-publish`.
- **Maiores arquivos em `sistema/`:** `servicos/ExtratoService.php` (1.143 linhas), `config_novidades.php` (799), `servicos/RendaFixaService.php` (656), `servicos/FaturaImportService.php` (536), `importar_extrato.php` (459), `servicos/ImportacaoService.php` (458).
- **Arquivos mais alterados (últimos 50 commits):** `VALIDACOES_FUNCIONALIDADES.md` (27), `config_novidades.php` (19), `config_versao.php` (18), `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (12), `investimentos.php` (7), `ProjecaoService.php` (6), `InvestimentoService.php` (6), `projecao.php` (6), `bootstrap.php` (6), `assets/js/projecao.js` (6).
- **Escopo confirmado:** Todos os módulos estão em evolução ativa para melhorias e validação, preservando integralmente a arquitetura de publicação compartilhada (`fin_app`, `fin_db`, Caddy com `caddy reload`).

## Pattern consistency

Inspeção de `sistema/servicos/`, `sistema/api_*.php` e `sistema/bd.php` (as regras normativas consolidadas também vivem em `sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md`):
- **Serviços:** Todos os 29 arquivos `sistema/servicos/*Service.php` usam funções procedurais (0 classes). `DOCUMENTACAO_TECNICA.md` (L40) recomendava classes `XxxService` e será alinhada a `AD-1`.
- **Endpoints `api_*.php`:** Dos 9 endpoints, os **4 endpoints de mutação (`POST`)** usam `$API_JSON = true`, `csrf_exigir()` e `json_out(['ok' => true, ...])`; os **5 endpoints `GET`** são somente leitura, sem CSRF, retornando o payload via `json_out()`.
- **Conexão BD (`sistema/bd.php`):** Usa `db()`, `sql_mes()` (portável MySQL/SQLite) e `q*`, mas ainda não define `PDO::ATTR_TIMEOUT => 2`, `SET time_zone = '-03:00'` nem resposta `503` em falha de conexão.
- **Comentários:** Código limpo e objetivo, com comentários curtos de invariantes (ex.: portabilidade MySQL/SQLite); sem necessidade de mutirão de limpeza.

### AD-1 — Padrão único de serviços em funções procedurais por módulo
- **Binds:** `sistema/servicos/*Service.php`
- **Prevents:** Agentes misturarem classes estáticas e funções no mesmo módulo após lerem a nota de `DOCUMENTACAO_TECNICA.md`.
- **Rule:** Manter serviços no padrão de funções prefixadas pelo domínio (`extrato_*`, `rf_*`, `cenario_*`), dividindo arquivos acima de ~500 linhas por subdomínio com fachada `require_once`.
- **Why:** Mantém consistência com os 29 serviços existentes e evita dois estilos concorrentes.

### AD-2 — Contrato padrão de endpoints `api_*.php`
- **Binds:** `sistema/api_*.php`
- **Prevents:** Endpoints retornando chaves JSON divergentes (`sucesso` vs `ok`), pulando checagem de permissão/CSRF ou permitindo cache indevido.
- **Rule:** Todo `sistema/api_*.php` define `$API_JSON = true;` antes de `auth_check.php`, valida permissão (`403`) e método HTTP (`405`), exige `csrf_exigir()` antes de qualquer escrita em mutações (`POST`/`PUT`/`PATCH`/`DELETE`), responde via `json_out()` (`['ok' => true, ...]` / `['erro' => '...']` em mutações; payload direto em `GET`) e emite `Cache-Control: no-store` via `json_out()` (pendente no Épico 1).

### AD-3 — Conexão PDO com timeout curto e timezone explícito
- **Binds:** `sistema/bd.php`
- **Prevents:** Requisições travadas por timeout longo do MariaDB ou divergência de fuso horário entre PHP (`America/Sao_Paulo`) e SQL.
- **Rule:** Configurar `PDO::ATTR_TIMEOUT => 2` e executar `SET time_zone = '-03:00'` apenas para driver `mysql`; em falha de conexão, lançar exceção em CLI, retornar JSON `503` se `$API_JSON` estiver ativo e HTML `503` na UI.

## Attention and doc hygiene

| Arquivo | Tamanho | Problema | Ação |
|---|---|---|---|
| `AGENTS.md` | 41 linhas (4,6 KB) | Adotado e enxuto (`bmad:context`) | `keep` |
| `sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md` | ~80 linhas | Alinhado a `AD-1`, `AD-2` e `AD-3` | `keep` |
| `sistema/documentacao/PADROES_INTERFACE.md` | ~60 linhas | Especificação canônica de UI | `keep` |
| `README.md` (raiz) | 38 linhas | Instrui `php` direto no host e não indexa `sistema/documentacao/README.md` | `trim` (alinhar no Épico 2) |
| `sistema/documentacao/DOCUMENTACAO_TECNICA.md` | 141 linhas (17,2 KB) | Nota de classes em `servicos/` diverge de `AD-1` | `trim` (alinhar nota L40) |
| `sistema/documentacao/MIGRACAO_BANCO_PRODUCAO.md` | 7 linhas (593 B) | Redundante com `ALTERACOES_DE_BANCO.md` | `consolidate` em `ALTERACOES_DE_BANCO.md` |
| `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` | 337 linhas (54,4 KB) | Acima de 50 KB; leitura custosa | `consolidate` / particionar com `bmad-shard-pro` |
| `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` | 722 linhas (99,9 KB) | Maior arquivo de doc (27 edições recentes); histórico misturado com ativo | `archive` (mover histórico antigo para `validacoes_historico/` mantendo só últimas versões) |
| `sistema/config_novidades.php` | 799 linhas | Changelog crescente dentro de `sistema/` | `keep` (apenas inserção no topo; não ler por inteiro) |

## Modularity and context fit

| Arquivo | Tamanho / Funções | Churn (50 commits) | Decisão |
|---|---|---|---|
| `sistema/servicos/ExtratoService.php` | 1.143 linhas / 43 funções | Médio | Dividir em 3 módulos coesos após portão de teste: `ExtratoLeituraService.php` (PDF/OFX/CSV), `ExtratoConciliacaoService.php` (pareamento/resolução) e `ExtratoService.php` (orquestração e fachada `require_once`) |
| `sistema/servicos/RendaFixaService.php` | 656 linhas / 26 funções | Médio | Manter monitorado; extrair cálculos de IR/IOF/PEPS só se houver nova demanda na área |
| `sistema/servicos/FaturaImportService.php` | 536 linhas | Baixo | Manter (estável) |
| `sistema/investimentos.php` + `projecao.php` | 372 / <350 linhas | Alto (6–7 commits) | Manter estrutura; garantir que novas regras fiquem nos serviços, não nas telas |

## Feedback loops and guardrails

- **O que já funciona bem:** `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` e as 14 suítes `tools/ci/testes_*.php` em SQLite em memória rodam rápido e sem dependências externas.
- **Lacunas identificadas (promover regras em prosa para checks automáticos):**
  1. **Segredos e arquivos proibidos (`AGENTS.md` -> check):** criar `tools/ci/validar_repositorio.sh` inspecionando apenas arquivos rastreados (`git ls-files`) com allowlist para `.env.example` e fixtures de teste.
  2. **JS embutido em PHP:** 8 telas PHP têm `<script>` inline. Criar `tools/ci/validar_js_embutido.sh` (com Node no CI), ignorando `<script src=...>` e tipos não-JS, e sanitizando `<?= ... ?>`/`<?php ... ?>` antes de `node --check`.
  3. **Divergência SQLite vs MariaDB 10.5:** adicionar job opcional no CI com serviço `mariadb:10.5` (com healthcheck) carregando `sql/schema.sql` e aplicando `sql/alteracoes/*.sql` duas vezes para provar idempotência.
  4. **Regra de escopo e CSRF em `api_*.php`:** ampliar `tools/ci/testes_seguranca.php` para garantir que todo `api_*.php` defina `$API_JSON = true` antes de `auth_check.php` e que toda mutação (`POST`/`PUT`/`PATCH`/`DELETE`) chame `csrf_exigir()` antes de qualquer escrita.

## Remediation backlog

Sequenciado por `(churn × risco)`, com portão de teste antes de refatoração e **zero impacto na arquitetura de publicação**:

| Ordem | Fatia | Alvo | Portão / Verificação |
|---|---|---|---|
| 1 | **CI de segurança e JS embutido** | `tools/ci/validar_repositorio.sh`, `tools/ci/validar_js_embutido.sh`, `tools/ci/testes_seguranca.php`, `.github/workflows/ci.yml` | `bash tools/ci/validar_repositorio.sh` + `bash tools/ci/validar_js_embutido.sh` + `testes_seguranca.php` |
| 2 | **Higiene de documentação pesada** | Arquivar histórico antigo de `VALIDACOES_FUNCIONALIDADES.md`, consolidar `MIGRACAO_BANCO_PRODUCAO.md`, alinhar L40 de `DOCUMENTACAO_TECNICA.md` e `README.md` raiz, particionar `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` | Links verificados em `sistema/documentacao/README.md` |
| 3 | **Endurecimento de `bd.php` + `Cache-Control` + MariaDB 10.5 no CI** | `sistema/bd.php` (`AD-3`), `json_out()`, `.github/workflows/ci.yml` (serviço `mariadb:10.5` com healthcheck + idempotência de `sql/alteracoes/*.sql`) | `docker run ... php:7.4-cli php tools/ci/testes_dominio.php` + CI MariaDB verde |
| 4 | **Dicionário de dados do banco** | `sistema/documentacao/DICIONARIO_DADOS.md` gerado a partir de `sql/schema.sql` | 100% das tabelas de `sql/schema.sql` documentadas |
| 5 | **Modularização do `ExtratoService.php`** | `sistema/servicos/ExtratoService.php` (1.143 linhas -> 3 arquivos com fachada `require_once`) | `docker run ... php:7.4-cli php tools/ci/testes_extrato.php` antes e depois |
| 6 | **Alinhamento de UI pendente e P3** | Tooltips KPIs, ordenação por clique, paginação tripartite nas listagens restantes, `erp-switch`/`erp-checkbox` e pendências P3 | `validar_php.sh` + `validar_js_embutido.sh` + validação visual |
