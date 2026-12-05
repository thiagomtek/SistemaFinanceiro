---
title: 'Arquivamento de validações e particionamento de requisitos'
type: chore
ticket: '2'
created: '2026-12-05'
status: built
baseline_revision: '87ca8562c8fabf34ce1317f8397b92e4b2ef99e5'
route: full
route_source: auto
risk: low
review: quick
review_source: pinned
lenses_ran:
  - quick
review_loop_iteration: 0
context:
  - sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md
  - sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md
  - sistema/documentacao/README.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Traces:** E02-REQ-04, E02-REQ-05, E02-REQ-06, INV-2, OKR-2

**Problem:** Os dois maiores documentos de `sistema/documentacao/` ultrapassam o teto de 50 KB (`VALIDACOES_FUNCIONALIDADES.md` com 105,5 KB / 56 entradas `##` e `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` com 54,4 KB / 86 identificadores `RN-*`), prejudicando a leitura por agentes e desenvolvedores.

**Approach:** Arquivar o histórico antigo de `VALIDACOES_FUNCIONALIDADES.md` (`v1.0.0` a `v1.14.6`) em `sistema/documentacao/validacoes_historico/` mantendo as versões recentes (`v1.15.0` a `v1.18.4`) no arquivo ativo, particionar `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` em 4 shards por domínio sob `sistema/documentacao/requisitos/` transformando o arquivo raiz em índice completo com todos os `RN-*`, e atualizar `sistema/documentacao/README.md` com todos os links válidos.

## Boundaries & Constraints

**Always:**
- `INV-2`: compatibilidade e preservação documental integral em Português (`pt-BR`) — 100% das 56 entradas de validação e 100% dos 86 identificadores `RN-*` preservados sem alterar o texto normativo de nenhuma regra de negócio.
- Manter todos os arquivos vivos (e shards/arquivos históricos criados) em `sistema/documentacao/` estritamente abaixo de 50 KB (`< 51200` bytes).
- Preservar os caminhos raiz `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` e `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` para não quebrar referências existentes em `README.md`, `AGENTS.md`, `PADROES_ARQUITETURA_E_CODIGO.md` e `tools/ci/`.

**Never:**
- Alterar o texto normativo de qualquer regra `RN-*`, alterar código PHP em `sistema/`, `sql/`, `docker/`, ou incrementar `sistema/config_versao.php` e `sistema/config_novidades.php` (alteração puramente documental, dispensada de bump de versão conforme `AGENTS.md`).
- Perder ou resumir entradas históricas de `VALIDACOES_FUNCIONALIDADES.md` ou deixar links relativos quebrados em `sistema/documentacao/` ou `README.md`.

## I/O & Edge-Case Matrix

| ID | Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|---|
| E02-REQ-04 | Arquivamento sem perda de validações | `VALIDACOES_FUNCIONALIDADES.md` (105.507 B, 56 seções `##`) | Arquivo ativo `< 50 KB` (~27 KB, `v1.15.0`–`v1.18.4`) + 2 arquivos em `validacoes_historico/` (`v1.0`–`v1.12` ~37 KB e `v1.13`–`v1.14` ~42 KB); soma exata de 56 seções `##` e conteúdo integral preservado | Falha na verificação se contagem de seções divergir de 56 ou se algum arquivo exceder 50 KB |
| E02-REQ-05 | Particionamento de requisitos por domínio | `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (54.396 B, 86 `RN-*` únicos) | 4 shards em `requisitos/` (cada um `< 50 KB`, 7–19 KB) contendo 100% das seções originais sem alteração do texto normativo + arquivo raiz como índice `< 50 KB` listando todos os 86 `RN-*` | Falha se faltar qualquer `RN-*` ou se o texto das regras diferir da versão original |
| E02-REQ-06 | Integridade de links e teto de tamanho | Todos os `.md` sob `sistema/documentacao/` (recursivo) e `README.md` | Zero links relativos quebrados, nenhum `.md` vivo (nem shard/arquivo) `>= 50 KB`, e 100% dos arquivos e diretórios indexados em `sistema/documentacao/README.md` | Verificação por script falha listando arquivo acima do limite ou link quebrado |

</frozen-after-approval>

## Code Map

- `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- 105.507 B, 769 linhas, 56 seções `##`. Pontos de corte exatos: L3–L288 (`v1.0.0` a `v1.12.1`, 28 entradas, 36.626 B), L289–L604 (`v1.13.0` a `v1.14.6`, 19 entradas, 42.277 B), L605–L769 (`v1.15.0` a `v1.18.4`, 9 entradas, 26.569 B).
- `sistema/documentacao/validacoes_historico/VALIDACOES_v1.0_a_v1.12.md` -- Novo arquivo histórico (L3–L288 verbatim + cabeçalho com link de retorno).
- `sistema/documentacao/validacoes_historico/VALIDACOES_v1.13_a_v1.14.md` -- Novo arquivo histórico (L289–L604 verbatim + cabeçalho com link de retorno).
- `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` -- 54.396 B, 337 linhas, 21 seções `##` (incluindo duas numeradas como `## 9.` no original), 86 `RN-*` únicos (`RN-01`..`RN-53`, `RN-E1`..`RN-E12`, `RN-I1`..`RN-I9`, `RN-P1`..`RN-P3`, mais sufixos `a`–`f`). Passará a ser o índice raiz com introdução L1–L8, tabela de shards e índice completo de `RN-*`.
- `sistema/documentacao/requisitos/01_nucleo_mobills_e_requisitos.md` -- Novo shard (~19 KB): Seções 1 a 7 (L9–L189 verbatim: `RN-01` a `RN-24`, requisitos funcionais/não funcionais, planilha, decisões e ordem de implementação).
- `sistema/documentacao/requisitos/02_investimentos_importacao_e_projecao.md` -- Novo shard (~15 KB): Seções 8, 9, 9-bis e 11 a 16 (L190–L259 e L269–L299 verbatim: `RN-I1`..`RN-I9`, `RN-E1`..`RN-E12`, `RN-P1`..`RN-P3`, `RN-25`..`RN-31`, `RN-32` histórico, `RN-36`..`RN-43`).
- `sistema/documentacao/requisitos/03_cenario_risco_e_sugestoes.md` -- Novo shard (~13 KB): Seções 17, 18 e 19 (L300–L326 verbatim: `RN-44` a `RN-49f`).
- `sistema/documentacao/requisitos/04_notificacoes_acesso_e_seguranca.md` -- Novo shard (~7 KB): Seções 10 e 20 (L260–L268 e L327–L337 verbatim: `RN-32`..`RN-35` push e `RN-50`..`RN-53`).
- `sistema/documentacao/README.md` -- Índice central (29 linhas). Atualizar descrições de `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` e `VALIDACOES_FUNCIONALIDADES.md`, e incluir links para os shards em `requisitos/` e arquivos históricos em `validacoes_historico/`.

## Tasks & Acceptance

**Execution:**
- [x] `sistema/documentacao/validacoes_historico/VALIDACOES_v1.0_a_v1.12.md` e `sistema/documentacao/validacoes_historico/VALIDACOES_v1.13_a_v1.14.md` -- Arquivar verbatim as entradas `v1.0.0`–`v1.12.1` (L3–L288) e `v1.13.0`–`v1.14.6` (L289–L604) com cabeçalho e link de retorno para `../VALIDACOES_FUNCIONALIDADES.md` -- Atende `E02-REQ-04` e `INV-2`.
- [x] `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md` -- Manter verbatim as entradas recentes `v1.15.0`–`v1.18.4` (L605–L769) precedidas por bloco de índice com links relativos para os dois arquivos em `validacoes_historico/` -- Atende `E02-REQ-04` e `E02-REQ-06`.
- [x] `sistema/documentacao/requisitos/01_nucleo_mobills_e_requisitos.md`, `02_investimentos_importacao_e_projecao.md`, `03_cenario_risco_e_sugestoes.md` e `04_notificacoes_acesso_e_seguranca.md` -- Extrair verbatim todas as seções de `REQUISITOS_E_REGRAS_DE_NEGOCIO.md` por domínio, adicionando apenas cabeçalho do shard e link de retorno para `../REQUISITOS_E_REGRAS_DE_NEGOCIO.md` -- Atende `E02-REQ-05` e `INV-2`.
- [x] `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` -- Converter o arquivo raiz em índice navegável preservando a introdução (L1–L8), tabela dos 4 shards de domínio e tabela/lista completa dos 86 identificadores `RN-*` apontando para o shard correspondente -- Atende `E02-REQ-05` e `E02-REQ-06`.
- [x] `sistema/documentacao/README.md` -- Atualizar as descrições dos documentos vivos e indexar explicitamente todos os 4 shards de `requisitos/` e os 2 arquivos de `validacoes_historico/` -- Atende `E02-REQ-06` e `OKR-2`.

**Acceptance Criteria:**
- E02-REQ-04: WHEN `VALIDACOES_FUNCIONALIDADES.md` e `validacoes_historico/*.md` são medidos, o arquivo ativo possui `< 50 KB` e a união das seções `##` (ativo + histórico) preserva integralmente as 56 entradas originais.
- E02-REQ-05: WHEN os identificadores `RN-*` e o texto normativo dos 4 shards em `requisitos/` são comparados com o arquivo original no commit base, 100% dos 86 identificadores únicos `RN-*` constam no índice raiz e nos shards, sem alteração do texto das regras, e cada shard possui `< 50 KB`.
- E02-REQ-06 (OKR-2): WHEN todos os arquivos `.md` sob `sistema/documentacao/` (recursivo) e `README.md` são validados por script, nenhum arquivo excede 50 KB (`51200` bytes), zero links relativos estão quebrados e 100% dos `.md` de `sistema/documentacao/` estão indexados em `sistema/documentacao/README.md`.

## Implementation Notes

## Plan Change Log

## Review Triage Log

## Verification

**Commands:**
- `bash tools/ci/validar_repositorio.sh && bash tools/ci/validar_js_embutido.sh && bash tools/ci/testes_ci_gates.sh` -- expected: todos os portões de CI locais passam com código 0.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh && docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` -- expected: `Sintaxe PHP OK.` e `TODOS OS TESTES PASSARAM`.
- Script Python de verificação documental comparando o estado atual com `87ca8562c8fabf34ce1317f8397b92e4b2ef99e5`: (1) `wc -c` `< 51200` em todos os `.md` de `sistema/documentacao/` (recursivo); (2) soma exata de 56 seções `##` e conteúdo verbatim de `VALIDACOES_FUNCIONALIDADES.md`; (3) 100% dos 86 `RN-*` únicos preservados no índice raiz e nos 4 shards + conteúdo verbatim das 21 seções originais; (4) zero links relativos quebrados em `README.md` e em todos os `.md` sob `sistema/documentacao/`; (5) 100% dos `.md` de `sistema/documentacao/` indexados em `sistema/documentacao/README.md`. -- expected: saída `OK` com código 0.
- `git diff --stat develop` -- expected: zero alterações em `sistema/*.php`, `sql/`, `docker/`, `sistema/config_versao.php` ou `sistema/config_novidades.php`.
