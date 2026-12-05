# Registro de Decisões dos Agentes BMAD

Toda classificação não trivial (bug confirmado vs. regra de negócio), decisão arquitetural, de produto ou de UX tomada pelos agentes BMAD durante a revisão ponta a ponta é registrada aqui com: pergunta, opções, decisão, motivo, evidência e como reverter.

---

## DEC-001 — Imutabilidade de itens em fatura já paga (Onda 0)
- **Agente:** Revalidador Independente + PO (`bmad-agent-po`)
- **Pergunta:** Criar, editar ou excluir lançamentos de cartão em uma fatura já paga (individualmente ou em lote) é bug ou comportamento permitido?
- **Opções:**
  1. Permitir alterações em fatura paga (status atual de `LancamentoService` e `LoteService`).
  2. Bloquear criação, edição (origem e destino) e exclusão (individual e em lote) de itens em fatura paga, exigindo reabrir a fatura antes.
- **Decisão:** **Opção 2 — Bug confirmado (alocado em Onda 1, Story 1.1).**
- **Motivo e evidência:** `AjusteService.php:55-57` e `FaturaImportService.php:470-472` já bloqueiam alterações em fatura paga (`'Esta fatura já está paga. Reabra-a...'`), e `RN-39` (`02_investimentos_importacao_e_projecao.md:93`) reforça a imutabilidade de faturas pagas. Além disso, a auditoria SQL em `fin_db_dev` encontrou 1 fatura paga (`2026-10`) divergindo em R\$ 13,32 da soma dos itens.
- **Como reverter:** Reverter o commit da Story 1.1 na branch de integração.

---

## DEC-002 — Despesas de cartão com `valor < 0` em produção (Onda 0)
- **Agente:** Revalidador Independente
- **Pergunta:** Os 18 lançamentos em `fin_db_dev` (`tipo='despesa'`, `cartao_id IS NOT NULL`, `valor < 0`: 17 importados e 1 manual) são corrupção de dados ou regra de negócio?
- **Opções:**
  1. Tratar como bug de dados e converter para positivo/receita.
  2. Confirmar como regra de negócio (estornos/créditos importados e reajuste negativo de fatura `D-05`/`RN-12`), corrigindo apenas o bug secundário de `LancamentoService.php:20` (`abs()` invertendo sinal ao editar) e atualizando a documentação divergente (`DICIONARIO_DADOS.md`, `DOCUMENTACAO_TECNICA.md`).
- **Decisão:** **Opção 2 — Regra de negócio confirmada (+ bug secundário de edição na Story 1.1 e ajuste documental na Onda 3).**
- **Motivo e evidência:** Documentado em `01_nucleo_mobills_e_requisitos.md:42,165,173` (`RN-12`, `D-05`), implementado em `AjusteService.php:46,67` e `FaturaImportService.php:36`, e testado em `testes_fatura_import.php:63,80` e `testes_reajustes_mobills.php:94-96`.
- **Como reverter:** Nenhuma alteração de dados aplicada; o ajuste em `LancamentoService.php` pode ser revertido via commit da Story 1.1.

---

## DEC-003 — `DashboardService::resumo_mes()` (data da compra) vs `RN-16` (data de vencimento) (Onda 0)
- **Agente:** Revalidador Independente + PO (`bmad-agent-po`)
- **Pergunta:** `DashboardService::resumo_mes()` soma compras do cartão pela data da compra (`data`), enquanto `RN-16` descreve soma pela data de vencimento da fatura. Qual deve prevalecer?
- **Opções:**
  1. Alterar `resumo_mes()` para somar compras do cartão pelo `fatura_mes` (vencimento).
  2. Manter `resumo_mes()` pela data da compra e atualizar o texto de `RN-16`.
  3. **Estacionar para decisão do responsável no final** (sem alterar o comportamento atual).
- **Decisão:** **Opção 3 — Inconclusivo / Estacionado para o responsável no final.**
- **Motivo e evidência:** Há evidência forte nos dois sentidos: `RN-16` (`01_nucleo_mobills_e_requisitos.md:49`) cita vencimento, enquanto `index.php:72` (tooltip explícito), `RN-26` (v1.12.0) e `testes_revisao.php:108-120` adotam data da compra. Mudar alteraria os KPIs históricos de todos os meses. Seguindo a política "persistindo a dúvida, NÃO mude o comportamento", foi estacionado em `PLANO-EXECUCAO-AUTONOMA.md`.
- **Como reverter:** Não aplicável (comportamento preservado intacto).

---

## DEC-004 — URL hardcoded Tailscale no Service Worker (`app.js` / `sw.php`) (Onda 0)
- **Agente:** Revalidador Independente
- **Pergunta:** A URL `https://servidor.tail074692.ts.net:8453` hardcoded em `app.js:159,182,224` e `sw.php:51` deve ser mantida ou substituída por `location.origin`?
- **Opções:**
  1. Manter hardcoded.
  2. Substituir por `location.origin` (em `app.js`) e `self.location.origin` (em `sw.php`), preservando o isolamento estrito por origem completa (protocolo + host + porta) e escopo `/sistema/`.
- **Decisão:** **Opção 2 — Bug confirmado (alocado em Onda 1, Story 4.1).**
- **Motivo e evidência:** O hardcode foi introduzido emergencialmente (`PWA_E_NOTIFICACOES_20261101.md:3-10`) para isolar portas no mesmo host Tailscale, mas quebrou o suporte a `localhost`/`127.0.0.1` (linha 157 virou código morto) e acoplou o código ao domínio atual. Usar `location.origin` / `self.location.origin` mantém 100% do isolamento por porta em produção e funciona em dev/staging.
- **Como reverter:** Reverter o commit da Story 4.1.

---

## DEC-005 — Política de senha em `perfil_trocar_senha()` vs `cadastro_senha_valida()` (Onda 0)
- **Agente:** Revalidador Independente
- **Pergunta:** `perfil_trocar_senha()` exigir apenas `strlen >= 8` (permitindo `12345678`) enquanto `cadastro_senha_valida()` (`RN-51`) exige 10–72 chars sem senhas fracas é intencional ou bug?
- **Opções:**
  1. Manter `>= 8` na troca de senha.
  2. Unificar `perfil_trocar_senha()` com `cadastro_senha_valida()` (10–72 chars, sem lista de fracas/nome/e-mail), atualizando fixtures em `testes_usuarios.php`.
- **Decisão:** **Opção 2 — Bug confirmado (alocado em Onda 1, Story 3.1).**
- **Motivo e evidência:** Um usuário de cadastro público (RN-51) pode contornar integralmente a política de senha forte trocando sua senha imediatamente em "Meu perfil". Além disso, não há validação do limite de 72 bytes do `bcrypt`.
- **Como reverter:** Reverter o commit da Story 3.1.

---

## DEC-006 — `LimiteService::cliente_ip()` confiando no 1º IP de `X-Forwarded-For` (Onda 0)
- **Agente:** Revalidador Independente
- **Pergunta:** Confiar no primeiro IP de `X-Forwarded-For` em `LimiteService::cliente_ip()` é bug ou regra de negócio?
- **Opções:**
  1. Remover leitura de `X-Forwarded-For` (usando apenas `REMOTE_ADDR`).
  2. Manter conforme `RN-51a` (Caddy substitui o cabeçalho e `fin_app` escuta apenas em `172.17.0.1:8097`).
- **Decisão:** **Opção 2 — Regra de negócio confirmada (`RN-51a`).**
- **Motivo e evidência:** Explicitamente documentado em `04_notificacoes_acesso_e_seguranca.md:22`, `DOCUMENTACAO_TECNICA.md:12,90,140` e testado em `testes_seguranca.php:282-286`. Usar só `REMOTE_ADDR` faria todos os usuários compartilharem o IP do Caddy e se bloquearem mutuamente.
- **Como reverter:** Não aplicável (comportamento preservado).

---

## DEC-007 — `InflacaoService::inflacao_pessoal_recorrentes()` excluindo cartão (`AND cartao_id IS NULL`) (Onda 0)
- **Agente:** Revalidador Independente
- **Pergunta:** Filtrar `AND cartao_id IS NULL` em `inflacao_pessoal_recorrentes()` é intencional ou bug?
- **Opções:**
  1. Manter exclusão de despesas fixas do cartão.
  2. Trocar `AND cartao_id IS NULL` por `AND fatura_id IS NULL`, alinhando a `RN-46(b)` e a `inflacao_pessoal_cesta()`.
- **Decisão:** **Opção 2 — Bug confirmado (alocado em Onda 1, Story 2.2).**
- **Motivo e evidência:** `RN-46(b)` (`03_cenario_risco_e_sugestoes.md:16`) inclui todas as despesas recorrentes (`grupo_id`, `recorrencia` preenchida, sem parcela) sem excluir cartão; `inflacao_pessoal_cesta()` logo abaixo já inclui cartão usando `fatura_id IS NULL`.
- **Como reverter:** Reverter o commit da Story 2.2.

---

## DEC-008 — `aporte_mensal` (aporte extra fixo) na Projeção debitando conta mesmo ficando negativa (Onda 1 / Story 2.2)
- **Agente:** Build + Regressão de testes (`tools/ci/testes_projecao.php`)
- **Pergunta:** `ProjecaoService::projetar()` debitar `$aporteExtra = $aporte_mensal` da conta mesmo quando o saldo fica negativo é bug ou regra de negócio?
- **Opções:**
  1. Limitar `$aporteExtra` ao saldo positivo disponível.
  2. Preservar o comportamento atual conforme testado explicitamente em `tools/ci/testes_projecao.php` (`== aporte extra fixo (opcional)`: *"o extra sai da conta (esperado -400)"*).
- **Decisão:** **Opção 2 — Regra de negócio confirmada (comportamento preservado intacto).**
- **Motivo e evidência:** `tools/ci/testes_projecao.php` valida explicitamente que o aporte extra fixo opcional sai da conta mesmo levando o saldo a `-400`, servindo justamente como simulação de viabilidade (mostrar se o caixa aguenta o compromisso mensal). Seguindo a política "Bug x regra de negócio" e "nada que já funciona pode quebrar", o código de `ProjecaoService.php` foi mantido inalterado.
- **Como reverter:** Não aplicável (comportamento original preservado).
