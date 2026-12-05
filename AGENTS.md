<!-- bmad:context -->
<!-- Verified 2026-12-05 against 414e7c6. Managed by bmad-project-context; edits inside this block are replaced on refresh. Keep anything you want preserved outside the markers. -->

## sistemaFinanceiro

Sistema financeiro pessoal em PHP 7.4+ e MariaDB 10.5. Planejamento e tickets ficam em `_bmad-output/`; toda a documentação de arquitetura, interface, banco e regras de domínio fica em `sistema/documentacao/README.md`.

## Políticas

- **Idioma:** sempre responda ao usuário e redija documentação e artefatos em **Português (pt-BR)**.
- **Regras de negócio:** se uma mudança alterar, substituir ou contrariar uma regra existente, pare, apresente a regra atual, a proposta e os impactos, e peça autorização explícita.
- **Escopo:** altere apenas os arquivos da funcionalidade pedida; registre e pergunte sobre achados fora do escopo em vez de corrigi-los por conta própria.
- **Incerteza:** pergunte antes de implementar sempre que não houver evidência suficiente sobre regra, formato ou intenção.
- **Alterações no banco de dados:** antes de mudar o schema em produção, faça backup, escreva SQL idempotente compatível com MariaDB 10.5 em `sql/alteracoes/AAAAMMDD_descricao.sql` (use sufixo sequencial `AAAAMMDD_02_...` se houver mais de uma no dia), espelhe em `sql/schema.sql` e registre em `sistema/documentacao/ALTERACOES_DE_BANCO.md` (não há banco legado a preservar).
- **Integração com o ERP (somente leitura):** nunca escreva nas tabelas do ERP (`tagcomercio`) nem aponte para o MySQL legado; use usuário apenas com `SELECT`.
- **Fluxo de branches (Git):** todas as branches de trabalho (`feat/*`, `fix/*`, `chore/*`) saem de `develop` e voltam para `develop`. Nunca faça merge ou push direto na `main` sem autorização explícita do usuário; a promoção `develop` -> `main` ocorre apenas quando a entrega estiver 100% validada e liberada para produção.
- **VM de produção compartilhada e publicação:** preserve a arquitetura atual de publicação; nunca derrube serviços em funcionamento (`caddy reload` apenas, nunca restart; nunca `docker compose down -v`, `prune`, nem reinicie Docker/VM). Atue apenas nos contêineres `fin_app` e `fin_db`, e edite o `Caddyfile` adicionando ao final após backup.
- **Segredos:** nunca versione credenciais, chaves SSH ou senhas; senhas de fatura em PDF ficam apenas em memória.
- **Ao concluir alterações em `sistema/`, `sql/` ou `docker/`:** incremente `sistema/config_versao.php`, adicione a entrada no topo de `sistema/config_novidades.php` com hora de Brasília (`TZ=America/Sao_Paulo date '+%d/%m/%Y %H:%M'`) e registre a validação em `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` (só marque `validada` com evidência). Dispensado para alterações apenas em documentação ou planejamento (`AGENTS.md`, `sistema/documentacao/`, `_bmad-output/`).

## Onde estão as coisas

- Entrada e UI: `index.php` redireciona para `sistema/login.php`; telas e endpoints `sistema/api_*.php` ficam em `sistema/`.
- Regras de negócio (fonte única de verdade): `sistema/servicos/*Service.php`.
- Padrões de arquitetura, API, banco e CI (ler ao editar PHP/API/SQL): `sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md`.
- Padrões de interface (ler ao editar telas, CSS, JS, modais, tabelas, gráficos): `sistema/documentacao/PADROES_INTERFACE.md`.
- Regras de domínio e registro de validações: `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Como rodar e validar

- O host não possui `php` instalado localmente; execute lint e testes via Docker `php:7.4-cli` (como em `.github/workflows/ci.yml`):
  - Sintaxe PHP: `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh`
  - Testes de domínio (SQLite em memória): `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` (e as suítes `tools/ci/testes_*.php` afetadas).
- Compatível com PHP `7.4+` (`composer.json` platform `7.4.33`) e MariaDB `10.5`; nunca use recursos exclusivos do PHP 8 nem SQL fora do MariaDB 10.5.

## Convenções do projeto

- Toda tela autenticada inclui `sistema/auth_check.php` e usa `header.php` / `footer.php` (`$PAGINA`); exceções são telas públicas (`login.php`, `cadastro.php`) e ativos PWA com `FIN_SEM_SESSAO` (`sw.php`, `manifest.php`).
- Endpoints `sistema/api_*.php` definem `$API_JSON = true` antes de `auth_check.php`, validam autenticação (`401`), permissão (`403`), método HTTP (`405`), CSRF via `csrf_exigir()` em mutações (`POST`/`PUT`/`PATCH`/`DELETE`, `403`) e delegam para `*Service`, respondendo via `json_out()`.
- Todo dado de negócio pertence a um perfil interno único por usuário (sem PF/PJ nem troca de perfil na tela) e toda consulta deve ser escopada por `perfil_id()` (exceções: tabelas globais de autenticação/sistema como `usuarios` e consultas `SELECT` ao ERP `tagcomercio`).
- Reutilize `sistema/servicos/*Service.php` (funções procedurais prefixadas por domínio); nunca duplique cálculos, consultas ou validações nas telas.

<!-- /bmad:context -->
