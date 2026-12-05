- source_plan: `_bmad-output/initiative-organizacao-e-qualidade/tickets/epic-ci-e-seguranca/tickets/story-endurecimento-bd-e-ci-mariadb-plan.md`
  summary: Corrigir a asserção sensível à data em `tools/ci/testes_risco.php` (linha 90), que passou a falhar em 05/12/2026 por margem temporal (`173011.56` vs `170000 ± 3000`) e quebra o job `sintaxe-e-testes` no CI.
  evidence: Reproduzido via `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_risco.php` (`1 FALHA(S)`, `RC=1`); falha pré-existente não causada pela story 1.3.
- source_plan: `_bmad-output/initiative-organizacao-e-qualidade/tickets/epic-banco-e-documentacao/tickets/story-dicionario-de-dados-e-alinhamento-docs-plan.md`
  summary: Remover a cópia obsoleta de `sistema/documentacao/MIGRACAO_BANCO_PRODUCAO.md` na VM de produção na próxima publicação (o arquivo foi consolidado em `ALTERACOES_DE_BANCO.md` e removido do repositório).
  evidence: `VALIDACOES_FUNCIONALIDADES.md:253` registra que a VM mantém esse arquivo "preservado"; a remoção no repositório não o apaga na VM, e a próxima conferência por MD5 vai acusar divergência. Ação operacional na VM, fora do escopo desta história.
