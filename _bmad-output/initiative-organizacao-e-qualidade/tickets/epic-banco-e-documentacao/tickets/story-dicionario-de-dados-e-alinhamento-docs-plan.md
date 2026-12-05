---
title: 'Dicionário de dados das 21 tabelas e alinhamento documental'
type: feature
ticket: '1'
created: '2026-12-05'
status: done
baseline_revision: 'b1a9b269a6a5ec3660352ae2280fc3a5fb85944e'
route: full
route_source: auto
risk: low
review: quick
review_source: pinned
lenses_ran:
  - quick
review_loop_iteration: 0
completed: '2026-12-05'
context:
  - sql/schema.sql
  - README.md
  - sistema/documentacao/DOCUMENTACAO_TECNICA.md
  - sistema/documentacao/ALTERACOES_DE_BANCO.md
  - sistema/documentacao/MIGRACAO_BANCO_PRODUCAO.md
  - sistema/documentacao/README.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E02-REQ-01, E02-REQ-02, E02-REQ-03, INV-2, OKR-2

**Problem:** O repositório não possui dicionário de dados para as 21 tabelas de `sql/schema.sql`, o `README.md` raiz ainda instrui comandos `php` direto no host sem apontar para `sistema/documentacao/README.md`, `DOCUMENTACAO_TECNICA.md` (L40) contradiz a decisão `AD-1` ao recomendar classes estáticas em `servicos/`, e `MIGRACAO_BANCO_PRODUCAO.md` duplica parcialmente `ALTERACOES_DE_BANCO.md`.

**Approach:** Criar `sistema/documentacao/DICIONARIO_DADOS.md` diretamente a partir de `sql/schema.sql` cobrindo 100% das 21 tabelas, alinhar `README.md` e `DOCUMENTACAO_TECNICA.md` (L40), consolidar `MIGRACAO_BANCO_PRODUCAO.md` em `ALTERACOES_DE_BANCO.md` removendo o arquivo redundante, e atualizar o índice em `sistema/documentacao/README.md` com todos os links válidos.

## Boundaries & Constraints

**Always:**
- `INV-2`: manter alinhamento estrito com PHP 7.4+ e MariaDB 10.5 (tipos, defaults, chaves e comandos Docker `php:7.4-cli`).
- Redigir toda a documentação em Português (`pt-BR`) e refletir exatamente `sql/schema.sql` sem inventar colunas, índices ou chaves estrangeiras.
- Documentar para cada tabela o papel de escopo por `perfil_id` (escopo direto por `perfil_id`, escopo indireto via FK, tabela de autenticação/usuário ou tabela global do sistema/cenário).

**Never:**
- Alterar `sql/schema.sql`, qualquer arquivo PHP em `sistema/`, `sistema/config_versao.php`, `sistema/config_novidades.php` ou `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` (mudança puramente documental, dispensada de bump de versão conforme `AGENTS.md`).
- Arquivar `VALIDACOES_FUNCIONALIDADES.md` ou particionar `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (escopo reservado à história `2.2`).
- Manter links quebrados em `README.md` ou `sistema/documentacao/README.md`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|---|
| E02-REQ-01 | Cobertura completa do schema | 21 `CREATE TABLE` em `sql/schema.sql` | `DICIONARIO_DADOS.md` documenta exatamente as 21 tabelas com colunas, tipos, nulabilidade, defaults, PK/UK/INDEX/FK e papel de `perfil_id` | Falha na verificação se qualquer tabela ou FK divergir de `sql/schema.sql` |
| E02-REQ-02 | Alinhamento de docs existentes | `README.md`, `DOCUMENTACAO_TECNICA.md` L40, `MIGRACAO_BANCO_PRODUCAO.md`, `ALTERACOES_DE_BANCO.md` | `README.md` referencia `sistema/documentacao/README.md` e comandos `docker run ... php:7.4-cli`; L40 alinhada a `AD-1`; regra de autorização/backup consolidada em `ALTERACOES_DE_BANCO.md` e `MIGRACAO_BANCO_PRODUCAO.md` removido | Falha se restar recomendação de classes `XxxService` na L40 ou arquivo redundante |
| E02-REQ-03 | Integridade do índice | Links relativos em `README.md` e `sistema/documentacao/README.md` | 100% dos caminhos apontam para arquivos existentes e todos os `.md` de `sistema/documentacao/` (incluindo `DICIONARIO_DADOS.md`) estão listados | Verificação automatizada de links relativos falha se algum alvo não existir |

</frozen-after-approval>

## Code Map

- `sql/schema.sql` -- Fonte única de verdade das 21 tabelas MariaDB 10.5 (`usuarios`, `notificacoes`, `usuario_permissoes`, `perfis`, `contas`, `categorias`, `cartoes`, `faturas`, `importacoes`, `lancamentos`, `investimentos`, `investimento_movs`, `anexos`, `filtros_salvos`, `indices`, `parametros`, `push_assinaturas`, `cenario_noticias`, `cenario_diario`, `cenario_mensal`, `risco_snapshots`). Somente leitura; não alterar.
- `sistema/documentacao/DICIONARIO_DADOS.md` -- Novo documento a criar (< 50 KB), agrupando as 21 tabelas por domínio lógico com resumo de escopo `perfil_id`, tabela de colunas e seção de chaves/índices/FKs por tabela.
- `README.md` -- Raiz do repositório (38 linhas). Atualizar links iniciais para apontar para `sistema/documentacao/README.md` (e `DICIONARIO_DADOS.md`) e trocar os comandos locais de `php` direto no host (L17-20) pelos comandos Docker `php:7.4-cli` equivalentes.
- `sistema/documentacao/DOCUMENTACAO_TECNICA.md` -- Linha 40 recomenda classes `XxxService` (diverge de `AD-1`); atualizar para refletir `AD-1` (funções procedurais prefixadas por domínio, divisão acima de ~500 linhas com fachada `require_once`). Linha 42 pode referenciar `DICIONARIO_DADOS.md`.
- `sistema/documentacao/MIGRACAO_BANCO_PRODUCAO.md` -- Arquivo redundante (7 linhas) com a entrada inicial de `sql/schema.sql` já presente em `ALTERACOES_DE_BANCO.md` e a regra explícita de autorização/backup prévio em produção; consolidar a regra em `ALTERACOES_DE_BANCO.md` e remover este arquivo.
- `sistema/documentacao/ALTERACOES_DE_BANCO.md` -- Registro canônico de migrações (20 linhas); incorporar a regra explícita de DDL/DML em produção de `MIGRACAO_BANCO_PRODUCAO.md`, registrar nota da consolidação e corrigir quebras de linha em branco no meio da tabela Markdown.
- `sistema/documentacao/README.md` -- Índice central da documentação; adicionar `DICIONARIO_DADOS.md` em "Documentos Vivos" e remover a entrada consolidada de `MIGRACAO_BANCO_PRODUCAO.md`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/documentacao/DICIONARIO_DADOS.md` -- Criar dicionário de dados completo para as 21 tabelas de `sql/schema.sql` (visão geral de escopo `perfil_id` + colunas, tipos, nulabilidade, defaults, comentários, PKs, índices, UNIQUEs e FKs de cada tabela) -- Atende `E02-REQ-01` e `INV-2`.
- [x] `README.md` -- Apontar para `sistema/documentacao/README.md` (e `DICIONARIO_DADOS.md`) e substituir comandos `php` locais por comandos Docker `php:7.4-cli` alinhados a `AGENTS.md` e `.github/workflows/ci.yml` -- Atende `E02-REQ-02` e `INV-2`.
- [x] `sistema/documentacao/DOCUMENTACAO_TECNICA.md` -- Alinhar a nota da linha 40 à decisão `AD-1` (funções procedurais prefixadas por domínio com fachada `require_once` acima de ~500 linhas) e referenciar `DICIONARIO_DADOS.md` na seção de modelo de dados -- Atende `E02-REQ-02`.
- [x] `sistema/documentacao/ALTERACOES_DE_BANCO.md` e `sistema/documentacao/MIGRACAO_BANCO_PRODUCAO.md` -- Incorporar a regra de autorização/backup de DDL/DML em produção e nota de consolidação em `ALTERACOES_DE_BANCO.md` (corrigindo linhas em branco na tabela) e remover `MIGRACAO_BANCO_PRODUCAO.md` -- Atende `E02-REQ-02`.
- [x] `sistema/documentacao/README.md` -- Incluir `DICIONARIO_DADOS.md` na seção de documentos vivos, remover o link para `MIGRACAO_BANCO_PRODUCAO.md` e conferir que todos os `.md` da pasta estão indexados sem links quebrados -- Atende `E02-REQ-03` e `OKR-2`.

**Acceptance Criteria:**
- E02-REQ-01: WHEN `sistema/documentacao/DICIONARIO_DADOS.md` é comparado com `sql/schema.sql`, todas as 21 tabelas constam com 100% de suas colunas, tipos, nulabilidade, defaults, chaves (PK/UK/INDEX/FK) e papel de escopo `perfil_id`, mantendo o arquivo abaixo de 50 KB.
- E02-REQ-02: WHEN `README.md`, `DOCUMENTACAO_TECNICA.md` e `ALTERACOES_DE_BANCO.md` são inspecionados, `README.md` referencia `sistema/documentacao/README.md` e comandos Docker `php:7.4-cli`, `DOCUMENTACAO_TECNICA.md` L40 está alinhada a `AD-1`, e `MIGRACAO_BANCO_PRODUCAO.md` foi consolidado em `ALTERACOES_DE_BANCO.md` e removido.
- E02-REQ-03 (OKR-2): WHEN todos os links relativos em `README.md` e `sistema/documentacao/README.md` são validados, 100% resolvem para arquivos existentes e todos os arquivos `.md` de `sistema/documentacao/` (exceto o próprio `README.md`) estão listados no índice.

## Implementation Notes

## Plan Change Log

## Review Triage Log

- `[quick]` `sistema/documentacao/DICIONARIO_DADOS.md:11-19` — **verdict:** `low` | **route:** `patch` — Verificado no arquivo: a linha 11 afirma "quatro categorias de escopo", mas a tabela imediatamente abaixo lista cinco linhas (4 + 1 + 9 + 2 + 5 = 21). Correção trivial alterando "quatro" para "cinco".

**Revisão de aceitação (quick, 05/12/2026, em `develop` sobre `87ca856`):**

- `[quick]` `sistema/documentacao/DOCUMENTACAO_TECNICA.md:40` — **verdict:** `low` | **route:** `patch` — A nota dizia que *todos* os serviços seguem funções procedurais, mas `sistema/servicos/XlsxReaderService.php:5` declara `final class XlsxReader`. Texto alterado para "devem seguir", registrando a exceção.
- `[quick]` `sistema/documentacao/DICIONARIO_DADOS.md` §4.3 `risco_snapshots.exposicao_json` — **verdict:** `low` | **route:** `patch` — A descrição citava "instituição", que não existe no JSON. `RiscoService.php` (`risco_snapshot_salvar`) grava `exposicao`, `dolarizacao`, `sensibilidade_pp` e `sugestoes`. Descrição corrigida.
- `[quick]` `sistema/documentacao/DICIONARIO_DADOS.md` §1.1/§3.3 (`dono_id`, `fatura_id`, `investimento_id`) — **verdict:** `low` | **route:** `patch` — Faltava indicar que são referências sem FK, como já feito para `importacao_id`, conforme confirmado em `sql/schema.sql` L13/L130/L132. Nota "(sem FK formal)" adicionada.
- `[quick]` `sistema/documentacao/DICIONARIO_DADOS.md` coluna "Comentário / Observação" — **verdict:** `low` | **route:** `patch` — Não havia legenda separando o `COMMENT` literal do schema do texto editorial. Legenda adicionada no topo.
- `[quick]` `README.md` L21-31 (`docker run` sem `-u`, `DB_SQLITE` relativo) — **verdict:** `low` | **route:** rejeitado — Os comandos seguem literalmente `AGENTS.md` e `.github/workflows/ci.yml`, como o intent exige (E02-REQ-02). A resolução relativa de `DB_SQLITE` é comportamento pré-existente de `sistema/bd.php`, não causado por esta mudança.
- `[quick]` Cópia de `MIGRACAO_BANCO_PRODUCAO.md` na VM — **verdict:** `medium` | **route:** `defer` — Ação operacional na VM, fora do escopo. Registrado em `deferred-work.md`.
- `[quick]` Metadado `status` do plano diverge entre diff e disco — **verdict:** `false` | **route:** rejeitado — É só a transição de status deste workflow e não aponta defeito no código/documentação.

**Verificação pós-patch:** portões de CI locais OK; `Sintaxe PHP OK.`; `TODOS OS TESTES PASSARAM` (domínio); 21/21 tabelas, < 50 KB, 0 links quebrados, 0 `.md` não indexados, `MIGRACAO_BANCO_PRODUCAO.md` ausente; zero alterações em `sql/schema.sql`, `sistema/*.php` e `config_versao.php`.

## Verification

**Commands:**
- `bash tools/ci/validar_repositorio.sh && bash tools/ci/validar_js_embutido.sh && bash tools/ci/testes_ci_gates.sh` -- expected: todos os portões de CI locais passam com código 0.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh && docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: `Sintaxe PHP OK.` e `TODOS OS TESTES PASSARAM`.
- Verificação por script (Python/bash) comparando os nomes das 21 tabelas em `sql/schema.sql` com os cabeçalhos de `sistema/documentacao/DICIONARIO_DADOS.md`, conferindo tamanho < 50 KB e validando 100% dos links relativos em `README.md` e `sistema/documentacao/README.md` e cobertura de todos os `.md` de `sistema/documentacao/`. -- expected: 21/21 tabelas presentes, 0 links quebrados, 0 arquivos `.md` não indexados.
- `git diff --stat develop` -- expected: zero alterações em `sql/schema.sql`, `sistema/*.php` ou `sistema/config_versao.php`.
