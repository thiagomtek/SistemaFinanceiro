# Padrões de Arquitetura e Código

Especificação normativa de backend, APIs, banco de dados, segurança e CI do `sistemaFinanceiro`.

---

## 1. Arquitetura e Camadas (`sistema/`)

- **Telas PHP (`sistema/*.php`)**: telas autenticadas incluem `auth_check.php` no topo e renderizam via `header.php` / `footer.php` (`$PAGINA = [titulo, icone, arquivo_ativo, subtitulo, cor]`). Exceções: telas públicas (`login.php`, `cadastro.php`) e ativos PWA com `FIN_SEM_SESSAO` (`sw.php`, `manifest.php`).
- **Endpoints (`sistema/api_*.php`)**: definem `$API_JSON = true;` antes de incluir `auth_check.php` e retornam exclusivamente JSON via `json_out()`.
- **Serviços (`sistema/servicos/*Service.php`) — `AD-1`**: **fonte única de verdade** para regras de negócio, cálculos, validações e consultas compartilhadas.
  - Manter todos os serviços no padrão de **funções procedurais prefixadas pelo domínio** (`extrato_*`, `rf_*`, `cenario_*`), evitando misturar classes estáticas com funções.
  - Quando um serviço ultrapassar ~500 linhas, dividir em submódulos coesos carregados via fachada (`require_once`) para preservar compatibilidade com chamadores existentes.
- **Escopo por usuário/perfil**: todo dado de negócio pertence a um **perfil interno** (um por usuário, sem PF/PJ ou troca de perfil na UI) e toda consulta deve ser escopada por `perfil_id()` (exceções: tabelas globais como `usuarios` e consultas `SELECT` somente leitura ao ERP `tagcomercio`).
- **Compatibilidade**: código estritamente compatível com **PHP 7.4+** (`composer.json` platform `7.4.33`) e **MariaDB 10.5**. Não usar recursos exclusivos do PHP 8 (ex.: `match`, named arguments, union types, `str_contains`) nem SQL fora do MariaDB 10.5.

---

## 2. Padrão de Endpoints `api_*.php` (`AD-2`)

Todo endpoint JSON deve seguir esta ordem de resposta e validações:

1. **Helper unificado (`json_out()`)**:
   - Mutações (`POST`/`PUT`/`PATCH`/`DELETE`) retornam `json_out(['ok' => true, ...], 200)` em sucesso ou `json_out(['erro' => '...'], $http)` em falha (`400`, `403`, `404`, `405`, `409`, `422`).
   - Consultas `GET` somente leitura retornam o payload diretamente via `json_out($dados)` (ou `['erro' => '...']` em falha), sem exigir token CSRF.
   - `json_out()` emite `Content-Type: application/json; charset=utf-8` e `Cache-Control: no-store`.
2. **Ordem de validação**:
   1. **Autenticação** (`401` via `auth_check.php` com `$API_JSON = true`).
   2. **Autorização / Permissão** (`403` quando o usuário não tem permissão para o recurso). Nunca confiar apenas em botão/menu oculto no frontend.
   3. **Método HTTP** (`405` se diferente do esperado).
   4. **Token CSRF** (`419` via `csrf_exigir()` com `hash_equals()` e `Cache-Control: no-store` em toda mutação `POST`/`PUT`/`PATCH`/`DELETE`, sempre antes de qualquer escrita; retorna JSON `{"erro":"..."}` quando `$API_JSON = true`).
   5. **Validação de entrada e execução via `*Service`**, retornando `400`, `404`, `409` ou `422` conforme o caso.

---

## 3. Segurança, Sessão e Segredos

- **Endurecimento de sessão (ativo em `sistema/bootstrap.php` e `docker/php.ini`)**:
  - `display_errors = Off`, `log_errors = On`, `session.use_strict_mode = 1`, `session.use_only_cookies = 1`, `session.cookie_httponly = 1`, `session.cookie_samesite = Lax`.
  - `session.cookie_secure = 1` quando houver HTTPS direto ou via proxy reverso confiável — normalizando o primeiro valor de `HTTP_X_FORWARDED_PROTO` (`strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0])) === 'https'`).
  - Endpoints sem sessão (`sw.php`, `manifest.php`) definem `FIN_SEM_SESSAO`.
- **Segredos**: credenciais, chaves SSH, tokens (`GEMINI_API_KEY`, chaves VAPID) e senhas **nunca** entram no repositório, documentação ou respostas. Senhas de fatura PDF ficam apenas em memória.
- **Observabilidade (backlog futuro fora da iniciativa atual)**: caso se adote registro centralizado via `set_error_handler` (retornando `false`) e `register_shutdown_function` para registrar erros fatais em log ou banco sem interromper o fluxo em caso de falha, envolver qualquer gravação em banco em `try/catch` com fallback imediato para `error_log()` e guarda contra recursão.

---

## 4. Banco de Dados e Migrações (MariaDB 10.5)

- **Conexão (`sistema/bd.php` — `AD-3`)**:
  - Configurar `PDO::ATTR_TIMEOUT => 2` e executar `SET time_zone = '-03:00'` **apenas para driver `mysql`** (nunca em SQLite).
  - Quando o banco estiver indisponível, sem fallback silencioso: registrar em `error_log()`, relançar `PDOException` em CLI, retornar JSON `503` (com `Cache-Control: no-store`) quando `$API_JSON` estiver ativo e HTML `503` na interface web.
- **Proibido migrar schema em request web**: alterações estruturais nunca rodam automaticamente durante requisições HTTP.
- **Fluxo obrigatório de alteração estrutural**:
  1. Fazer backup do banco antes de aplicar em produção.
  2. Escrever SQL idempotente (executável mais de uma vez sem erro, compatível com MariaDB 10.5) em `sql/alteracoes/AAAAMMDD_descricao.sql` (usar `AAAAMMDD_02_descricao.sql` quando houver mais de uma migração no mesmo dia).
  3. Espelhar a alteração em `sql/schema.sql`.
  4. Registrar data, motivo, backup e status em `sistema/documentacao/ALTERACOES_DE_BANCO.md`.
- **Integração com o ERP**: estritamente **somente leitura** (`SELECT` em `tagcomercio`). Nunca escrever nas tabelas do ERP nem apontar para o MySQL legado.

---

## 5. Versionamento, Cache-Busting e Fechamento

- **Quando incrementar**: obrigatório após alterações em `sistema/`, `sql/` ou `docker/`; dispensado para alterações puramente documentais ou de planejamento (`AGENTS.md`, `sistema/documentacao/`, `_bmad-output/`).
- **Versão e novidades**: incrementar `sistema/config_versao.php` (SemVer + build `YYYYMMDD.X`) e adicionar a entrada no topo de `sistema/config_novidades.php` com hora de Brasília (`TZ=America/Sao_Paulo date '+%d/%m/%Y %H:%M'`).
- **Assets**: carregar CSS/JS sempre via `asset_url()` para garantir cache-busting com `?v=<versao-build>`.
- **Validação**: registrar arquivos, itens verificados, evidências, pendências e status (`validada`, `validada com ressalvas` ou `não validada`) em `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

---

## 6. CI e Testes (`tools/ci/` e `.github/workflows/ci.yml`)

- **Execução local/CI sem `php` no host**: usar `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli ...`:
  - Sintaxe PHP: `bash tools/ci/validar_php.sh`
  - Suítes de domínio e regressão (SQLite em memória): `php tools/ci/testes_dominio.php` e demais `tools/ci/testes_*.php` afetados.
- **Portões ativos no CI (`.github/workflows/ci.yml`)**: `validar_repositorio.sh`, `validar_js_embutido.sh`, `testes_ci_gates.sh`, `validar_php.sh`, todas as 15 suítes `tools/ci/testes_*.php`, `composer validate` e job `mariadb-10-5` (aplicando `sql/schema.sql`, `sql/alteracoes/*.sql` 2x e validando conexão real de `sistema/bd.php`).
