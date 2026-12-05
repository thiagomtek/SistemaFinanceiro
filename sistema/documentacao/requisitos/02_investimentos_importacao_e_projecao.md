# Requisitos e regras de negócio — 02. Investimentos, importação e projeção

Parte integrante de [REQUISITOS_E_REGRAS_DE_NEGOCIO.md](../REQUISITOS_E_REGRAS_DE_NEGOCIO.md). Cobre as seções 8, 9, 9-bis e 11 a 16 (`RN-I1`–`RN-I9`, `RN-E1`–`RN-E12`, `RN-P1`–`RN-P3`, `RN-25`–`RN-31`, `RN-32` histórico e `RN-36`–`RN-43`).

---

## 8. Investimentos, CDI e transferências (v1.4.0)

### Como os produtos funcionam (resumo para o sistema)
- **Nubank (caixinhas/RDB), BV (CDB), PicPay (cofrinhos), Sicredi e Itaú (CDB/LCI/LCA/fundos):** em renda fixa atrelada ao CDI o app mostra o **saldo bruto** crescendo todo dia útil; o imposto só sai no **resgate**. Por isso o sistema guarda o bruto e calcula o líquido estimado.
- **Rendimento:** cada dia útil o saldo multiplica por `1 + CDI do dia × (% do CDI ÷ 100)`. Ex.: 110% do CDI com CDI de 13,65% a.a.
- **Imposto de renda (CDB, RDB, cofrinhos, fundos de renda fixa):** tabela regressiva sobre o rendimento, pelos dias corridos desde a aplicação: até 180 dias 22,5%; 181–360 dias 20%; 361–720 dias 17,5%; acima de 720 dias 15%.
- **IOF:** só nos primeiros 29 dias, sobre o rendimento, decrescente (96% no dia 1 até 3% no dia 29); é abatido antes do IR.
- **LCI/LCA e poupança:** isentos para pessoa física. Poupança: 0,5% ao mês enquanto a Selic estiver acima de 8,5% ao ano.
- **Resgate:** consome as aplicações da mais antiga para a mais nova (PEPS), e cada aplicação tem a sua faixa de IR.
- **Fonte do CDI:** Banco Central (séries SGS 12 CDI diário, 4389 CDI anualizado, 432 Selic), atualizada sozinha a cada 4 horas no máximo.

### Regras
- RN-I1: aplicação = transferência de conta corrente para investimento: debita a conta e aumenta o investimento, sem contar em receita/despesa.
- RN-I2: resgate = transferência do investimento para a conta: credita o **valor líquido** (após IR/IOF); o imposto fica registrado no movimento.
- RN-I3: transferência entre contas não é receita nem despesa.
- RN-I4: reajuste de investimento lança a diferença como rendimento (ou perda), sem mexer em conta corrente.
- RN-I5: aplicação ou resgate futuros ficam pendentes e entram na projeção.
- RN-I6: a projeção usa o CDI de hoje, ou o cenário informado, e mostra bruto e líquido.

## 9. Importação de extratos (v1.5.0)

- RN-E1: cada arquivo pertence a **uma conta ou um investimento** (sugerido pelo banco/produto; o usuário confirma). Valor positivo é entrada nesse destino; negativo, saída.
- RN-E2: a IA classifica cada linha: receita, despesa, transferência, aplicação, resgate, rendimento, imposto/tarifa ou pagamento de fatura. Linhas de saldo e totais são descartadas. Se o extrato traz saldo inicial e final, a soma das linhas é conferida e a diferença vira aviso.
- RN-E3: **pareamento**: uma saída de um destino e uma entrada em outro, de mesmo valor, com até 3 dias de diferença, e pelo menos uma das pontas classificada como transferência, aplicação ou resgate, viram **uma única transferência**. Receita e despesa de mesmo valor não são pareadas. Entre investimento e conta a entrada pode ser até 25% menor (IR/IOF).
- RN-E4: o que cada linha vira: receita/despesa (em conta); transferência entre contas; aplicação (conta para investimento); resgate (investimento para conta, líquido do imposto); rendimento (só em investimento de taxa manual; em investimento indexado ao CDI o sistema já calcula, então é ignorado); pagamento de fatura (quita a fatura em aberto de mesmo valor); ignorar.
- RN-E5: pagamento de fatura sem fatura correspondente é **ignorado por padrão**, para não contar duas vezes as compras do cartão.
- RN-E6: IR e IOF listados no extrato do investimento são ignorados (o sistema calcula no resgate).
- RN-E7: no resgate, o valor da conta é o líquido; o bruto é calculado pelo motor de renda fixa e a conta recebe exatamente o valor do extrato.
- RN-E8: **duplicidade**: "Já existe" (mesma linha já importada, por hash) ou "Possível duplicado" (lançamento ou movimento de investimento de mesmo valor, em data até 3 dias de diferença, na mesma conta/investimento). Só linhas novas e válidas vêm marcadas; o usuário aprova item por item ou todas as novas.
- RN-E9: nada é gravado antes da aprovação; o arquivo e a senha do PDF não ficam guardados (só o JSON da revisão, por até 24 h).

### Atualizações da v1.6.0

- RN-I7: **reajuste de investimento** informa o saldo **bruto** (padrão, como BV/Nubank mostram) ou o **líquido** (após IR e IOF de um resgate total na data). Em líquido, o sistema calcula o bruto equivalente. O movimento de reajuste é sempre sobre o bruto.
- RN-I8: aplicação e resgate usam **contas bancárias**; contas do tipo investimento não são origem nem destino.
- RN-I9: **posição inicial**: investimento que já existia entra com saldo bruto exato. Com o IR estimado do banco, a data da aplicação equivalente é a que reproduz esse IR; sem IR, usa 31 dias (sem IOF), ou hoje quando a aplicação foi feita hoje.
- RN-E10: **data de corte**: movimentações anteriores são descartadas; saldos atuais informados pelo usuário prevalecem (acertados por reajuste).
- RN-E11: **pareamento** só entre pontas compatíveis: conta e conta (as duas como transferência), conta para investimento (aplicação), investimento para conta (resgate). Resgate numa conta nunca pareia com outra conta.
- RN-E12: extrato de **custódia** (saldo por produto) vira posição: reajusta o investimento existente (saldo bruto) ou cria um novo.
- Removido: filtros salvos em lançamentos.

### Projeção (v1.6.1)

- RN-P1: tudo que sobra no mês (receitas − despesas − faturas, incluindo aplicações e resgates agendados) é **investido no fim do mês**, a 100% do CDI por padrão (cenário conservador, ajustável), com IR regressivo e IOF; os aportes rendem nos meses seguintes.
- RN-P2: mês de déficit sai do saldo da conta; a sobra só é investida depois que a conta volta a ficar positiva.
- RN-P3: o aviso de conta negativa só aparece no **dia exato** em que o saldo das contas fica abaixo de zero (simulação dia a dia, faturas no vencimento) e informa quanto há em investimentos (líquido) que poderia cobrir com resgate. Não se conclui saldo negativo pelo total do mês.

- RN-03 (v1.6.2): o **saldo previsto do dia** mostra contas, investimentos (bruto e líquido de IR/IOF se resgatasse tudo no dia) e o total (contas + investimentos), bruto e líquido de impostos.

- RN-I2 (v1.6.3): o **resgate** é informado pelo valor **líquido na conta**; o investimento é debitado de líquido + IR + IOF. IR e IOF podem ser editados (o banco pode cobrar mais). Resgate total debita o saldo inteiro.

- RN-18 (revogada na v1.7.0): não existe mais transação ignorada. Toda transação entra em saldos, faturas e totais.

- RN-16 (v1.8.0): receita/despesa **fixa não tem quantidade**: é sem fim e termina quando o usuário a exclui. O sistema mantém as ocorrências geradas até 24 meses à frente.
- RN-19 (v1.8.0): excluir lançamento de série (fixa, parcelada ou repetida) pergunta: somente este; este e os próximos ainda não confirmados; todos da série, inclusive confirmados.

## 9. Revisão geral de 27/10/2026 — regras ajustadas (v1.12.0)

Autorizadas pelo Thiago em 27/10/2026 ("corrija tudo"), depois de a revisão apresentar a regra anterior, a proposta e o impacto.

| Regra | Antes | Agora |
|---|---|---|
| **RN-25 Saldo restante** (pagamento parcial de fatura) | O item "Saldo restante" entrava como despesa de cartão em receitas × despesas, categorias e média da projeção, duplicando o que já fora contado nas compras (R$ 1.000 comprados e R$ 300 pagos davam R$ 1.700 de despesa) | O item continua na fatura seguinte (é cobrança real e entra em saldos, limite e projeção de caixa), mas **não conta como despesa nova** em totais, categorias e médias (`sql_sem_restante`) |
| **RN-26 Totais da lista de Lançamentos** | Somava as compras do cartão **e** o pagamento da fatura (dupla contagem) e divergia do Dashboard | Sem filtro de conta: o pagamento de fatura não entra (as compras já contam), igual ao Dashboard. Filtrando por uma conta: o pagamento entra, pois é a saída do dinheiro daquela conta (`lancamentos_totais`) |
| **RN-27 Leitura de valores** | "1.500" (sem vírgula) era 1,5 | Sem vírgula, ponto seguido de exatamente 3 dígitos (e sem zero à esquerda) é separador de milhar: "1.500" = 1500; "12.5", "0.500" e "1234.567" seguem decimais. Taxas e percentuais usam o ponto sempre como decimal |
| **RN-28 Média da projeção** | Subtraía só os avulsos pendentes e as compras de cartão de hoje em diante | Subtrai também o que já foi pago/recebido e comprado no cartão **neste mês** (já estão no saldo e nas faturas) |
| **RN-29 Categoria** | Qualquer categoria podia ir para qualquer lançamento (só a tela filtrava) | O servidor exige categoria do mesmo tipo do lançamento, inclusive no lote; categoria com lançamentos ou subcategorias não troca de tipo |
| **RN-30 Séries fixas** | Excluir em lote o fim de uma série fixa fazia as ocorrências voltarem | Excluir o fim da série a encerra, como o escopo "este e os próximos" |
| **RN-31 Administrador por espaço** | "Sempre ao menos um administrador" contava os de todos os espaços de dados | Conta só os do mesmo espaço (`dono_id`); não é possível inativar o próprio usuário editando |

## 11. Histórico importado e média da projeção (v1.13.2)

Autorizada pelo Thiago em 29/10/2026, depois de a simulação da carga do histórico (planilha do Mobills, dez/2025 a set/2026) mostrar a distorção da projeção.

| Regra | Antes | Agora |
|---|---|---|
| **RN-32 Média da projeção e histórico importado** | A média dos 3 últimos meses completos somava todo lançamento avulso, inclusive os vindos de importação | Lançamentos de importações marcadas como histórico (`importacoes.tipo = 'historico'`) ficam fora da média (`sql_sem_historico`): o histórico não traz a marca de série (salário, faturas) e contaria em dobro o que a projeção já agenda. Continuam valendo em lançamentos, faturas, extrato e relatórios. |

## 12. Rendimento mensal e anual dos investimentos (v1.13.4)

- **RN-36** Os KPIs de Investimentos mostram o rendimento **realizado** do mês (dia 1 até hoje) e do ano (1º de janeiro até hoje), bruto e líquido, somando todos os investimentos do perfil, inclusive os inativos. Nada é projetado: movimentos com data depois de hoje e dias futuros não entram.
- **RN-37** Aplicar e resgatar não é rendimento. **Bruto** = saldo bruto hoje − saldo bruto na véspera do início do período − aplicações do período + resgates brutos do período. Reajustes de saldo e rendimentos informados à mão fazem parte do saldo e, portanto, do rendimento (podem ser negativos).
- **RN-38** **Líquido** = saldo líquido hoje (após o IR/IOF que seriam retidos se resgatasse tudo hoje) − o mesmo na véspera do início − aplicações + o que os resgates do período realmente pagaram (valor − IR − IOF gravados no movimento, que o usuário pode ter corrigido). Em investimento isento ou sem imposto, líquido = bruto.

## 13. Fatura importada manda nas faturas seguintes (v1.14.0)

- **RN-39** Ao confirmar a importação de uma fatura de cartão (PDF, CSV ou Excel) para o mês M: (a) o **Reajuste de fatura** (`ajuste = 'fatura'`) de todas as faturas **não pagas** dos meses seguintes a M é removido (ele servia de projeção enquanto não havia fatura do banco); (b) as **parcelas projetadas** (lançadas por importação anterior, identificadas pelo hash de projeção) de compras que o arquivo não traz mais, a partir de M, são removidas (estorno, cancelamento, parcelamento encerrado); (c) para as séries parceladas que o arquivo traz e já estavam gravadas, as parcelas que faltam são lançadas nas faturas seguintes. A fatura M continua seguindo o total do PDF (RN-11). Nunca são removidos: fatura paga, parcela lançada à mão, item comum do cartão, item vindo de fatura real e série que o sistema ficou em dúvida se é a mesma compra (status "possível duplicado"). Série cuja primeira parcela é posterior a M também fica (importar uma fatura mais antiga não apaga a projeção). Regra anterior substituída: o reajuste das faturas futuras era mantido e apenas encolhia para não somar em duplicidade com as parcelas lançadas.

## 14. Projeção: totais do mês atual (v1.14.1)

- **RN-40** Na tela de projeção, as colunas Receitas, Despesas, Faturas e Resultado do **mês atual** mostram o mês inteiro: o que já foi recebido/pago em conta neste mês (incluindo faturas já pagas e aplicações/resgates efetivados) mais o que ainda falta. O **saldo, o aporte da sobra e o alerta de conta negativa continuam calculados só com o que falta**, partindo do saldo de hoje (o realizado já está nele). Meses seguintes não mudam. Antes, o realizado era omitido e um salário já recebido deixava a receita do mês zerada.
- **RN-41** (autorizada pelo Thiago em 03/11/2026) A média dos 3 últimos meses completos de receitas e despesas avulsas da projeção **não inclui reajuste de saldo de conta** (`ajuste = 'saldo'`, inclusive o "Ajuste de saldo (saldo inicial zerado)" da carga): é acerto de saldo, não gasto nem renda recorrente. O que já foi lançado neste mês como reajuste de saldo também deixa de abater a média do mês. Os reajustes continuam contando em saldos, extrato e receitas/despesas do mês (D-03). O "Reajuste de fatura" não foi alterado. Regra anterior: o reajuste de saldo entrava na média (acrescentava cerca de R$ 1.927 por mês de despesa na projeção de produção).

## 15. Projeção: resultado do mês olha conta e investimentos juntos (v1.14.4)

- **RN-42** (autorizada pelo Thiago em 03/11/2026) Na tela de projeção, **Resultado do mês = receitas − despesas − faturas** (mês atual: realizado + o que falta). **Aplicações e resgates de investimento não entram**: só movem dinheiro entre a conta e o investimento, então não são gasto nem ganho; eles continuam refletidos em *Saldo em contas*, *Investido* e *Patrimônio*, e o valor do mês aparece ao passar o mouse sobre o resultado. O **fluxo que alimenta o saldo, o aporte da sobra e o alerta de conta negativa não mudou** (continua descontando aplicações e resgates, pois eles saem e entram na conta). Regra anterior (RN-40, parte do Resultado, e RN-P1): o resultado exibido somava também as aplicações e resgates efetivados e agendados, o que deixava o mês negativo quando se investia dinheiro (novembro/2026: −R$ 9.517,03 com receitas de R$ 29.381,23, despesas de R$ 3.667,77 e faturas de R$ 9.632,07; passa a +R$ 16.081,39).

## 16. Projeção: rendimento esperado por mês (v1.14.6)

- **RN-43** Na tela de projeção, a coluna **Rendimento** mostra, em R$, o rendimento **bruto** esperado das aplicações em cada mês: (saldo bruto no fim do mês − saldo bruto no fim do mês anterior − aplicações do mês + resgates do mês) de cada investimento **ativo**, somado aos rendimentos dos aportes automáticos da sobra, que rendem ao % do CDI escolhido na tela. Aplicar e resgatar não são rendimento (mesma lógica da RN-37); reajustes de saldo e rendimentos informados à mão fazem parte do saldo e entram. O IR e o IOF não são descontados (só são cobrados no resgate; o valor após eles está em *Patr. líquido*). No **mês atual** o valor é do mês inteiro, parte já realizada e parte projetada. Meses futuros usam o CDI publicado quando existir e, depois, o CDI anual de hoje (ou o do cenário informado). Nova coluna de exibição: nenhuma regra anterior foi alterada.

