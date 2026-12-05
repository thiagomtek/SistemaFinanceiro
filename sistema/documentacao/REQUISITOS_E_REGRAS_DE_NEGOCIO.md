# Requisitos e regras de negócio

Origem: 14 prints da tela do Mobills (cartão, contas, reajuste de saldo, transações, dashboard, novos lançamentos, filtros) e a planilha `RELATORIO_TRANSACOES` (129 linhas, 4 abas). Tudo aqui foi **inferido** e conferido contra os valores dos prints. O que não deu para confirmar está em "Decisões pendentes". Nenhuma regra abaixo foi implementada ainda sem sua aprovação, conforme o `AGENTS.md`.

Legenda de status: ✅ já existe no sistema · 🟡 existe em parte · ⬜ a fazer. Prioridade: P1 (necessário para carregar seus dados e substituir o Mobills), P2 (importante), P3 (desejável).

---

## Documentos por domínio

O conteúdo normativo completo está organizado em quatro arquivos temáticos sob `requisitos/`, preservando integralmente todas as seções e regras:

| Domínio | Arquivo | Seções | Regras cobertas |
|---|---|---|---|
| Núcleo Mobills, requisitos e decisões | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) | Seções 1 a 7 | `RN-01` a `RN-24`, `RF-01` a `RF-32`, `RNF-01` a `RNF-08`, decisões `D-01` a `D-07` |
| Investimentos, importação e projeção | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) | Seções 8, 9, 9-bis e 11 a 16 | `RN-I1` a `RN-I9`, `RN-E1` a `RN-E12`, `RN-P1` a `RN-P3`, `RN-25` a `RN-31`, `RN-32` (histórico), `RN-36` a `RN-43` |
| Cenário, risco e sugestões por classe | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) | Seções 17 a 19 | `RN-44` a `RN-49f` |
| Notificações push, acesso e segurança | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) | Seções 10 e 20 | `RN-32` a `RN-35` (push) e `RN-50` a `RN-53` |

## Índice completo de regras de negócio (`RN-*`)

Todos os 86 identificadores únicos `RN-*` e onde consultar seu texto normativo completo:

| Regra | Assunto | Onde consultar |
|---|---|---|
| `RN-01` | Saldo atual da conta | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-02` | Saldo previsto da conta | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-03` | Saldo previsto do dia (e extensão com investimentos na v1.6.2) | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) · [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-04` | Reajuste de saldo — modo "Criar transação de ajuste" | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-05` | Reajuste de saldo — modo "Modificar saldo inicial" | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-06` | Reajustes de saldo identificados na planilha | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-07` | Estrutura e atributos da fatura de cartão | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-08` | Status da fatura (aberta, fechada, paga) | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-09` | Entrada de compra no cartão e escolha manual de fatura | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-10` | Compra parcelada e fixa/repetição no cartão | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-11` | Reajuste de fatura (item único recalculado) | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-12` | Reajuste de fatura negativo | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-13` | Pagar fatura na conta pagadora | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-14` | Agrupamento da fatura na tela da conta | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-15` | Card "Cartão de crédito" no dashboard | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-16` | Receitas/despesas do mês e série fixa sem fim (v1.8.0) | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) · [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-17` | Balanço mensal e transferências com filtro de conta | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-18` | "Ignorar transação" (retirada/revogada na v1.7.0) | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) · [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-19` | Despesa/receita fixa, repetição e exclusão de série (v1.8.0) | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) · [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-20` | Situação visual dos lançamentos | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-21` | Inferência de cartão na planilha importada | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-22` | Mês da fatura pelo vencimento na planilha | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-23` | Fixação dos saldos iniciais após carga da planilha | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-24` | Tratamento de itens futuros pendentes na carga | [01_nucleo_mobills_e_requisitos.md](requisitos/01_nucleo_mobills_e_requisitos.md) |
| `RN-25` | Saldo restante (pagamento parcial de fatura) | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-26` | Totais da lista de Lançamentos (com/sem filtro de conta) | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-27` | Leitura e normalização de valores numéricos | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-28` | Média da projeção (abatimento do realizado no mês) | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-29` | Validação de categoria pelo mesmo tipo do lançamento | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-30` | Encerramento de série fixa em exclusão em lote | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-31` | Regra de administrador único por espaço de dados | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-32` | Notificações push por aparelho/permissão (v1.13.0) e histórico importado fora da média da projeção (v1.13.2) | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) · [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-33` | Envio único diário de push às 8h para usuários ativos | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-34` | Teste, desativação e propriedade de aparelho push | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-35` | Isolamento de push entre Financeiro e ERP | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-36` | KPIs de rendimento realizado mensal e anual em Investimentos | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-37` | Fórmula de rendimento bruto de investimentos | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-38` | Fórmula de rendimento líquido de investimentos | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-39` | Sincronização das faturas seguintes ao importar fatura | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-40` | Totais do mês atual na projeção (realizado + a realizar) | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-41` | Exclusão de reajuste de saldo da média histórica da projeção | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-42` | Resultado do mês na projeção sem aplicações/resgates | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-43` | Coluna Rendimento esperado por mês na projeção | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-44` | Painel Risco do patrimônio frente à Selic (fase 1) | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-45` | Indicadores de inflação e juro real | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-46` | Inflação percebida (itens IPCA, recorrentes e cesta) | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-47` | Risco consolidado em 6 dimensões e nível geral | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-47a` | Sinal de dolarização | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-48` | Cenário diário, leitura IA, fechamento mensal e histórico | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-48a` | Filtros de qualidade das manchetes (fonte, ruído, país, tema) | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-49` | Classes de ativos e posição atual (fase 3) | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-49a` | Perfil de risco e faixas editáveis por classe | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-49b` | Reserva de emergência como trava antes de risco | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-49c` | Fatores do momento por classe de ativo | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-49d` | Regra de indicação por classe e snapshot diário | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-49e` | Taxas do Tesouro Direto e inflação implícita | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-49f` | Retorno mínimo do imóvel para aluguel | [03_cenario_risco_e_sugestoes.md](requisitos/03_cenario_risco_e_sugestoes.md) |
| `RN-50` | Administrador único do sistema (`sistema_admin = 1`) | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-51` | Cadastro público, modos e defesas | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-51a` | Bloqueio e proteção de login | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-52` | Limites de recursos do servidor (IA, taxa, datas e tetos) | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-53` | Isolamento estrito de dados entre usuários por `perfil_id()` | [04_notificacoes_acesso_e_seguranca.md](requisitos/04_notificacoes_acesso_e_seguranca.md) |
| `RN-E1` | Destino único (conta ou investimento) por arquivo de extrato | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E2` | Classificação de linhas de extrato por IA e conferência de saldo | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E3` | Pareamento de transferências, aplicações e resgates entre extratos | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E4` | Destino gravado por classificação de linha do extrato | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E5` | Pagamento de fatura sem fatura correspondente ignorado por padrão | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E6` | IR e IOF listados no extrato de investimento ignorados | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E7` | Resgate em extrato: líquido da conta e bruto pelo motor | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E8` | Detecção de duplicidade (hash e valor/data ±3 dias) | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E9` | Aprovação antes de gravar e retenção máxima do JSON de revisão | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E10` | Data de corte na importação de extratos | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E11` | Compatibilidade de pontas no pareamento de extratos | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-E12` | Extrato de custódia gera posição por produto | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I1` | Aplicação como transferência de conta corrente para investimento | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I2` | Resgate pelo valor líquido na conta e tributação no movimento (v1.6.3) | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I3` | Transferência entre contas fora de receita e despesa | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I4` | Reajuste de investimento como rendimento/perda sem tocar conta | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I5` | Aplicações e resgates futuros pendentes na projeção | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I6` | Projeção de investimentos por CDI atual ou cenário | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I7` | Reajuste de investimento por saldo bruto ou líquido | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I8` | Contas bancárias obrigatórias em aplicação e resgate | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-I9` | Posição inicial de investimento com IR estimado ou equivalente | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-P1` | Investimento automático da sobra mensal na projeção | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-P2` | Cobertura de déficit na projeção antes de novos aportes | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
| `RN-P3` | Alerta de conta negativa no dia exato na simulação diária | [02_investimentos_importacao_e_projecao.md](requisitos/02_investimentos_importacao_e_projecao.md) |
