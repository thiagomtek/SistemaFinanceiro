---
epic: epic-ci-e-seguranca
date: 2026-12-05
verdict: pending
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
  - **Observação:** Defeito pré-existente por deriva temporal (não introduzido por este épico), mas mantém o pipeline `sintaxe-e-testes` permanentemente vermelho no GitHub Actions.
  - **Disposição (proposta):** `fix now` (remediação imediata antes de considerar o CI 100% verde) | **Prevenção:** evitar asserções dependentes da data corrente sem cálculo determinístico ou janela de data fixa.

- **F-02 — Marcadores de pendência desatualizados e divergência de código HTTP de CSRF na documentação normativa**
  - **Fonte:** [PADROES_ARQUITETURA_E_CODIGO.md](../../../../sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md#L26) (ainda cita `Cache-Control: no-store` em `json_out()` como padrão-alvo pendente em `epic-ci-e-seguranca`), [PADROES_ARQUITETURA_E_CODIGO.md](../../../../sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md#L76) (evoluções de CI listadas como planejadas), [PADROES_ARQUITETURA_E_CODIGO.md](../../../../sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md#L31) (documenta `403 via csrf_exigir()`, enquanto [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L66) e [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L506) preservam HTTP `419`).
  - **Disposição (proposta):** `fix now` (reconciliar `PADROES_ARQUITETURA_E_CODIGO.md` §2 e §6 e alinhar a documentação do código HTTP `419` de `csrf_exigir()`) | **Prevenção:** incluir checagem de remoção de marcadores de pendência documental no fechamento de cada story (como feito na story `1.3` para §4, mas omitido na `1.2` para §2).

#### Delta de arquitetura e mapa de duplicação

- **F-03 — Emissão direta de resposta JSON 503 em `sistema/bd.php` em vez de reutilizar `json_out()`**
  - **Fonte:** [bootstrap.php](../../../../sistema/bootstrap.php#L87-L88) (`bd.php` carregado antes de `FormatoService.php`), [bd.php](../../../../sistema/bd.php#L28-L43), [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L180-L187), commit `203da54`.
  - **Observação:** Duplicação intencional e tecnicamente necessária pela ordem de inicialização do bootstrap; mantém `Cache-Control: no-store` e `Content-Type: application/json; charset=utf-8` consistentes com `json_out()`.
  - **Disposição (proposta):** `accept as-is` (registrar como ADR para evitar refatorações futuras que quebrem o bootstrap) | **Prevenção:** nenhuma além do ADR.

#### Crescimento de tamanho / god-class

- Medição determinística (`git_evidence.py` + `wc -l`): [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php) cresceu +160 linhas (380 → 540 linhas); [testes_bd.php](../../../../tools/ci/testes_bd.php) tem 285 linhas; [bd.php](../../../../sistema/bd.php) cresceu +67 líquidas (64 → 131 linhas); [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php) tem 122 linhas; [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh) tem 102 linhas; [validar_js_embutido.sh](../../../../tools/ci/validar_js_embutido.sh) tem 74 linhas. Nenhum god-class foi introduzido; `testes_seguranca.php` (540 linhas) é o único arquivo de teste acima de 500 linhas (`accept as-is`).

#### Divergência de padrões

- **F-04 — Formato do rodapé de resumo em `tools/ci/testes_bd.php` difere das 14 suítes anteriores**
  - **Fonte:** [testes_bd.php](../../../../tools/ci/testes_bd.php#L280-L284) (`FALHOU ({$falhas} falha(s)).` / `TODOS OS TESTES PASSARAM.`) vs. demais 14 `tools/ci/testes_*.php` (`"$falhas FALHA(S)"` / `"TODOS OS TESTES PASSARAM"`).
  - **Disposição (proposta):** `accept as-is` (códigos de saída `0`/`1` idênticos) | **Prevenção:** padronizar helper de teste se um runner único for criado futuramente.

### Revisão de diff (`bmad-review` — lentes `adversarial`, `edge-case-hunter` e `verification-gap`)

- **F-05 [`verification-gap`, `adversarial`] — Caminho de sucesso `mysql` em `sistema/bd.php` nunca é executado contra o MariaDB 10.5 no CI**
  - **Fonte:** [bd.php](../../../../sistema/bd.php#L73-L79), [testes_bd.php](../../../../tools/ci/testes_bd.php#L97-L101) (verifica `db_mysql_opcoes()` e `SET time_zone` apenas por `strpos()` no texto-fonte), [ci.yml](../../../../.github/workflows/ci.yml#L42-L69) (job `mariadb-10-5` roda apenas o cliente CLI `mysql`, nunca invoca PHP/PDO via `bd.php`).
  - **Disposição (proposta):** `defer` (adicionar smoke test PHP/`db()` no job `mariadb-10-5` validando `SELECT @@session.time_zone = '-03:00'` e atributos PDO reais) | **Prevenção:** exigir ao menos uma execução real do código de conexão quando um serviço de banco é provisionado no CI.

- **F-06 [`verification-gap`, `adversarial`] — `Cache-Control: no-store` em `json_out()` validado apenas por inspeção estática (`strpos`), sem teste HTTP real**
  - **Fonte:** [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L180-L187), [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L501-L505) (usa `ReflectionFunction` + `strpos`), em contraste com [testes_bd.php](../../../../tools/ci/testes_bd.php#L151-L260) que já valida cabeçalhos HTTP reais via `php -S`.
  - **Disposição (proposta):** `defer` (adicionar teste HTTP via `php -S` em `testes_seguranca.php` para `json_out()`) | **Prevenção:** preferir asserção de resposta HTTP real em vez de `strpos` no código-fonte ao testar cabeçalhos.

- **F-07 [`verification-gap`, `adversarial`] — Portões `validar_repositorio.sh` e `validar_js_embutido.sh` sem testes negativos automatizados no CI e passagem silenciosa com `blocos=0`**
  - **Fonte:** [validar_js_embutido.sh](../../../../tools/ci/validar_js_embutido.sh#L57-L74) (retorna `0` quando `blocos=0`), [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L14-L95), [ci.yml](../../../../.github/workflows/ci.yml#L21-L22).
  - **Disposição (proposta):** `defer` (falhar quando `blocos=0` sem argumentos explícitos e incluir testes negativos automatizados de ambos os scripts no CI) | **Prevenção:** todo novo portão de CI deve carregar teste negativo automatizado além do teste manual na entrega.

- **F-08 [`adversarial`] — `extrair_js_embutido.php` usa `glob('sistema/*.php')` não recursivo e ignora 3 blocos `<script>` inline em `sistema/servicos/LayoutService.php`**
  - **Fonte:** [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php#L28), [LayoutService.php](../../../../sistema/servicos/LayoutService.php#L54) (também linhas 133 e 139, confirmadas via `grep -rn "<script" sistema/`).
  - **Observação:** Cumpre literalmente `E01-REQ-03` (`sistema/*.php`), mas deixa sem validação de sintaxe JS os scripts do layout global.
  - **Disposição (proposta):** `defer` (evoluir varredura para recursiva em `sistema/` e reconciliar a especificação, idealmente antes do `epic-ui-e-pendencias-p3`) | **Prevenção:** verificar subdiretórios ao definir globs de auditoria em requisitos.

- **F-09 [`adversarial`, `edge-case-hunter`] — Pontos cegos no analisador estrutural `validar_estrutura_api()`**
  - **Fonte:** [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L417-L426) (`$pilhaCsrf` vaza estado entre ramos `case`/`default` de `switch` e `if` sem chaves), [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L450-L476) (ignora SQL em strings interpoladas `T_ENCAPSED_AND_WHITESPACE`, chamadas diretas `db()->exec()` e trata declarações `function` com verbo de escrita como chamadas), [testes_seguranca.php](../../../../tools/ci/testes_seguranca.php#L508-L509) (`glob()` sem fallback `?: []`).
  - **Observação:** Os 9 `sistema/api_*.php` atuais estão corretos; risco incide sobre futuros endpoints.
  - **Disposição (proposta):** `defer` (endurecer o parser de tokens em `validar_estrutura_api()`) | **Prevenção:** testar `switch/case`, declarações de helper e strings interpoladas em analisadores estáticos baseados em `token_get_all`.

- **F-10 [`adversarial`, `edge-case-hunter`] — Pontos cegos em `validar_repositorio.sh`**
  - **Fonte:** [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L30) (extensões `.KEY`/`.P12`/`.PFX` em maiúsculas não casam), [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L52) (isenção de conteúdo para todo `tools/ci/testes_*.php`), [validar_repositorio.sh](../../../../tools/ci/validar_repositorio.sh#L63) (`PADRAO_ENV_SEGREDO` não inclui `DB_PASS`, `ERP_DB_PASS`, `MYSQL_ROOT_PASSWORD`, `MYSQL_PASSWORD`).
  - **Disposição (proposta):** `defer` (normalizar case das extensões, ampliar lista de variáveis sensíveis e restringir isenções de teste) | **Prevenção:** evitar isenções por glob inteiro quando um arquivo de teste pode receber segredos reais por acidente.

- **F-11 [`adversarial`, `edge-case-hunter`] — Endurecimento complementar em `sistema/bd.php` e `tools/ci/testes_bd.php`**
  - **Fonte:** [bd.php](../../../../sistema/bd.php#L18-L24) (`DB_PORT` não validado como numérico), [bd.php](../../../../sistema/bd.php#L28-L55) (`db_responder_indisponivel()` não limpa buffers ativos `ob_get_level()` antes do `503`), [bd.php](../../../../sistema/bd.php#L64-L70) (ramo `sqlite` fora do `try/catch`), [testes_bd.php](../../../../tools/ci/testes_bd.php#L104-L190) (limpeza de `$tmpDir` só começa no `try` da linha 189).
  - **Disposição (proposta):** `defer` | **Prevenção:** limpar `ob_get_level()` em handlers de erro HTTP centralizados.

- **F-12 [`adversarial`, `edge-case-hunter`] — Robustez menor em `.github/workflows/ci.yml` e `extrair_js_embutido.php`**
  - **Fonte:** [ci.yml](../../../../.github/workflows/ci.yml#L65) (`for f in $(LC_ALL=C ls sql/alteracoes/*.sql)` sensível a espaços/glob vazio e senha `-pci_root_pass` em argumento CLI), [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php#L68) (`\bsrc\s*=` casa `data-src=`), [extrair_js_embutido.php](../../../../tools/ci/extrair_js_embutido.php#L93-L99) (`preg_replace_callback` sem checagem de `null` sob `strict_types=1`).
  - **Disposição (proposta):** `defer` | **Prevenção:** usar `shopt -s nullglob` + `MYSQL_PWD` em loops bash de CI.

- **F-13 [`adversarial`] — `csrf_exigir()` retorna texto puro sem `Cache-Control: no-store` mesmo em endpoints `$API_JSON = true`**
  - **Fonte:** [FormatoService.php](../../../../sistema/servicos/FormatoService.php#L62-L69).
  - **Observação:** Fora do escopo da story `1.2` (que proibiu alterar `csrf_exigir()`), mas gera inconsistência para clientes `fetch().json()` em erro `419`.
  - **Disposição (proposta):** `defer` (registrar como melhoria de contrato de API) | **Prevenção:** avaliar respostas de erro transversais (`auth_check`, `csrf_exigir`, `bd.php`) em conjunto.

## Behavior verification

Executado ponta a ponta em `05/12/2026` sobre `HEAD` (`203da54`):

- `bash tools/ci/validar_repositorio.sh` → **PASSOU** (`Repositorio OK (718 arquivo(s) rastreado(s) verificado(s)).`, exit `0`).
- `bash tools/ci/validar_js_embutido.sh` → **PASSOU** (`JS embutido OK (10 bloco(s) em 8 arquivo(s)).`, exit `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` → **PASSOU** (`Sintaxe PHP OK.`, exit `0`).
- Suítes `tools/ci/testes_*.php` em `php:7.4-cli` (15 suítes no total):
  - **14/15 PASSARAM:** `testes_alocacao`, `testes_bd`, `testes_cenario`, `testes_dominio`, `testes_extrato`, `testes_fatura_import`, `testes_investimentos`, `testes_p2`, `testes_projecao`, `testes_push`, `testes_reajustes_mobills` (etapa planilha ignorada por ausência local), `testes_revisao` (etapa zip pulada por ausência de extensão na imagem CLI), `testes_seguranca`, `testes_usuarios`.
  - **1/15 FALHOU:** `tools/ci/testes_risco.php` (`1 FALHA(S)`, `RC=1`, linha 90: `esperado 170000, obtido 173011.56` em `05/12/2026`).
- Contêiner descartável `mariadb:10.5` (isolado, removido automaticamente via `trap`):
  - `mysqladmin ping` saudável; `sql/schema.sql` aplicado com 0 erros (21 tabelas criadas); todos os 9 scripts de `sql/alteracoes/*.sql` executados **2x** em ordem lexicográfica com 0 erros SQL; `SET time_zone = '-03:00'; SELECT @@session.time_zone;` retornou `-03:00`.
- **Não exercitado em execução:** execução remota do workflow no GitHub Actions (branch `feat/1-3-endurecimento-bd-ci-mariadb` ainda não mesclada/enviada) e chamada real de `db()` em PHP com extensão `pdo_mysql` contra MariaDB 10.5 (ver `F-05`).

## Previous-retro follow-through

Não aplicável — `epic-ci-e-seguranca` é o primeiro épico da iniciativa `initiative-organizacao-e-qualidade` (nenhum arquivo de retrospectiva anterior existe).

## Action items

_Aguardando confirmação do usuário na Fase 4._

## Decision records

_Aguardando decisão do usuário na Fase 4 sobre as propostas abaixo:_
- **Proposta ADR-1 (`adr-bd-503-sem-json-out.md`):** `sistema/bd.php` emite resposta HTTP `503` JSON diretamente em `db_responder_indisponivel()` em vez de chamar `json_out()`, pois `bootstrap.php` carrega `bd.php` antes de `FormatoService.php` (origem: `story-endurecimento-bd-e-ci-mariadb-plan.md`, commit `203da54`, governa `E01-REQ-09`).
- **Proposta ADR-2 (`adr-extrator-js-fallback-docker.md`):** `tools/ci/validar_js_embutido.sh` usa `php` local com fallback automático para `docker run ... php:7.4-cli` e neutraliza tags PHP como `null`/`/*php*/` preservando linhas (origem: `story-ci-segredos-e-js-embutido-plan.md`, commit `f233ed9`, governa `E01-REQ-03` e `INV-2`).

## Acceptance verdict

_Aguardando decisão do usuário na Fase 4 (veredito de máquina preliminar: `rejected` pelo critério literal de `Done when` sobre `testes_risco.php`, ou `accepted-with-open-items` caso o usuário confirme o diferimento do defeito pré-existente `F-01`)._

## Open questions

1. O defeito pré-existente `tools/ci/testes_risco.php:90` (`F-01`) deve bloquear a aceitação deste épico (`rejected` até corrigir) ou ser aceito como item aberto rastreado (`accepted-with-open-items`) com correção imediata em paralelo?
2. Quais propostas de ADR (`ADR-1` e/ou `ADR-2`) você deseja aprovar para gravação?
3. Deseja rodar a **Fase 3 (Discussão em equipe / `bmad-party-mode`)** sobre esses achados antes de finalizar a retrospectiva?
