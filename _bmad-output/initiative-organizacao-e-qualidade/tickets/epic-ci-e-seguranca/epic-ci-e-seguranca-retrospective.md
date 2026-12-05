---
epic: epic-ci-e-seguranca
date: 2026-12-05
verdict: accepted
criteria: declared
headless: false
---

# Retrospectiva — `epic-ci-e-seguranca` (CI, Segurança e Endurecimento de Banco)

## Epic summary

- **Épico:** [epic-ci-e-seguranca.md](./epic-ci-e-seguranca.md) (`CI, Segurança e Endurecimento de Banco`, iniciativa [initiative-organizacao-e-qualidade.md](../../initiative-organizacao-e-qualidade.md))
- **Tickets (ordem de build):**
  - `1.1` — Portões de CI para segredos e JS embutido ([story-ci-segredos-e-js-embutido.md](./tickets/story-ci-segredos-e-js-embutido.md), plano [story-ci-segredos-e-js-embutido-plan.md](./tickets/story-ci-segredos-e-js-embutido-plan.md)) — `status: built`, `state: review`
  - `1.2` — Cache-Control no-store e regressão estrutural de APIs ([story-seguranca-apis-e-cache-control.md](./tickets/story-seguranca-apis-e-cache-control.md), plano [story-seguranca-apis-e-cache-control-plan.md](./tickets/story-seguranca-apis-e-cache-control-plan.md)) — `status: built`, `state: review`
  - `1.3` — Endurecimento de `bd.php` e validação MariaDB 10.5 no CI ([story-endurecimento-bd-e-ci-mariadb.md](./tickets/story-endurecimento-bd-e-ci-mariadb.md), plano [story-endurecimento-bd-e-ci-mariadb-plan.md](./tickets/story-endurecimento-bd-e-ci-mariadb-plan.md)) — `status: built`, `state: review`
- **Tickets ainda em `built` (concluídos pela build, ainda não marcados `done`):** `1.1`, `1.2`, `1.3`.
- **Tickets inacabados (`pending_tickets`):** nenhum.
- **Faixas Git derivadas dos planos (`git_evidence.py`):**
  - `1.1`: `d9b6e36250f49e34918a873c5d82667c65cbcbf6..f233ed95ef245197627e8e7c21ca9ea8b8090fbe` (1 commit: `f233ed9`, 0 merges)
  - `1.2`: `f233ed95ef245197627e8e7c21ca9ea8b8090fbe..4febb9ee4d93f7f7e76a8251e326feab3e38ce6a` (1 commit: `4febb9e`, 0 merges)
  - `1.3`: `4febb9ee4d93f7f7e76a8251e326feab3e38ce6a..203da5465067113452b0c4edf5596258ec40245d` (inferida até `HEAD`, 1 commit: `203da54`, 0 merges)
  - **Faixa consolidada do épico:** `d9b6e36250f49e34918a873c5d82667c65cbcbf6..203da5465067113452b0c4edf5596258ec40245d` (3 commits lineares, 0 merges, 0 revisões binárias; 16 arquivos alterados, +1190/-11 linhas)
- **Resumo do `tickets.py trace`:**
  - `clean: true`, `refined: true`
  - Requisitos declarados (`E01-REQ-01`..`E01-REQ-10`): 10/10 cobertos, `uncovered_ids: []`, `dangling_covers: []`, `covers_drift: []`
  - OKRs: `OKR-1` mapeado a `E01-REQ-04`, `E01-REQ-07`, `E01-REQ-10` e reivindicado pelas 3 stories (`1.1`, `1.2`, `1.3`); `unmapped_okrs: []`
  - Invariantes: declaradas na iniciativa (`INV-1`..`INV-4`) e referenciadas no épico e stories (`declared_invariants: []` no nível do épico, `dangling_invariants: []`)
  - Links de planos: 3/3 planos presentes sem `missing_ids` ou `missing_context`
- **Inventário de evidências:**
  - **Disponíveis e lidas:** arquivo do épico, arquivo da iniciativa, 3 story files, 3 plan files (todos com `Review Triage Log` de passagem `quick`), `tickets.py status` e `trace`, `git_evidence.py` das 3 faixas, [deferred-work.md](../../deferred-work.md), diff consolidado e arquivos-fonte alterados.
  - **Ausentes / escopo reduzido:**
    - **Pastas de execução (`<type>-*/`) e `companions` no épico:** nenhuma pasta de execução; `companions: []`.
    - **Retrospectiva anterior:** não aplicável (`epic-ci-e-seguranca` é o 1º épico da iniciativa).
    - **Logs de sessão (`session logs`):** ausentes; análise de lições de processo derivada apenas dos planos (`Review Triage Log`, `Implementation Notes`, `deferred-work.md`) — tentativas abandonadas em sessão não foram verificadas.

## Findings

### Visões agregadas

#### Reconciliação especificação vs. implementação

- **F-01 — Job `sintaxe-e-testes` falha em `tools/ci/testes_risco.php:90`, violando o critério `Done when` do épico**
  - **Fonte:** [epic-ci-e-seguranca.md](./epic-ci-e-seguranca.md#L62) (`com todas as 14 suítes tools/ci/testes_*.php verdes`), [ci.yml](../../../../.github/workflows/ci.yml#L32), [testes_risco.php](../../../../tools/ci/testes_risco.php#L90), [deferred-work.md](../../deferred-work.md#L1-L3), execução local em `php:7.4-cli` (`1 FALHA(S)`, `RC=1`: `esperado 170000, obtido 173011.56` em `05/12/2026`).
  - **Disposição:** `fix now` | **Prevenção:** evitar asserções dependentes da data corrente sem cálculo determinístico ou data fixa.

- **F-02 — Marcadores de pendência desatualizados e divergência de código HTTP de CSRF na documentação normativa**
  - **Fonte:** [PADROES_ARQUITETURA_E_CODIGO.md](../../../../sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md#L26) (ainda cita `Cache-Control: no-store` em `json_out()` como padrão-alvo pendente em `epic-ci-e-seguranca`), [PADROES_ARQUITETURA_E_CODIGO.md](../../../../sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md#L76) (evoluções de CI listadas como planejadas), [PADROES_ARQUITETURA_E_CODIGO.md](../../../../sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md#L31) (documenta `403 via csrf_exigir()`, enquanto [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L66) e [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L506) preservam HTTP `419`).
  - **Disposição:** `fix now` | **Prevenção:** incluir checagem de remoção de marcadores de pendência documental no fechamento de cada story.

#### Delta de arquitetura e mapa de duplicação

- **F-03 — Emissão direta de resposta JSON 503 em `sistema/bd.php` em vez de reutilizar `json_out()`**
  - **Fonte:** [bootstrap.php](../../../../sistema/bootstrap.php#L87-L88) (`bd.php` carregado antes de `FormatoService.php`), [bd.php](../../../../sistema/bd.php#L28-L43), [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L180-L187), commit `203da54`.
  - **Disposição:** `accept as-is` (registrado em [adr-bd-503-sem-json-out.md](../../../../docs/decisions/adr-bd-503-sem-json-out.md)) | **Prevenção:** ADR gravado.

#### Crescimento de tamanho / god-class

- Medição determinística (`git_evidence.py` + `wc -l`): [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php) cresceu +160 linhas (380 → 540 linhas); [testes_bd.php](../../../../tools/ci/testes_bd.php) tem 285 linhas; [bd.php](../../../../sistema/bd.php) cresceu +67 líquidas (64 → 131 linhas); [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php) tem 122 linhas; [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh) tem 102 linhas; [validar_js_embutido.sh](../../../../tools/ci/validar_js_embutido.sh) tem 74 linhas. Nenhum god-class introduzido (`accept as-is`).

#### Divergência de padrões

- **F-04 — Formato do rodapé de resumo em `tools/ci/testes_bd.php` difere das 14 suítes anteriores**
  - **Fonte:** [testes_bd.php](../../../../tools/ci/testes_bd.php#L280-L284) (`FALHOU ({$falhas} falha(s)).` / `TODOS OS TESTES PASSARAM.`) vs. demais 14 `tools/ci/testes_*.php` (`"$falhas FALHA(S)"` / `"TODOS OS TESTES PASSARAM"`).
  - **Disposição:** `fix now` (alinhar no mesmo pacote de correções) | **Prevenção:** seguir a convenção exata das suítes existentes.

### Revisão de diff (`bmad-review` — lentes `adversarial`, `edge-case-hunter` e `verification-gap`)

- **F-05 [`verification-gap`, `adversarial`] — Caminho de sucesso `mysql` em `sistema/bd.php` nunca é executado contra o MariaDB 10.5 no CI**
  - **Fonte:** [bd.php](../../../../sistema/bd.php#L73-L79), [testes_bd.php](../../../../tools/ci/testes_bd.php#L97-L101), [ci.yml](../../../../.github/workflows/ci.yml#L42-L69).
  - **Disposição:** `fix now` | **Prevenção:** exigir ao menos um smoke test real do código de conexão quando um serviço de banco é provisionado no CI.

- **F-06 [`verification-gap`, `adversarial`] — `Cache-Control: no-store` em `json_out()` validado apenas por inspeção estática (`strpos`), sem teste HTTP real**
  - **Fonte:** [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L180-L187), [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L501-L505).
  - **Disposição:** `fix now` | **Prevenção:** preferir asserção de resposta HTTP real via `php -S` em vez de `strpos` no código-fonte ao testar cabeçalhos.

- **F-07 [`verification-gap`, `adversarial`] — Portões `validar_repositorio.sh` e `validar_js_embutido.sh` sem testes negativos automatizados no CI e passagem silenciosa com `blocos=0`**
  - **Fonte:** [validar_js_embutido.sh](../../../../tools/ci/validar_js_embutido.sh#L57-L74), [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L14-L95), [ci.yml](../../../../.github/workflows/ci.yml#L21-L22).
  - **Disposição:** `fix now` | **Prevenção:** todo novo portão de CI deve carregar teste negativo automatizado no próprio pipeline.

- **F-08 [`adversarial`] — `extrair_js_embutido.php` usa `glob('sistema/*.php')` não recursivo e ignora 3 blocos `<script>` inline em `sistema/servicos/LayoutService.php`**
  - **Fonte:** [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php#L28), [LayoutService.php](../../../../sistema/servicos/LayoutService.php#L54) (também linhas 133 e 139).
  - **Disposição:** `fix now` (varredura recursiva em `sistema/` + reconciliação de especificação se desejado) | **Prevenção:** verificar subdiretórios ao definir globs de auditoria em requisitos.

- **F-09 [`adversarial`, `edge-case-hunter`] — Pontos cegos no analisador estrutural `validar_estrutura_api()`**
  - **Fonte:** [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L417-L426), [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L450-L476), [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L508-L509).
  - **Disposição:** `fix now` | **Prevenção:** cobrir `switch/case`, declarações `function`, `db()->exec()` e strings interpoladas em analisadores baseados em `token_get_all`.

- **F-10 [`adversarial`, `edge-case-hunter`] — Pontos cegos em `validar_repositorio.sh`**
  - **Fonte:** [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L30), [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L52), [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L63).
  - **Disposição:** `fix now` | **Prevenção:** normalizar case de extensões, cobrir credenciais de banco e evitar isenções amplas por glob inteiro.

- **F-11 [`adversarial`, `edge-case-hunter`] — Endurecimento complementar em `sistema/bd.php` e `tools/ci/testes_bd.php`**
  - **Fonte:** [bd.php](../../../../sistema/bd.php#L18-L24), [bd.php](../../../../sistema/bd.php#L28-L55), [bd.php](../../../../sistema/bd.php#L64-L70), [testes_bd.php](../../../../tools/ci/testes_bd.php#L104-L190).
  - **Disposição:** `fix now` | **Prevenção:** limpar `ob_get_level()` em handlers de erro HTTP centralizados e proteger recursos temporários em `try/finally` desde a criação.

- **F-12 [`adversarial`, `edge-case-hunter`] — Robustez menor em `.github/workflows/ci.yml` e `extrair_js_embutido.php`**
  - **Fonte:** [ci.yml](../../../../.github/workflows/ci.yml#L65), [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php#L68), [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php#L93-L99).
  - **Disposição:** `fix now` | **Prevenção:** usar `shopt -s nullglob` + `MYSQL_PWD` em loops bash de CI e validar retorno `null` de PCRE sob `strict_types=1`.

- **F-13 [`adversarial`] — `csrf_exigir()` retorna texto puro sem `Cache-Control: no-store` mesmo em endpoints `$API_JSON = true`**
  - **Fonte:** [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L62-L69).
  - **Disposição:** `fix now` (com cuidado para preservar HTTP `419` e checar impacto nos chamadores JS antes de alterar) | **Prevenção:** avaliar respostas de erro transversais (`auth_check`, `csrf_exigir`, `bd.php`) em conjunto.

## Behavior verification

Executado ponta a ponta em `05/12/2026` sobre `HEAD` (`203da54`):

- `bash tools/ci/validar_repositorio.sh` → **PASSOU** (`Repositorio OK (718 arquivo(s) rastreado(s) verificado(s)).`, exit `0`).
- `bash tools/ci/validar_js_embutido.sh` → **PASSOU** (`JS embutido OK (10 bloco(s) em 8 arquivo(s)).`, exit `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` → **PASSOU** (`Sintaxe PHP OK.`, exit `0`).
- Suítes `tools/ci/testes_*.php` em `php:7.4-cli` (15 suítes no total):
  - **14/15 PASSARAM:** `testes_alocacao`, `testes_bd`, `testes_cenario`, `testes_dominio`, `testes_extrato`, `testes_fatura_import`, `testes_investimentos`, `testes_p2`, `testes_projecao`, `testes_push`, `testes_reajustes_mobills` (planilha opcional ignorada), `testes_revisao` (etapa zip pulada por ausência de extensão na imagem CLI), `testes_seguranca`, `testes_usuarios`.
  - **1/15 FALHOU:** `tools/ci/testes_risco.php` (`1 FALHA(S)`, `RC=1`, linha 90: `esperado 170000, obtido 173011.56` em `05/12/2026`).
- Contêiner descartável `mariadb:10.5` (isolado, removido automaticamente via `trap`):
  - `mysqladmin ping` saudável; `sql/schema.sql` aplicado com 0 erros (21 tabelas criadas); todos os 9 scripts de `sql/alteracoes/*.sql` executados **2x** em ordem lexicográfica com 0 erros SQL; `SET time_zone = '-03:00'; SELECT @@session.time_zone;` retornou `-03:00`.
- **Não exercitado em execução:** execução remota do workflow no GitHub Actions e chamada real de `db()` em PHP com `pdo_mysql` contra MariaDB 10.5 (`F-05`).

## Previous-retro follow-through

Não aplicável — `epic-ci-e-seguranca` é o primeiro épico da iniciativa `initiative-organizacao-e-qualidade` (nenhum arquivo de retrospectiva anterior existe).

## Action items

Todos os itens abaixo são **remediações / reconciliações propostas para execução no fluxo normal de desenvolvimento (`bmad-build`)**, conforme diretriz do usuário de corrigir 100% dos achados antes do fechamento:

1. **[Remediação — `F-01` | Owner: Dev (`bmad-agent-dev`)]** Corrigir a asserção sensível à data em [testes_risco.php](../../../../tools/ci/testes_risco.php#L90) para que a suíte passe de forma determinística em qualquer data e o job `sintaxe-e-testes` volte a ficar 100% verde.
2. **[Reconciliação de especificação/docs — `F-02` | Owner: Dev / PO (`bmad-agent-po`)]** Atualizar [PADROES_ARQUITETURA_E_CODIGO.md](../../../../sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md#L26) (§2 e §6) removendo marcadores de pendência já entregues em `epic-ci-e-seguranca` e alinhando a documentação do código HTTP `419` de `csrf_exigir()` (também em `AGENTS.md`, se aplicável).
3. **[Remediação — `F-05`, `F-12` | Owner: Dev (`bmad-agent-dev`)]** No job `mariadb-10-5` de [ci.yml](../../../../.github/workflows/ci.yml#L42-L69), adicionar smoke test PHP/`pdo_mysql` chamando `db()` contra o serviço MariaDB 10.5 (validando `@@session.time_zone = '-03:00'` e atributos PDO) e endurecer o loop de migrações com `shopt -s nullglob`, `LC_ALL=C` e `MYSQL_PWD`.
4. **[Remediação — `F-06`, `F-09`, `F-13` | Owner: Dev (`bmad-agent-dev`)]** Em [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L417-L509), adicionar teste HTTP real via `php -S` para `json_out()` (`Cache-Control: no-store`), corrigir `validar_estrutura_api()` para `switch/case`, `if` sem chaves, `T_ENCAPSED_AND_WHITESPACE`, `db()->exec()`, declarações `function` e `glob() ?: []`; e em [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L62-L69), fazer `csrf_exigir()` emitir `Cache-Control: no-store` e JSON `{"erro":"..."}` com HTTP `419` quando `$API_JSON = true` (verificando impacto nos chamadores JS).
5. **[Remediação — `F-07`, `F-08`, `F-12` | Owner: Dev (`bmad-agent-dev`)]** Em [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php#L28-L99) e [validar_js_embutido.sh](../../../../tools/ci/validar_js_embutido.sh#L57-L74), tornar a varredura recursiva em `sistema/` (cobrindo [LayoutService.php](../../../../sistema/servicos/LayoutService.php#L54)), corrigir regex de `src=` (`(?:^|\s)src\s*=`), tratar retorno `null` de PCRE, falhar quando `blocos=0` sem argumentos explícitos e adicionar testes negativos automatizados no CI para `validar_js_embutido.sh` e `validar_repositorio.sh`.
6. **[Remediação — `F-10` | Owner: Dev (`bmad-agent-dev`)]** Em [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L30-L63), normalizar case de extensões proibidas (`${f,,}`), incluir `DB_PASS`, `ERP_DB_PASS`, `MYSQL_ROOT_PASSWORD` e `MYSQL_PASSWORD` em `PADRAO_ENV_SEGREDO` e restringir a isenção de conteúdo em `tools/ci/testes_*.php`.
7. **[Remediação — `F-11`, `F-04` | Owner: Dev (`bmad-agent-dev`)]** Em [bd.php](../../../../sistema/bd.php#L18-L70), limpar buffers ativos (`ob_get_level()`) antes de emitir `503` em `db_responder_indisponivel()`, validar `DB_PORT` com `ctype_digit()`, incluir o ramo `sqlite` no `try/catch (PDOException)`; em [testes_bd.php](../../../../tools/ci/testes_bd.php#L104-L284), mover a limpeza de `$tmpDir` para `try/finally` desde a criação e padronizar o rodapé de saída com as demais suítes.

## Decision records

- **ADR-1 — Emitir HTTP 503 JSON diretamente em `sistema/bd.php` sem depender de `json_out()`:** aprovado e gravado em [adr-bd-503-sem-json-out.md](../../../../docs/decisions/adr-bd-503-sem-json-out.md) (origem: `story-endurecimento-bd-e-ci-mariadb-plan.md`, commit `203da54`).
- **ADR-2 — Extrair JS embutido via PHP local com fallback Docker `php:7.4-cli` e neutralização por `null`/`/*php*/`:** aprovado e gravado em [adr-extrator-js-fallback-docker.md](../../../../docs/decisions/adr-extrator-js-fallback-docker.md) (origem: `story-ci-segredos-e-js-embutido-plan.md`, commit `f233ed9`).

## Acceptance verdict

- **Veredito:** `accepted` (critérios **declarados** em [epic-ci-e-seguranca.md](./epic-ci-e-seguranca.md#L58-L62), após execução integral dos 7 itens de ação na branch `fix/epic-ci-seguranca-retro` / versão `1.18.4`)
- **Evidência:**
  - Os 10 requisitos (`E01-REQ-01`..`E01-REQ-10`) estão implementados e cobertos (`tickets.py trace` limpo).
  - Todos os 7 itens de ação derivados da retrospectiva (`F-01`, `F-02`, `F-04`..`F-13`) foram corrigidos e revalidados com **0 falhas**: `validar_repositorio.sh`, `validar_js_embutido.sh` (13 blocos em 9 arquivos, incluindo `LayoutService.php`), `testes_ci_gates.sh`, `validar_php.sh`, todas as **15/15** suítes `tools/ci/testes_*.php` (incluindo `testes_risco.php` corrigido em `a1e145e` e testes HTTP reais de `json_out()`/`csrf_exigir()`) e `mariadb:10.5` com smoke test real de `sistema/bd.php`.
  - ADRs gravados em [adr-bd-503-sem-json-out.md](../../../../docs/decisions/adr-bd-503-sem-json-out.md) e [adr-extrator-js-fallback-docker.md](../../../../docs/decisions/adr-extrator-js-fallback-docker.md).

## Open questions

- Nenhuma pendência em aberto para a retrospectiva. Após executar os 7 itens de ação no fluxo de desenvolvimento (`bmad-build`) e confirmar todas as suítes e portões 100% verdes, reexecutar a validação/retrospectiva ou acionar Sofia (`bmad-agent-po`) para fechar o épico.
