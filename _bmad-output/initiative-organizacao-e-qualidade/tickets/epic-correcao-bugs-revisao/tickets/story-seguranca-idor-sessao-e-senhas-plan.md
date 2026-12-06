---
title: 'Segurança, isolamento (perfil_id), sessão e senhas'
type: bugfix
ticket: '1'
created: '2026-12-06'
status: built
baseline_revision: 'd26f8ab26bd086bfe300b285e85e24ee258e25dd'
route: full
route_source: auto
risk: high
review: quick
review_source: pinned
lenses_ran: [quick]
review_loop_iteration: 0
context:
  - _bmad-output/initiative-organizacao-e-qualidade/revisao-bugs-sistema-financeiro.md
  - _bmad-output/initiative-organizacao-e-qualidade/duvidas-revisao-codigo.md
  - sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E05-REQ-01, E05-REQ-02, INV-2, INV-3, OKR-5

**Problem:** Existem falhas de isolamento por `perfil_id()` (IDOR em importações, fallback silencioso em `fatura.php` e criação silenciosa ao editar `$id > 0` alheio), lacunas de endurecimento em sessão/cookies/APIs e divergência na política de senhas (primeiro acesso e `usuarios.php` aceitando 8 caracteres sem `cadastro_senha_valida()`, além de `perfil_trocar_senha()` sem rate limit).

**Approach:** Validar posse por `perfil_id()` em todas as entradas afetadas sem fallback ou criação silenciosa, endurecer `auth_check.php`, `sessao_reiniciar()` e endpoints `api_*.php`, e padronizar senhas com `cadastro_senha_valida()` (mínimo 10 caracteres) e rate limit em `perfil_trocar_senha()`.

## Boundaries & Constraints

**Always:** INV-2 (toda mutação e consulta de negócio é escopada por `perfil_id()`), INV-3 (compatibilidade estrita com PHP 7.4+ e MariaDB 10.5; validações de domínio/autorização ficam nos serviços/endpoints sem duplicar lógica nas views), `csrf_exigir()` em toda mutação, `cadastro_senha_valida()` como política única de senha, e `login_autenticar()` só retorna `motivo = 'pendente'` quando `cadastro = 'publico' && aprovacao = 'pendente'` (preservando RN-51).

**Never:** Não alterar regras de outros épicos/histórias (ex.: `5.2` `LancamentoService`/`CartaoService` inativação, `5.3` `ExtratoService` hashes/`RendaFixaService`, `5.4` telas/JS não listados), não usar recursos do PHP 8+, e não fazer commit/merge na `main`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----|----------|--------------|---------------------------|----------------|
| E05-REQ-01 | IDOR em `importar_extrato.php` | `pos_inv`, `cp` (`c:`/`i:`/`f:`) ou `cat` de outro perfil | Valores alheios descartados/rejeitados antes de gravar sessão | Ignora/zera seleção inválida ou lança erro explícito |
| E05-REQ-01 | IDOR em `importar_fatura.php` | `$_POST['cat'][$i]` com ID de outro perfil | Não aceita categoria alheia | Rejeita com `InvalidArgumentException` / flash de erro |
| E05-REQ-01 | Fallback em `fatura.php` | `POST` (`pagar`/`ajustar`/`reabrir`) com `cartao_id` ausente ou de outro perfil | Não cai em `$cartoes[0]` | Rejeita com flash de erro e redireciona |
| E05-REQ-01 | Edição com `$id > 0` alheio | `cartoes.php`, `contas.php`, `categorias.php` ou `investimento_salvar()` com `$id > 0` de outro perfil | Não cria novo registro via ramo `INSERT` | Lança `InvalidArgumentException` |
| E05-REQ-02 | Sessão inválida em `auth_check.php` | Usuário inativo, não aprovado ou `senha_sig` divergente | Valida antes de `garantir_perfil()`; expira `FINMANTER` e `session_name()` | Redireciona `login.php` ou retorna `401` JSON |
| E05-REQ-02 | `sessao_reiniciar()` sem sessão ativa ou `session_create_id() === false` | Sessão fechada ou falha em `session_create_id()` | Só chama `session_destroy()` se `PHP_SESSION_ACTIVE`; só chama `session_id()` com string válida | Sem warning/erro fatal |
| E05-REQ-02 | Concorrência e headers em `api_cenario_atualizar.php` | Método != `POST` ou 2ª chamada < 1800s | Lock transacional (`FOR UPDATE`) em `cenario_manual_em`; grava timestamp só após sucesso | `405` com `Allow: POST`; `429` com `Retry-After` |
| E05-REQ-02 | Senha fraca / troca de senha | Senha < 10 chars ou fraca em `login.php` (1º acesso) ou `usuario_salvar()`; > N trocas em `perfil_trocar_senha()` | Aplica `cadastro_senha_valida()`; aplica `limite_consumir()` em `perfil_trocar_senha()` | Lança `InvalidArgumentException` |
| E05-REQ-02 | Guarda de tipos/sessão | `perfil_id()` sem sessão; `data_br('invalida')`; `api_cenario_perfil` assoc; `api_resgate_previa` com array na query | `perfil_id()` garante/falha limpo; `data_br()` retorna `''`; APIs validam `isset` e escalar | Sem `Notice`/`Warning` nem `31/12/1969`; `422` em entrada inválida |

</frozen-after-approval>

## Code Map

- `sistema/servicos/CadastroService.php` -- `pertence_ao_perfil(string $tabela, ?int $id): bool` (L39-48) para reutilizar em todas as checagens de posse.
- `sistema/importar_extrato.php` -- `extrato_ler_escolhas()` (L49-80) valida `dest` mas não valida `cp`, `cat` nem `pos_inv` por `perfil_id()`.
- `sistema/importar_fatura.php` -- confirmação (L93) lê `$_POST['cat'][$i]` sem `pertence_ao_perfil('categorias', ...)`.
- `sistema/fatura.php` -- seleção de cartão (L4-18) faz fallback em `$cartoes[0]` mesmo com `$cartaoId > 0` inválido/alheio antes dos POSTs (L23-45).
- `sistema/cartoes.php`, `sistema/contas.php`, `sistema/categorias.php` -- ações `salvar`/`alternar`/`excluir` caem em `INSERT` ou no-op silencioso quando `$id > 0` não pertence ao perfil.
- `sistema/servicos/InvestimentoService.php` -- `investimento_salvar()` (L222-249) faz `INSERT` quando `$id > 0` falha `pertence_ao_perfil()`.
- `sistema/auth_check.php` -- L12-44 chama `exigir_login*()`/`garantir_perfil()` antes de validar `ativo`/`aprovacao`/`senha_sig`, e só expira `FINMANTER`.
- `sistema/bootstrap.php` -- `sessao_reiniciar()` (L57-67) não checa `PHP_SESSION_ACTIVE` nem `session_create_id() === false`.
- `sistema/api_cenario_atualizar.php` -- L7-18 sem `Allow: POST`, sem `Retry-After`, sem lock e grava `cenario_manual_em` antes de `cenario_atualizar_tudo(true)`.
- `sistema/servicos/LimiteService.php` -- `limite_consumir()` (L45-78) e `limite_exigir_api()` (L101-107) como referência de transação/`FOR UPDATE` e `Retry-After`.
- `sistema/servicos/CadastroPublicoService.php` -- `cadastro_senha_valida()` (L58-79) e `CADASTRO_SENHA_MIN` (10).
- `sistema/login.php` (L15, L75), `sistema/servicos/PermissaoService.php` (`usuario_salvar()` L187-192, `perfil_trocar_senha()` L298-316, `login_autenticar()` L397-418), `sistema/usuarios.php` (L175, L216).
- `sistema/servicos/PerfilService.php` (`perfil_id()` L43-46), `sistema/servicos/FormatoService.php` (`data_br()` L35-41).
- `sistema/api_cenario_perfil.php` (L19) e `sistema/api_resgate_previa.php` (L12-13).
- `tools/ci/testes_seguranca.php`, `tools/ci/testes_usuarios.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/fatura.php` -- Validar `pertence_ao_perfil()` em `cp`/`cat`/`pos_inv`, `$_POST['cat']` e `cartao_id` sem fallback em `POST` -- Impede IDOR e mutação no cartão errado.
- [x] `sistema/cartoes.php`, `sistema/contas.php`, `sistema/categorias.php`, `sistema/servicos/InvestimentoService.php` -- Rejeitar `$id > 0` inexistente ou alheio com `InvalidArgumentException` em `salvar`/`alternar`/`excluir` -- Evita criação silenciosa e IDOR.
- [x] `sistema/auth_check.php`, `sistema/bootstrap.php` -- Validar usuário antes de `garantir_perfil()`, expirar cookie `session_name()`, e proteger `sessao_reiniciar()` (`PHP_SESSION_ACTIVE` e `session_create_id()`) -- Endurece ciclo de sessão.
- [x] `sistema/api_cenario_atualizar.php`, `sistema/api_cenario_perfil.php`, `sistema/api_resgate_previa.php` -- Lock/transação em `cenario_manual_em` gravado após sucesso, `Allow: POST`, `Retry-After`, e validação de chaves/escalares -- Corrige corrida e avisos de tipo.
- [x] `sistema/login.php`, `sistema/servicos/PermissaoService.php`, `sistema/usuarios.php` -- Padronizar `cadastro_senha_valida()` (10 chars), rate limit em `perfil_trocar_senha()`, e aplicar decisão sobre `login_autenticar()` -- Unifica política de senhas e protege troca de senha.
- [x] `sistema/servicos/PerfilService.php`, `sistema/servicos/FormatoService.php` -- Proteger `perfil_id()` sem sessão e `data_br()` contra `strtotime() === false` -- Evita notices e `31/12/1969`.
- [x] `tools/ci/testes_seguranca.php`, `tools/ci/testes_usuarios.php` -- Adicionar testes negativos de IDOR, senha fraca/10 chars, rate limit em troca de senha, sessão e APIs -- Garante cobertura da matriz de I/O.
- [x] `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Incrementar versão, registrar novidade (horário de Brasília) e validação com evidência -- Cumpre política do `AGENTS.md`.

**Acceptance Criteria:**
- E05-REQ-01: WHEN uma mutação em `importar_extrato.php`, `importar_fatura.php`, `fatura.php`, `cartoes.php`, `contas.php`, `categorias.php` ou `investimento_salvar()` receber ID de outro perfil ou inexistente (`$id > 0`), the system shall rejeitar/descartar o ID sem criar registro nem cair em `$cartoes[0]`.
- E05-REQ-02: WHEN `auth_check.php`, `sessao_reiniciar()`, `api_cenario_atualizar.php`, `login.php`, `usuario_salvar()`, `perfil_trocar_senha()`, `perfil_id()` ou `data_br()` forem acionados com sessão inválida, concorrência ou senha < 10 chars/fraca, the system shall aplicar as validações endurecidas, headers (`Allow`/`Retry-After`), rate limit e política única de senhas.

## Implementation Notes

## Plan Change Log

## Review Triage Log

- Pass 1 (`quick`): 0 achados (`high: 0, medium: 0, low: 0, false: 0, maybe-false: 0`). Nenhum desvio ou defeito encontrado no diff.

## Verification

**Commands:**
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` -- expected: 0 erros de sintaxe PHP.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_js_embutido.sh` -- expected: 0 erros de JS embutido.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_seguranca.php` -- expected: 100% dos testes passando.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_usuarios.php` -- expected: 100% dos testes passando.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: 100% dos testes passando.
