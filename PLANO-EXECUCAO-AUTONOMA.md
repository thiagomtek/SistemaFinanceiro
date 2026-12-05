# Plano de Execução Autônoma — Revisão Ponta a Ponta (`sistemaFinanceiro`)

**Início:** 2026-12-05  
**Branch de integração:** `feat/revisao-ponta-a-ponta` (criada a partir de `develop` @ `5847305`)  
**Branches base:** `develop` (desenvolvimento) · `main` (produção — nunca fazer merge/push sem autorização)  
**Stash preservado:** `wip: epic-banco-e-documentacao-retrospective.md` (em `git stash list`)  
**Iniciativa BMAD:** `initiative-revisao-ponta-a-ponta` (a criar na Onda 0 via `bmad-agent-po`)  
**Retomada automática:** Tarefa agendada `schedule` (`IsDaemon: true`, cron `*/30 * * * *`, task `270aa00d-eed6-4261-8641-62e501e1835e/task-22`). Funciona automaticamente a cada 30 minutos enquanto o cliente Antigravity permanecer aberto e com cota disponível; se a sessão encerrar ou outra IA assumir, basta ler este arquivo e continuar do **Ponto de Parada Atual**.

---

## Regras Invioláveis

1. **Produção (`fin_app`, `fin_db`, Caddy) é estritamente somente leitura.** Zero escrita, zero restart, zero alteração estrutural.
2. **Testes e gravações somente no ambiente dev isolado e temporário** (`fin_db_dev` + `fin_app_dev` em `127.0.0.1:8098`), populado a partir de dump somente leitura de `fin_db`, sem `GEMINI_API_KEY`, sem chaves `PUSH_VAPID_*`, sem disparo de notificações/integrações reais.
3. **Zero exposição de segredos ou dados pessoais** em código, logs, commits ou relatórios.
4. **Fluxo Git:** todo trabalho em branches separadas saindo de `feat/revisao-ponta-a-ponta` e voltando para `feat/revisao-ponta-a-ponta`. Sem `git push`, sem publicação e sem merge em `develop`/`main` sem autorização explícita.
5. **Fluxo BMAD sem atalhos:**
   - Épicos/histórias: `bmad-agent-po`
   - Arquitetura/técnica: `bmad-agent-architect`
   - Produto/regras: `bmad-agent-pm`
   - UI/UX: `bmad-agent-ux-designer`
   - Implementação: `bmad-build`, UMA história por vez, com plano antes do código e teste que falha antes da correção.
   - Revisão independente (subagente sem contexto) em toda história: `bmad-code-review` / revisão do build.
   - Fim de épico: `bmad-retrospective`.
   - **Nunca editar código fora de uma história.**
6. **Bug x regra de negócio:** procurar intenção (documentação `sistema/documentacao/`, comentários, `git log`, dados reais somente leitura); classificar como `bug confirmado`, `provável regra de negócio` ou `inconclusivo`. Só `bug confirmado` vai direto para correção. Registrar toda decisão em `DECISOES-AGENTES.md`. Persistindo dúvida, estacionar na seção **"Para o responsável no final"**.
7. **Políticas do repositório (`AGENTS.md`):** compatibilidade PHP 7.4+ e MariaDB 10.5; ao alterar `sistema/`, `sql/` ou `docker/`, incrementar `sistema/config_versao.php`, registrar em `sistema/config_novidades.php` (hora de Brasília) e `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`.

---

## Status das Ondas

| Onda | Objetivo | Status |
|---|---|---|
| **Onda 0** | Entender sistema, montar ambiente dev isolado, diagnóstico por área com evidência, consolidar por severidade, revalidar achados, preencher `COBERTURA.md` e criar backlog BMAD | `em_andamento` |
| **Onda 1** | Correções confirmadas que não dependem de regra de negócio | `pendente` |
| **Onda 2** | Itens que dependiam de decisão, críticos primeiro | `pendente` |
| **Onda 3** | Demais achados, desempenho, usabilidade, testes automatizados e documentação | `pendente` |
| **Onda 4** | Validar módulo a módulo tudo que o diagnóstico não cobriu | `pendente` |
| **Onda 5** | Revisão total final independente (sem ler diagnósticos anteriores na 1ª passada): segurança, arquitetura, UX desktop/celular, estresse, fluxos completos por perfil, backup/restauração. Repetir até rodada limpa (zero crítico/alto/médio confirmado) | `pendente` |

---

## Ponto de Parada Atual

- **Onda atual:** Onda 0
- **Passo atual:** `0.2` — Montar ambiente dev isolado (`fin_db_dev` + `fin_app_dev` em `127.0.0.1:8098`) com dump somente leitura de `fin_db`, criar usuário de teste no `fin_db_dev` e executar a bateria completa de CI/testes atual como linha de base.
- **Próximo passo imediato:** Após validar o ambiente dev e a linha de base de testes, disparar diagnóstico paralelo por área (Financeiro/Cálculos, Segurança/Isolamento, Banco/Integridade/Importações, Investimentos/Projeção/Cenário, UI/UX/JS) e atualizar `COBERTURA.md`.

---

## Fila Detalhada — Onda 0 (Atual)

- [x] `0.1` Preparar branch de integração `feat/revisao-ponta-a-ponta`, preservar stash, criar `PLANO-EXECUCAO-AUTONOMA.md`, `DECISOES-AGENTES.md`, `COBERTURA.md` e agendar retomada automática.
- [ ] `0.2` Montar ambiente dev isolado (`fin_db_dev` + `fin_app_dev` em `127.0.0.1:8098`) via dump somente leitura de `fin_db` (sem `GEMINI_API_KEY` e sem `PUSH_VAPID_*`), criar usuário de teste no dev e rodar linha de base do CI (`validar_php.sh`, `validar_repositorio.sh`, `validar_js_embutido.sh`, todas as suítes `tools/ci/testes_*.php`).
- [ ] `0.3` Diagnóstico por área com evidência reproduzida (foco financeiro, segurança, banco/migrações, importações, investimentos/projeção/cenário, UX/mobile) + leitura/verificação dos dados reais em `fin_db_dev` (sem expor dados pessoais).
- [ ] `0.4` Consolidar achados por severidade (crítico, alto, médio, baixo), revalidar de forma independente (`bug confirmado` vs. `provável regra de negócio` vs. `inconclusivo`) e registrar decisões em `DECISOES-AGENTES.md`.
- [ ] `0.5` Criar iniciativa BMAD `initiative-revisao-ponta-a-ponta`, épicos e histórias via `bmad-agent-po` (com apoio de `bmad-agent-architect`/`bmad-agent-pm`/`bmad-agent-ux-designer` conforme necessário).
- [ ] `0.6` Portão de saída da Onda 0: `COBERTURA.md` atualizado, backlog pronto e priorizado, Onda 1 detalhada abaixo, commit local.

---

## Fila — Onda 1 (Próxima — a detalhar ao final da Onda 0)

- [ ] A preencher com as histórias de bugs confirmados (sem dependência de regra de negócio) geradas ao fim da Onda 0, ordenadas por severidade (crítico → alto → médio → baixo).

---

## Para o Responsável no Final (Itens Estacionados / Ações Exclusivas do Usuário)

*(Vazio por enquanto — itens com dúvida de regra de negócio, decisões pendentes, merge em `develop`/`main` e limpeza/publicação em produção serão acumulados aqui.)*
