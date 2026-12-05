# Requisitos e regras de negócio — 01. Núcleo Mobills, requisitos e decisões

Parte integrante de [REQUISITOS_E_REGRAS_DE_NEGOCIO.md](../REQUISITOS_E_REGRAS_DE_NEGOCIO.md). Cobre as seções 1 a 7 (`RN-01` a `RN-24`, requisitos funcionais/não funcionais, interpretação da planilha, decisões e ordem de implementação).

---

## 1. Como o Mobills funciona, segundo os prints

| Print | O que mostra | Conclusão |
|---|---|---|
| Cartão: AMAZON (2 prints) | Seletor de cartão, navegação por mês de fatura, lista de itens da fatura, e quatro cartões à direita: **Valor da fatura**, **Status** (Fatura fechada), **Dia de fechamento** (15/out), **Data de vencimento** (28/out). Menu ⋮ leva a **Ajustar fatura** | Fatura é uma entidade com status, fechamento e vencimento próprios |
| Ajustar fatura | Mostra a fatura (28 de outubro de 2026), "Valor atual" e o campo "O valor da sua fatura é de:". Ao confirmar, a fatura passa a valer o número digitado | O reajuste cria ou altera **um item "Reajuste de fatura"** dentro da fatura, com a diferença |
| Contas | Um cartão por conta com **Saldo atual** e **Saldo previsto** (ícone ⓘ), botão "Adicionar despesa", menu ⋮, "Nova conta". À direita, soma de Saldo atual (R$ 93.489,42) e Saldo previsto (R$ 78.929,68) | Duas visões de saldo por conta |
| Reajuste de saldo | Campo com o saldo desejado (R$ 63.817,22), "Saldo inicial da conta R$ 0,00" e duas opções: **Criar transação de ajuste** (cria uma despesa/receita de ajuste) ou **Modificar saldo inicial** (altera o saldo inicial e, segundo o aviso, impacta os saldos de fim de mês). Campo de descrição | Dois modos de reajuste de conta |
| Transações (3 prints) | Cartões Receitas, Despesas, Balanço mensal (e Saldo atual), navegação por mês, tabela com seleção em lote, ícones de situação, linhas "Saldo previsto final do dia", filtros em chips, menu de **Opções de visualização** e painel **Filtro de transações** (período, categorias, contas, tags, situações, tipos, salvar filtro) | Tela central de consulta com saldo corrente projetado |
| Dashboard | Saldo atual, Receitas, Despesas, **Cartão de crédito**, atalho "Meu Desempenho", rosca de despesas e de receitas por categoria | Resumo mensal |
| Botão "+" | Despesa, Receita, Despesa cartão, Transferência | Quatro tipos de lançamento |
| Nova despesa / receita | Valor, "Foi paga/recebida", data (Hoje, Ontem, Outros), descrição (com ♥ de favorito), categoria, conta, anexar arquivo, ignorar transação, tags, observação, **despesa/receita fixa**, **repetir N vezes por período**, "Salvar e criar nova" | |
| Nova despesa cartão | Valor, data, descrição, categoria, **cartão**, **fatura** (seletor, ex.: "4 de nov de 2026"), ignorar transação, tags, observação, despesa fixa, **parcelado N vezes** | A fatura pode ser escolhida manualmente |
| Nova transferência | Valor, data, conta de origem, conta de destino, mais detalhes | |

---

## 2. Regras de negócio inferidas (e conferidas contra os valores dos prints)

**Contas e saldos**

- **RN-01 Saldo atual da conta** = saldo inicial + receitas efetivadas − despesas efetivadas ± transferências efetivadas. Conferido: BV 63.817,22 + Itaú 42,52 + Nubank 20.345,12 + PicPay 9.284,56 = 93.489,42, igual ao "Saldo atual" total.
- **RN-02 Saldo previsto da conta** = saldo atual + lançamentos **pendentes até o último dia do mês corrente** (receitas somam, despesas subtraem). Conferido: Itaú 42,52 − 8.849,41 = −8.806,89 (igual ao print) e BV e PicPay iguais. Exceção em aberto: Nubank (ver D-02).
- **RN-03 Saldo previsto do dia** (linhas na tela de transações) = saldo corrente após cada dia, somando efetivados e pendentes em ordem de data, considerando o filtro de contas aplicado.
- **RN-04 Reajuste de saldo, modo "Criar transação de ajuste"**: diferença = saldo desejado − saldo atual. Cria uma transação efetivada, com a data da operação, na categoria **Reajuste**: receita se a diferença for positiva, despesa se negativa. Descrição padrão "Reajuste*". Os saldos de meses anteriores não mudam.
- **RN-05 Reajuste de saldo, modo "Modificar saldo inicial"**: novo saldo inicial = saldo inicial atual + diferença. Nenhuma transação é criada; saldos históricos mudam.
- **RN-06** A planilha mostra os dois usos: linhas `Reajuste*` com situação Paga e categoria "Reajuste" (PicPay +84,95, Nubank +239,90, Itaú −34,80, BV +366,92) são reajustes de saldo feitos em 03/10/2026.

**Cartões e faturas**

- **RN-07 Fatura** pertence a um cartão e a um mês de vencimento. Tem: valor (soma dos itens), status, dia de fechamento, data de vencimento e conta que a paga.
- **RN-08 Status da fatura**: *aberta* (antes do fechamento), *fechada* (passou do fechamento, ainda não paga) e *paga*. Hoje o sistema só distingue paga e não paga.
- **RN-09 Compra no cartão** entra na fatura pelo dia de fechamento do cartão, mas o usuário pode **escolher a fatura manualmente** (seletor "Fatura" do print). Compra não altera o saldo de nenhuma conta.
- **RN-10 Parcelado** divide o valor em N faturas consecutivas; **fixa/repetição** repete o mesmo valor por período.
- **RN-11 Reajuste de fatura** (a regra que você descreveu): o usuário informa o valor final da fatura. O sistema calcula a diferença e **cria ou atualiza um único item "Reajuste de fatura" dentro daquela fatura**, na categoria **Reajuste de fatura**, de modo que o total da fatura fique igual ao informado. Se a fatura já tem um reajuste, ele é recalculado, não duplicado.
- **RN-12** Se o valor informado for menor que a soma dos itens que não são reajuste, o item de reajuste ficaria negativo. **Proposta:** permitir reajuste negativo (como o Mobills, que mostra o item em outra cor), em vez de bloquear. Ver D-05.
- **RN-13 Pagar fatura** cria uma despesa efetivada na conta pagadora, na data do pagamento, e marca a fatura como paga. Já implementado.
- **RN-14 Agrupamento na conta**: na tela da conta, a fatura aparece como **uma linha "Agrupada cartão"** na data de vencimento, com o valor total da fatura, não item a item. Os itens só aparecem dentro do cartão. Isso explica por que a planilha traz cada fatura como uma única linha.
- **RN-15 No dashboard**, "Cartão de crédito" = soma das faturas do mês. Conferido: 5.679,96 + 128,58 + 369,90 + 3.986,83 = **10.165,27**, igual ao print.

**Receitas, despesas e totais**

- **RN-16** "Receitas do mês" e "Despesas do mês" somam todas as transações do mês pela data, efetivadas e pendentes, incluindo reajustes de saldo e as linhas de fatura na data de vencimento. Conferido: despesas de outubro 13.740,19 e receitas 15.746,13, ambos iguais aos prints.
- **RN-17 Balanço mensal** = receitas − despesas do filtro. Com filtro por conta, **transferências que entram na conta contam como receita e as que saem como despesa** (print: Itaú com receitas 0,00, despesas 8.891,61 e balanço −8.841,61, a diferença de 50,00 é a transferência BV → Itaú de 03/10).
- **RN-18 "Ignorar transação"**: a transação existe, mas não entra em saldos nem totais. Útil para movimentações que não devem contar (ex.: acerto entre contas). ❌ **Retirada** (a função foi removida na v1.11.x: toda transação conta); a coluna `lancamentos.ignorar` ficou sem uso.
- **RN-19 Despesa/receita fixa** é uma série sem data final (o Mobills projeta para frente); **repetir** é uma série com quantidade e período (dias, semanas, meses, anos). Hoje só temos meses.
- **RN-20 Situação visual**: ícone vermelho "!" = pendente vencido ou a vencer; ícone de cartão = linha agrupada de cartão; verde/check = efetivado.

**Importação e dados da planilha**

- **RN-21** A planilha traz cada fatura de cartão como um **item com Conta = conta que paga a fatura** (Itaú, Nubank) e data = **data de vencimento**. O nome do cartão se perde. Por isso o cartão precisa ser **inferido** (ver seção 4).
- **RN-22** Para linhas de fatura importadas, o **mês da fatura é o mês da data (vencimento)**, não calculado pelo fechamento. Se fosse calculado, uma fatura que vence dia 28 (fechamento dia 15) cairia na fatura seguinte.
- **RN-23** A planilha só tem outubro/2026 em diante (histórico anterior não veio). Os **saldos das contas** precisam ser fixados a partir dos prints: o saldo inicial de cada conta será calculado para que o saldo atual fique igual ao do Mobills (RN-05).
- **RN-24** Itens futuros "Pendente" são agendamentos: parcelas (Carro 7/48…, INATEL 8/11, notebook 10/10), recorrências (NIO FIBRA todo dia 20, Plano de Saúde dia 10, Salário e Vale Combustível dia 1) e faturas futuras projetadas. Entram como pendentes, não como efetivados.

---

## 3. Requisitos funcionais

### Contas
| ID | Requisito | Status | Prio |
|---|---|---|---|
| RF-01 | Cadastro de contas com saldo inicial, tipo, ativar/inativar | ✅ | — |
| RF-02 | Exibir saldo atual **e saldo previsto** por conta e no total | 🟡 (só atual) | P1 |
| RF-03 | **Reajuste de saldo** com as duas opções (RN-04/05) e descrição | ⬜ | P1 |
| RF-04 | Atalho "Adicionar despesa" direto no cartão da conta | ⬜ | P3 |
| RF-05 | Logo/ícone e cor por conta (instituição) | ⬜ | P3 |

### Cartões e faturas
| ID | Requisito | Status | Prio |
|---|---|---|---|
| RF-06 | Cadastro de cartões (limite, fechamento, vencimento, conta pagadora) | ✅ | — |
| RF-07 | Visão do cartão por mês de fatura, com seletor de cartão e navegação mês a mês | 🟡 (lista de faturas) | P1 |
| RF-08 | Painel da fatura: valor, **status (aberta/fechada/paga)**, fechamento e vencimento | 🟡 | P1 |
| RF-09 | **Ajustar fatura** (RN-11/12) | ⬜ | P1 |
| RF-10 | Escolher manualmente a fatura ao lançar compra no cartão | ⬜ | P1 |
| RF-11 | Pagar e reabrir fatura | ✅ | — |
| RF-12 | Linha agrupada da fatura na tela da conta (RN-14) | ⬜ | P2 |
| RF-13 | Compra parcelada e fixa no cartão | 🟡 (parcelada sim, fixa não separada) | P2 |

### Transações
| ID | Requisito | Status | Prio |
|---|---|---|---|
| RF-14 | Quatro atalhos de criação: despesa, receita, despesa cartão, transferência | 🟡 (um só formulário) | P2 |
| RF-15 | Campo observação, **ignorar transação**, anexos | ✅ observação e anexos; ❌ ignorar (retirado) | P2 |
| RF-16 | Fixa e repetir com período (dias, semanas, meses, anos) | 🟡 (meses) | P2 |
| RF-17 | "Salvar e criar nova" | ⬜ | P3 |
| RF-18 | Descrições favoritas (♥) para reutilizar | ⬜ | P3 |
| RF-19 | Seleção em lote com ações (efetivar, excluir, alterar categoria/conta) | ⬜ | P2 |
| RF-20 | Linhas "Saldo previsto final do dia" na lista (RN-03) | ⬜ | P2 |
| RF-21 | Opções de visualização (exibir categoria, contas, tags, saldo do dia) | ⬜ | P3 |
| RF-22 | Filtros: período, categorias, contas, tags, situações, tipos + **filtros salvos** | 🟡 (sem tags múltiplas nem salvos) | P2 |
| RF-23 | KPIs Receitas, Despesas, Balanço e Saldo atual coerentes com RN-16/17 | 🟡 | P1 |
| RF-24 | Ícones de situação (RN-20) | 🟡 | P3 |

### Dashboard
| ID | Requisito | Status | Prio |
|---|---|---|---|
| RF-25 | KPIs: saldo atual, receitas, despesas, **cartão de crédito** (RN-15) | 🟡 | P1 |
| RF-26 | Rosca de despesas e de **receitas** por categoria | 🟡 (só despesas) | P2 |
| RF-27 | "Meu desempenho" (evolução e metas) | ⬜ | P3 |

### Dados e importação
| ID | Requisito | Status | Prio |
|---|---|---|---|
| RF-28 | Importar `.xlsx` do Mobills | ✅ | — |
| RF-29 | **Mapa de cartões na importação** (RN-21/22): vincular linhas "conta + dia de vencimento" a um cartão e fixar a fatura pelo vencimento | ⬜ | P1 |
| RF-30 | Reconhecer "Reajuste*" e "Reajuste de fatura" e gravá-los como ajustes | ⬜ | P1 |
| RF-31 | Fixar saldos iniciais a partir dos saldos conhecidos (RN-23) | ⬜ | P1 |
| RF-32 | Categorias de sistema "Reajuste" e "Reajuste de fatura" (não removíveis) | ⬜ | P1 |

### Fora do escopo por enquanto
Várias moedas (seletor BRL), tema escuro e logos de bancos. O seletor de moeda aparece nos prints, mas não há necessidade informada.

---

## 4. Interpretação da planilha e plano de carga

**Cartões inferidos** (cruzando prints e planilha; **precisa da sua confirmação**):

| Cartão | Paga com | Vence dia | Evidência |
|---|---|---|---|
| AMAZON | Itaú | 28 (fecha 15) | Print do cartão e linha "Reajuste de fatura" 128,58 em 28/10 |
| Black Personalite | Itaú | 25 | Linha "Reajuste de fatura" 5.679,96 em 25/10 |
| LUIZA | Itaú | 25 | Linha "notebook (10/10)" 369,90 em 25/10 (o print mostra "LUIZA 369,90") |
| Nubank (cartão) | Nubank | 4 | Linha "Reajuste de fatura" 3.986,83 em 04/10 e o formulário de cartão com fatura "4 de nov" |

Regras de inferência propostas para as linhas importadas: conta Itaú + dia 28 → AMAZON; conta Itaú + dia 25 + descrição "Reajuste de fatura" → Black Personalite; conta Itaú + dia 25 + parcela de compra → LUIZA; conta Nubank + dia 4 → cartão Nubank. As demais linhas (salários, NIO FIBRA, Plano de Saúde, Carro, INATEL, DIVERSAS, imposto) são lançamentos normais de conta.

**Carga proposta (depois da aprovação):**
1. Criar contas BV, Itaú, Nubank, PicPay; cartões acima; categorias de sistema.
2. Importar as 129 linhas aplicando RN-21/22/24 (faturas pelo vencimento, pendentes como agendadas).
3. Calcular o saldo inicial de cada conta para o saldo atual bater com os prints (BV 63.817,22; Itaú 42,52; Nubank 20.345,12; PicPay 9.284,56; total 93.489,42).
4. Conferir: saldo previsto, receitas/despesas de outubro (15.746,13 / 13.740,19) e cartão de crédito (10.165,27).

---

## 5. Requisitos não funcionais

- **RNF-01** Mesmo padrão visual e arquitetura do ERP (`AGENTS.md`, `PADROES_INTERFACE.md`), PHP 7.4 e MariaDB 10.5.
- **RNF-02** Todo cálculo de saldo, previsto, fatura e reajuste fica em **uma única fonte** em `sistema/servicos/`, usada por contas, transações, dashboard e projeção (hoje há risco de divergência entre telas).
- **RNF-03** Valores monetários em `DECIMAL(14,2)`, arredondados a 2 casas; reajustes e parcelas nunca perdem centavos.
- **RNF-04** Operações de reajuste e pagamento em transação de banco (tudo ou nada) e registradas com data e usuário.
- **RNF-05** Importação sem duplicar (reimportar a mesma planilha não cria linhas) e com revisão antes de gravar.
- **RNF-06** Mudanças de estrutura do banco com backup e registro em `ALTERACOES_DE_BANCO.md`.
- **RNF-07** Testes automatizados para cada regra RN-01 a RN-24 que envolva cálculo, usando os valores conferidos dos prints como casos de teste.
- **RNF-08** Funcionar bem no celular, já que o Mobills é usado assim.

---

## 6. Decisões (respondidas em 26/10/2026)

| ID | Decisão |
|---|---|
| D-01 | Cartões confirmados pelos prints: **Nubank** (limite 29.900, vence dia 4, paga com Nubank), **Black Personalite** (38.000, vence 25, Itaú), **LUIZA** (4.301, vence 25, Itaú), **AMAZON** (6.000, fecha 15, vence 28, Itaú). A inferência bateu exatamente com o "limite utilizado" dos prints. Os dias de fechamento de Nubank, Black e LUIZA estão **provisórios** (28, 18 e 18) e devem ser corrigidos na tela de cartões. |
| D-02 | A diferença do Nubank (861,75) deixa de importar: **a carga começa em 26/10/2026**, ignorando tudo o que é anterior, e os saldos das contas correntes serão informados pelo Thiago (reajuste de saldo). |
| D-03 | Reajustes **contam** em receitas e despesas. |
| D-04 | O padrão do reajuste de saldo é **criar transação de ajuste**. |
| D-05 | Reajuste de fatura negativo é **permitido, com aviso**. |
| D-06 | Compra no cartão sem fatura escolhida usa o **fechamento** (o seletor sobrescreve). |
| D-07 | Implementar o P1 e carregar os dados: **feito na v1.1.0** (ver abaixo). |

### Status de implementação (v1.1.0)

✅ RF-02 saldo previsto · ✅ RF-03 reajuste de saldo · ✅ RF-08 painel da fatura com status · ✅ RF-09 ajustar fatura · ✅ RF-10 escolher a fatura · 🟡 RF-07 visão do cartão por mês (página `fatura.php`) · ✅ RF-23 KPIs com transferências no filtro de conta · ✅ RF-25 KPI "Cartão de crédito" · ✅ RF-29 mapa de cartões na importação · ✅ RF-30 reconhece reajustes · ✅ RF-31 saldos por reajuste · ✅ RF-32 categorias de sistema.
Tudo reproduzido em teste com os valores dos prints (`tools/ci/testes_reajustes_mobills.php`): limites utilizados, cartão de crédito de outubro (10.165,27), receitas e despesas de outubro, saldo atual (93.489,42) e saldo previsto das contas BV, Itaú e PicPay.
**v1.2.0 — fatura por PDF, CSV ou Excel:** leitura por IA (PDF, inclusive com senha) ou direta (CSV/XLSX), comparação de cada item com o banco (novo, possível duplicado, já existe) e **aprovação item a item ou de todos os novos** antes de gravar; créditos entram como itens negativos e a fatura pode ser ajustada ao total do arquivo. Testado com as faturas reais do Nubank (88 itens, total R$ 3.986,83) e do Itaú Black (39 itens, total R$ 5.676,85): em ambas a soma dos itens lidos fecha com o total.
**v1.3.0 — P2 concluído:** ✅ RF-12 linha agrupada da fatura · ✅ RF-15 observação e anexos (ignorar transação foi retirado depois) · ✅ RF-16 repetição por dias/semanas/meses/anos · ✅ RF-17 salvar e criar nova · ✅ RF-19 seleção em lote · ✅ RF-20 saldo previsto do dia · ✅ RF-21 opções de visualização · ✅ RF-22 filtros salvos.
Ainda não feitos (P3): RF-04 atalho "adicionar despesa" na conta, RF-05 logos/cores, RF-14 quatro atalhos de criação, RF-18 favoritos, RF-24 ícones de situação, RF-26 rosca de receitas, RF-27 "Meu desempenho".
**Fora do escopo (decisão de 26/10/2026):** importação de maquininhas (Cielo, PagBank) e conferência de vendas no cartão ficam **somente no Sistema ERP**; não serão implementadas aqui.

---

## 7. Ordem sugerida de implementação

1. **Fundação (P1):** campo "ajuste" e categorias de sistema, serviço único de saldo atual e previsto, reajuste de saldo (RF-02, RF-03, RF-32).
2. **Cartões (P1):** painel da fatura com status, ajustar fatura, escolher fatura ao lançar (RF-07 a RF-10).
3. **Carga (P1):** mapa de cartões na importação, saldos iniciais e carga dos seus dados, com conferência contra os prints (RF-29 a RF-31).
4. **Telas (P1/P2):** KPIs e dashboard coerentes com RN-15/16/17, saldo previsto do dia, seleção em lote, filtros salvos, campos extras do lançamento.
5. **P3:** favoritos, opções de visualização, desempenho, "salvar e criar nova".

