---
title: 'Endurecimento de bd.php e validação MariaDB 10.5 no CI'
type: feature
ticket: '3'
created: '2026-12-05'
status: built
baseline_revision: '4febb9ee4d93f7f7e76a8251e326feab3e38ce6a'
route: full
route_source: auto
risk: medium
review: quick
review_source: pinned
lenses_ran:
  - quick
review_loop_iteration: 0
context:
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
  - sistema/bd.php
  - .github/workflows/ci.yml
  - sql/schema.sql
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E01-REQ-08, E01-REQ-09, E01-REQ-10, INV-1, INV-2, INV-4, OKR-1

**Problem:** A conexão PDO em `sistema/bd.php` não configura timeout curto nem fuso horário `-03:00` para MariaDB, deixa exceções de conexão vazarem sem tratamento padronizado HTTP `503` em API/web, e o CI em `.github/workflows/ci.yml` ainda não valida `sql/schema.sql` nem a idempotência de `sql/alteracoes/*.sql` contra um MariaDB 10.5 real.

**Approach:** Endurecer `sistema/bd.php` conforme `AD-3` (`PDO::ATTR_TIMEOUT => 2`, `SET time_zone = '-03:00'` apenas no driver `mysql` e tratamento seguro de falha de conexão para CLI, `$API_JSON` e web), criar testes automatizados em `tools/ci/testes_bd.php` e adicionar um job `mariadb:10.5` com healthcheck no `.github/workflows/ci.yml` validando `sql/schema.sql` e duas execuções consecutivas de `sql/alteracoes/*.sql`.

## Boundaries & Constraints

**Always:**
- `INV-1`: preservar integralmente a arquitetura de publicação em produção (`fin_app`, `fin_db`, Caddy, VM compartilhada); qualquer validação local de MariaDB usa contêiner descartável isolado.
- `INV-2`: manter compatibilidade estrita com PHP 7.4+ (`composer.json` platform `7.4.33`) e MariaDB 10.5.
- `INV-4`: manter todas as 14 suítes SQLite em memória (`tools/ci/testes_*.php`) e `validar_php.sh` verdes com 0 falhas.
- Não expor credenciais, DSN ou stack trace nas respostas HTTP `503` (registrar detalhes técnicos apenas via `error_log()`).

**Never:**
- Alterar contêineres, dados ou configuração da VM de produção (`fin_app`, `fin_db`, `docker-compose.yml`, `Caddyfile`).
- Executar `SET time_zone` no driver `sqlite` ou quebrar o funcionamento das suítes SQLite em memória.
- Modificar `sql/schema.sql` ou `sql/alteracoes/*.sql` a menos que uma falha real de idempotência no MariaDB 10.5 seja encontrada e aprovada.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E01-REQ-08 | Conexão SQLite em memória | `DB_DRIVER=sqlite`, `DB_SQLITE=:memory:` | `db()` executa `PRAGMA foreign_keys = ON`, não executa `SET time_zone` e mantém `ERRMODE_EXCEPTION` / `FETCH_ASSOC` | Sem erro |
| E01-REQ-08 | Opções de conexão MySQL/MariaDB | `DB_DRIVER=mysql` | `db()` constrói PDO com `PDO::ATTR_TIMEOUT => 2` nas opções de conexão e executa `SET time_zone = '-03:00'` apenas para `mysql` | Sem erro quando MariaDB acessível |
| E01-REQ-09 | Falha de conexão em CLI | `DB_DRIVER=mysql`, host/porta inacessível, `PHP_SAPI === 'cli'` | `db()` registra em `error_log` e relança `PDOException` sem saída HTML/JSON | `PDOException` relançada |
| E01-REQ-09 | Falha de conexão em API JSON | `DB_DRIVER=mysql`, host/porta inacessível, SAPI web e `$API_JSON = true` | Retorna HTTP `503`, `Content-Type: application/json; charset=utf-8`, `Cache-Control: no-store` e JSON `{"erro":"..."}` sem vazar DSN/credenciais | Resposta `503` controlada e encerramento limpo |
| E01-REQ-09 | Falha de conexão em página web | `DB_DRIVER=mysql`, host/porta inacessível, SAPI web e `$API_JSON` falso/ausente | Retorna HTTP `503`, `Content-Type: text/html; charset=utf-8`, `Cache-Control: no-store` e página HTML amigável em PT-BR sem vazar DSN/credenciais | Resposta `503` controlada e encerramento limpo |
| E01-REQ-10 | Validação MariaDB 10.5 no CI | Serviço `mariadb:10.5` saudável + `sql/schema.sql` + 2 passadas em `sql/alteracoes/*.sql` | Banco sobe saudável, schema aplica sem erros e todos os 9 arquivos em `sql/alteracoes/*.sql` executam 2x sem erro SQL | Falha SQL interrompe o job com código `!= 0` |

</frozen-after-approval>

## Code Map

- `sistema/bd.php` (linhas 6–23) -- função `db()` com cache estático `$pdo`; adicionar opções PDO (`ATTR_TIMEOUT => 2`, `ATTR_ERRMODE`, `ATTR_DEFAULT_FETCH_MODE`), suporte opcional a `DB_PORT` no DSN para testes locais/CI, `SET time_zone = '-03:00'` somente em `mysql` e tratamento de `PDOException` diferenciando CLI, `$API_JSON` e web.
- `sistema/servicos/FormatoService.php` (linhas 180–187) -- `json_out()` já emite `Content-Type: application/json; charset=utf-8` e `Cache-Control: no-store`; `bd.php` é carregado antes de `FormatoService.php` em `bootstrap.php` (linhas 87–88), portanto o tratamento `503` em `bd.php` não deve depender obrigatoriamente de `json_out()` já estar carregado.
- `.github/workflows/ci.yml` (linhas 16–39) -- job `sintaxe-e-testes`; incluir execução de `tools/ci/testes_bd.php` e adicionar novo job `mariadb-10-5` com `services: mariadb` (`image: mariadb:10.5`, healthcheck via `mysqladmin ping`) carregando `sql/schema.sql` e rodando `sql/alteracoes/*.sql` em ordem lexicográfica duas vezes.
- `sql/schema.sql` e `sql/alteracoes/*.sql` (9 arquivos) -- somente leitura para validação de carga e idempotência no MariaDB 10.5.
- `sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md` (linhas 49–51) -- atualizar §4 removendo a marcação "pendente em `epic-ci-e-seguranca`" de `AD-3`.
- `sistema/config_versao.php`, `sistema/config_novidades.php` e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- incremento obrigatório de versão (`1.18.2` → `1.18.3`, build `20261205.2`), entrada no topo do changelog com hora real de Brasília e registro de validação com evidências.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/bd.php` -- endurecer `db()` conforme `AD-3`: configurar `PDO::ATTR_TIMEOUT => 2` nas opções do `new PDO` e executar `SET time_zone = '-03:00'` apenas quando `$driver !== 'sqlite'`; envolver a conexão `mysql` em `try/catch (PDOException $e)` registrando em `error_log()`, relançando em CLI e emitindo HTTP `503` (JSON com `Cache-Control: no-store` se `!empty($GLOBALS['API_JSON'])`, ou HTML amigável em PT-BR caso contrário) -- implementa `E01-REQ-08` e `E01-REQ-09`.
- [x] `tools/ci/testes_bd.php` -- criar suíte automatizada compatível com PHP 7.4+ validando: (a) `db()` em SQLite sem `SET time_zone`, (b) opções `mysql` (`ATTR_TIMEOUT => 2`, `SET time_zone = '-03:00'`), (c) falha simulada de conexão em CLI relançando `PDOException`, (d) falha simulada de conexão via servidor PHP embutido (`php -S`) retornando HTTP `503` JSON (`$API_JSON = true`) e HTTP `503` HTML (web) sem vazar DSN/credenciais -- comprova `E01-REQ-08` e `E01-REQ-09`.
- [x] `.github/workflows/ci.yml` -- adicionar `tools/ci/testes_bd.php` no job `sintaxe-e-testes` e criar o job `mariadb-10-5` com serviço `mariadb:10.5` + healthcheck carregando `sql/schema.sql` e executando todos os `sql/alteracoes/*.sql` duas vezes -- implementa `E01-REQ-10`.
- [x] Validação local completa -- executar `validar_php.sh`, todas as 14 suítes existentes + `testes_bd.php` em `php:7.4-cli` e validar `sql/schema.sql` + 2x `sql/alteracoes/*.sql` em contêiner descartável `mariadb:10.5` -- comprova `E01-REQ-08`, `E01-REQ-09`, `E01-REQ-10` e `INV-4`.
- [x] `sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md`, `sistema/config_versao.php`, `sistema/config_novidades.php` e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- remover pendência de `AD-3` em §4, incrementar versão/build com hora real de Brasília e registrar evidências de validação -- cumpre fechamento da story e regras do projeto.

**Acceptance Criteria:**
- E01-REQ-08: WHEN `db()` conecta com driver `mysql`, define `PDO::ATTR_TIMEOUT => 2` na conexão e executa `SET time_zone = '-03:00'` sem afetar o driver `sqlite`.
- E01-REQ-09: IF `db()` falha ao conectar ao MariaDB, THEN relança `PDOException` em CLI, retorna JSON com HTTP `503` quando `$API_JSON` é verdadeiro e retorna HTML com HTTP `503` em requisições web.
- E01-REQ-10 (OKR-1): WHEN `.github/workflows/ci.yml` executa, um job com serviço `mariadb:10.5` e healthcheck aplica `sql/schema.sql` e executa cada arquivo `sql/alteracoes/*.sql` duas vezes sem erro SQL.
- INV-4: WHEN `validar_php.sh` e todas as suítes `tools/ci/testes_*.php` executam em `php:7.4-cli`, todas encerram com 0 falhas.

## Implementation Notes

- Endurecido `sistema/bd.php` (`db_mysql_opcoes()`, `db_mysql_dsn()`, `db_responder_indisponivel()` e tratamento `try/catch (PDOException)` em `db()`), preservando SQLite intacto e tratando falhas em CLI, API JSON (`503` + `Cache-Control: no-store`) e web HTML (`503`).
- Criada a suíte `tools/ci/testes_bd.php`, integrada ao job `sintaxe-e-testes` no `.github/workflows/ci.yml`, e adicionado o job `mariadb-10-5` com healthcheck validando `sql/schema.sql` e 2 passadas de `sql/alteracoes/*.sql`.
- Atualizados `PADROES_ARQUITETURA_E_CODIGO.md` §4, `config_versao.php` (`1.18.3`, build `20261205.2`), `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md`.
- Verificações verdes: `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh`, `testes_bd.php`, 13/14 suítes pré-existentes e contêiner descartável `mariadb:10.5` (`schema.sql` + 2x `sql/alteracoes/*.sql` + `SET time_zone = '-03:00'`). Achado pré-existente fora do escopo em `tools/ci/testes_risco.php:90` (margem temporal em 05/12/2026) registrado em `VALIDACOES_FUNCIONALIDADES.md` e diferido em `deferred-work.md`.

## Plan Change Log

## Review Triage Log

### Pass 1 (`quick`) — high: 0, medium: 1, low: 1, false: 0, maybe-false: 0

| Finding | Verdict | Route | Evidence |
|---------|---------|-------|----------|
| `INV-4` / `tools/ci/testes_risco.php:90` — falha pré-existente por margem temporal (`esperado 170000 ± 3000`, `obtido 173011.56` em `05/12/2026`) impede `sintaxe-e-testes` de ficar verde | medium | defer | Reproduzido localmente (`RC=1`); causa pré-existente fora do escopo da story (`bd.php` em SQLite inalterado). Registrado em `deferred-work.md` e `VALIDACOES_FUNCIONALIDADES.md` para decisão do usuário. |
| `tools/ci/testes_bd.php:108-174` — imagem `php:7.4-cli` sem `pdo_mysql` exercita `catch (PDOException)` via ausência de driver e verifica `SET time_zone` estaticamente | low | reject | `sistema/bd.php` aplica `PDO::ATTR_TIMEOUT => 2` e `SET time_zone = '-03:00'` corretamente no ramo `mysql` (confirmado no MariaDB 10.5); adicionar compilação de `pdo_mysql` no CI traria complexidade extra fora dos requisitos. |

## Design Notes

- **Opções PDO no construtor (`ATTR_TIMEOUT => 2`):** `PDO::ATTR_TIMEOUT` precisa ser passado no quarto argumento (`$options`) de `new PDO($dsn, $user, $pass, $opcoes)` para valer durante o handshake TCP; chamar `setAttribute()` depois da conexão não limita o timeout inicial.
- **Ordem de carregamento no `bootstrap.php`:** `bd.php` é incluído na linha 87 antes de `FormatoService.php` (linha 88). Por isso, a resposta `503` JSON em `bd.php` deve emitir `http_response_code(503)`, `Content-Type: application/json; charset=utf-8`, `Cache-Control: no-store` e `json_encode(['erro' => 'Serviço temporariamente indisponível.'], JSON_UNESCAPED_UNICODE)` diretamente (sem depender de `json_out()`), encerrando com `exit`.
- **Teste real de SAPI web sem Apache:** `tools/ci/testes_bd.php` pode iniciar um processo efêmero `php -S 127.0.0.1:<porta>` dentro do mesmo contêiner `php:7.4-cli` (SAPI `cli-server`, diferente de `cli`) apontando para um script temporário que define `DB_DRIVER=mysql` com host inacessível e alterna `$API_JSON`, validando status `503`, cabeçalhos e corpo reais via `file_get_contents()` / `$http_response_header`.
- **Job `mariadb-10-5` no CI:** usar `services: mariadb: image: mariadb:10.5` com `MYSQL_ROOT_PASSWORD` e `MYSQL_DATABASE`, healthcheck `--health-cmd="mysqladmin ping -h 127.0.0.1 -u root -p..."`, e rodar `mysql` cliente do `ubuntu-latest` (com `--protocol=tcp`) aplicando `sql/schema.sql` e um laço `for passagem in 1 2` sobre `sql/alteracoes/*.sql` ordenados.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: saída `0` (`Sintaxe PHP OK.`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_bd.php` -- expected: saída `0`, validando `AD-3` em SQLite, opções `mysql`, relançamento em CLI e HTTP `503` JSON/HTML via `php -S`.
- `for f in tools/ci/testes_*.php; do docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php "$f" || exit 1; done` -- expected: todas as suítes (14 existentes + `testes_bd.php`) com saída `0`.
- Contêiner descartável `mariadb:10.5` local aplicando `sql/schema.sql` e `sql/alteracoes/*.sql` duas vezes -- expected: 0 erros SQL nas duas passadas, seguido de remoção imediata do contêiner temporário.
- `bash tools/ci/validar_repositorio.sh` e `bash tools/ci/validar_js_embutido.sh` -- expected: saída `0`.
