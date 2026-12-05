# Validações de funcionalidades — Histórico (v1.13.0 a v1.14.6)

Arquivo histórico com as entradas `v1.13.0` a `v1.14.6` (19 registros). Para as validações recentes e o índice completo, consulte [VALIDACOES_FUNCIONALIDADES.md](../VALIDACOES_FUNCIONALIDADES.md).

---

## v1.13.0 — notificações push no celular e no navegador (build 20261029.2) — 29/10/2026

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/PushService.php` (novo), `servicos/NotificacaoService.php`, `api_push.php` (novo), `cron_notificacoes.php` (novo), `sw.php`, `perfil.php`, `assets/js/app.js`, `bootstrap.php`, `config_versao.php`, `config_novidades.php`, `Dockerfile`, `docker-compose.yml`, `docker/apache-financeiro.conf`, `.env.example`, `.gitignore`, `composer.json` e `composer.lock` (cópias idênticas às do ERP, só leitura), `.github/workflows/ci.yml`, `sql/schema.sql`, `sql/alteracoes/20261029_push_assinaturas.sql`, `tools/ci/testes_push.php` (novo).

Verificado:
- Sintaxe e **as 10 suítes** em PHP 7.4.33 (contêiner descartável da VM, sem rede): todas passam. `testes_push.php` (49 verificações): endereços aceitos/recusados (inclui `fcm.googleapis.com.evil.com`, IP interno, porta, usuário no endereço, http), cadastro idempotente por aparelho, chaves inválidas, usuário não cancela aparelho alheio, aparelho muda de dono, corpo da notificação (prefixo "Financeiro ·", tag, destino sempre relativo), envio simulado (sucesso, 410 remove, falha comum mantém, erro de rede não derruba), rotina diária (só ativos com aparelho, respeita permissões, não repete no mesmo dia, avisos novos no dia seguinte, sessão restaurada) e push desligado sem chaves.
- **Envio real pela biblioteca** em imagem de teste construída a partir do `Dockerfile` novo (estágio `composer:2.2`): vendor em `/var/www/vendor` (fora do DocumentRoot), imagem final sem Composer, `apache2ctl -t` = Syntax OK. Com chaves VAPID geradas na hora e um serviço de push falso local: 201 conta como entregue, 410 remove o aparelho, e o POST sai com `Content-Encoding: aes128gcm`, `Authorization: vapid t=…,k=…`, `TTL: 86400` e corpo criptografado. O teste achou que o padrão da biblioteca é o formato antigo `aesgcm` (que o Safari/iOS não aceita); corrigido para `aes128gcm`.
- Service worker: o trecho do evento `push` rodou em Node com um `self` simulado: mostra título/texto/tag, resolve a URL dentro de `/sistema/` e manda para o início qualquer destino fora do Financeiro (`https://evil.com`, `//evil.com`, ERP na porta 8452, `../`). `app.js` passa em `node --check`.

Pendências / ressalvas:
- **Não publicado** e **não testado em aparelho ou navegador reais**: o navegador embutido do ambiente não registra service worker, então a assinatura, a permissão e a chegada do aviso num celular/Chrome/Firefox/Safari ainda precisam ser conferidas pelo Thiago (Meu perfil → ativar → "Enviar teste").
- Para publicar: backup, `20261029_push_assinaturas.sql`, gerar as chaves VAPID próprias e colocá-las no `.env` da VM, reconstruir só o `fin_app` e incluir a linha do `crontab` do host (às 8h, com log próprio; as linhas do ERP não são tocadas).
- O repositório também traz a v1.12.1 (importação de fatura), feita em paralelo e ainda não publicada; ela seguirá junto na mesma publicação.
- PHP 8.3 e MariaDB 10.5 não foram usados nesta rodada (a nova tabela segue o mesmo formato das demais; o SQL é `CREATE TABLE IF NOT EXISTS`).

### Publicação da v1.13.0 (push) em produção — 29/10/2026, 10:41

Feita sobre a v1.12.1 (publicada minutos antes por outra sessão). Backup `backups/financeiro_antes_v1_13_0_push_20261029_104049.sql`; `20261029_push_assinaturas.sql` aplicado (9 colunas conferidas, reaplicação sem erro); imagem anterior guardada como `sistema-financeiro-fin_app:rollback-1.12.1`; chaves VAPID próprias geradas dentro da imagem e gravadas só no `.env` da VM (cópia do `.env` anterior em `backups/`, permissão 600; nada impresso); troca com `docker compose up -d --no-deps fin_app` (cerca de 6 s fora do ar só do Financeiro); `crontab` do host com backup em `/home/thiago/crontab_antes_push_20261029_104207.txt` e uma linha nova (`0 8 * * *` → `fin_app`, log `/home/thiago/cron_notificacoes_financeiro.log`), com as 6 linhas do ERP idênticas.
- No contêiner de produção: `push_disponivel()` = verdadeiro, chave pública de 87 caracteres; execução manual do cron: `{"usuarios":0,"avisos":0,...}`, saída 0 (ninguém tem aparelho cadastrado ainda); o cron via web responde 403.
- Pelo Caddy: login 200 na versão 1.13.0, cookie `Secure; HttpOnly; SameSite=Lax`; 403 em `cron_notificacoes.php`, `servicos/PushService.php`, `bootstrap.php`, `documentacao/`; 404 em `vendor/`, `composer.json` e `composer.lock` (a biblioteca fica fora do DocumentRoot); `sw.php` entrega o evento `push`; `api_push.php` sem sessão responde 401 (GET e POST). Log do `fin_app` sem erros PHP; banco com as mesmas contagens (1 usuário, 533 lançamentos); outros serviços sem reinício.
- **Pendente**: assinatura e chegada do aviso em aparelho real (Meu perfil → Ativar → Enviar teste).

## v1.13.1 — "Manter conectado" no login (build 20261029.3) — 29/10/2026, 11:47

**Status: validada com ressalvas.**

Arquivos: `sistema/bootstrap.php` (`sessao_configurar`, `sessao_reiniciar`), `login.php`, `logout.php`, `config_versao.php`, `config_novidades.php`.

Regra: com "Manter conectado" (marcado por padrão) o cookie `FINSESSID` dura 10 anos e o arquivo de sessão fica em `UPLOAD_DIR/.sessoes` (volume `fin_uploads`: sobrevive à troca do `fin_app` e não é apagado pelo gc das sessões normais). Sem marcar, segue a regra anterior (cookie de navegador, 8 h de inatividade). Só o Sair encerra uma sessão mantida. O marcador é o cookie `FINMANTER`.

Verificado (PHP 7.4.33, contêiner descartável da VM, sem rede, SQLite):
- Sintaxe e as 10 suítes passam.
- Servidor local com `curl`: campo presente na tela; primeiro acesso e login com a opção emitem `FINSESSID` e `FINMANTER` com `Max-Age=315360000` e a página interna responde 200 com esse cookie; login sem a opção emite cookie de navegador e `FINMANTER` expirado; o arquivo de sessão longa aparece em `.sessoes`; o logout expira `FINMANTER` e a página interna volta a redirecionar para o login.

Pendências / ressalvas:
- Não publicado e não visto em navegador real. A permissão de escrita em `/var/www/uploads/.sessoes` no `fin_app` é criada em tempo de execução (se falhar, cai no diretório padrão de sessões, que não sobrevive à troca do contêiner).
- Sessões já abertas antes desta versão seguem com a regra de 8 h até o próximo login.
- Segurança: sessão sem expiração em aparelho perdido/compartilhado só se encerra pelo Sair; não há tela para revogar sessões.

## v1.13.2 — média da projeção sem o histórico importado + carga do histórico do Mobills (build 20261029.4) — 29/10/2026, 14:36

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/ProjecaoService.php` (`sql_sem_historico`, usado na média), `tools/carga/carga_historico.php` (novo), `tools/ci/testes_projecao.php`, `config_versao.php`, `config_novidades.php`, `documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (RN-32). Sem alteração de estrutura do banco: o histórico é marcado com `importacoes.tipo = 'historico'` (coluna que já existia).

Regra (RN-32, autorizada pelo Thiago em 29/10/2026): a média dos 3 últimos meses completos da Projeção ignora lançamentos de importações marcadas como histórico. Motivo medido na cópia: sem isso a média de despesas ia de R$ 953 para R$ 11.074, a de receitas de R$ 0 para R$ 7.998 e o patrimônio projetado em set/2027 de R$ 195 mil para R$ 177 mil (salário e faturas contados em dobro).

Carga (`planilha RELATORIO_TRANSACOES`, Mobills; só contas e cartões já cadastrados; antes de 01/10/2026):
- 20 faturas pagas de cartões habilitados (Nubank 9, Black Personalite 3, AMAZON 8), cada uma como **um item único** "Fatura <cartão> <mês> (histórico)" (`ajuste = fatura`) + registro em `faturas` + pagamento na conta pagadora. O mapeamento valor → cartão é inferido (a exportação não traz o cartão) e foi confirmado pelo Thiago. LUIZA (desabilitado) não recebeu nada.
- 208 movimentações de Itaú e Nubank (inclui 37 reajustes de saldo, 5 pagamentos de fatura de cartão não habilitado e 3 categorias novas: Investimento, Restaurante e Vestuário; "Outros" de receita foi para "Outras receitas").
- Ficaram de fora: 34 linhas de BV e PicPay (contas inexistentes) + 8 transferências com essas contas; a linha pendente "INATEL(7/11)" de 30/09 (R$ 861,75, conta em aberto: mudaria o saldo previsto do Nubank); 16 linhas de outubro em diante.
- Os saldos foram preservados compensando `contas.saldo_inicial` pelo efeito líquido (Itaú 0,00 → −44.338,81; Nubank 4.036,06 → 29.779,52). O script desfaz tudo se saldo atual, saldo previsto, cadastro de contas, cartões, investimentos ou lançamentos de outubro em diante mudarem.

Verificado:
- Sintaxe e as 10 suítes de teste em PHP 7.4.33 (contêiner descartável da VM, sem rede), incluindo o teste novo de RN-32.
- Em cópia descartável do banco (MariaDB 10.5, restaurada do backup): conferência de segurança pegou o efeito da linha pendente (corrigido); carga aplicada, saldos atual e previsto idênticos, segunda execução sem duplicar (0 importados, 0 faturas novas); Projeção idêntica antes e depois (média R$ 953,05 / R$ 0); 14 telas autenticadas (dashboard, lançamentos de jun e set e "todos", cartões, 3 faturas, contas, categorias, projeção, investimentos, importar fatura) responderam 200 sem erro PHP, e a fatura Nubank jun/26 aparece "Paga em 03/06/2026" com R$ 4.253,95.
- Produção: backup `backups/financeiro_antes_carga_historico_20261029_143712.sql` (e `financeiro_antes_historico_20261029_142707.sql`); imagem anterior guardada como `sistema-financeiro-fin_app:rollback-1.13.1`; troca só do `fin_app` (`up -d --no-deps`), `fin_db` e os demais serviços sem reinício; execução da versão 1.13.2 confirmada no contêiner; login 200 e `cron_notificacoes.php` 403 pelo Caddy; log sem erro PHP. Contagens depois da carga: lançamentos 600 → 848 (+208 +20 itens +20 pagamentos), faturas 3 → 23, contas 2, cartões 4, movimentos de investimento 43 com a mesma soma (R$ 200.783,18), lançamentos de outubro em diante 451 (iguais).
- Arquivos temporários removidos (planilha do contêiner e da VM, contêineres e rede `fin_tmp_*`).

Pendências / ressalvas:
- Não vista em navegador real nem com sessão do Thiago em produção; a Projeção em produção não foi executada (a função grava índices e séries), só na cópia.
- As faturas antigas têm total, mas **não têm as compras item a item**; se o Thiago enviar os PDFs, é possível trocar o item único pelos itens reais.
- Valores altos vêm assim da planilha e não foram conferidos contra faturas reais (Black jun R$ 10.018,27 e set R$ 7.425,35). Não há fatura de ago/26 da Black na planilha.
- Cinco linhas "Reajuste de fatura" (R$ 319,70 em dez, jan e fev; R$ 76,20 em dez e jan) não foram associadas a cartão habilitado e entraram só como pagamento na conta.
- Reverter: restaurar o backup acima, ou apagar os lançamentos da importação #10, as 20 linhas novas de `faturas` (meses antigos) e devolver `saldo_inicial` (Itaú 0,00; Nubank 4.036,06).
- A hora da release (14:33) é a do fechamento do código; o contêiner novo subiu às 14:36. Nada foi commitado.

## Complemento das parcelas do financiamento do carro, 25/48 a 48/48 (carga de dados, sem alterar o código do app) — 29/10/2026, 15:20

**Status: validada com ressalvas.**

Arquivos: `tools/carga/completar_parcelas.php` (novo). Código do app, banco (estrutura) e `config_versao.php` **não mudaram**: a versão em produção segue 1.13.2 (o `AGENTS.md` pede subir a versão a cada alteração; como a imagem do app não mudou, a versão não foi incrementada, por decisão proposta ao Thiago e não contestada).

O que foi feito: a série `Carro(n/48)` (grupo `8df7ca905e68802c`, Itaú, Transporte, R$ 1.979,62, dia 4) vinha da planilha do Mobills só até 24/48 (mar/2028). Foram criadas as 24 parcelas que faltam, 25/48 (04/04/2028) a 48/48 (04/03/2030), pendentes, no mesmo grupo, ligadas à importação #11 (tipo `ajuste`, "Complemento: parcelas 25 a 48 de Carro"). Total R$ 47.510,88; o pendente do financiamento passou de R$ 33.653,54 (17 parcelas) para R$ 81.164,42 (41 parcelas). Premissa confirmada pelo Thiago: 48 parcelas fixas, sem reajuste, dia 4 mesmo em fim de semana.

Verificado:
- Cópia descartável do banco (MariaDB 10.5, restaurada de backup): plano e gravação de 24 parcelas; segunda execução responde "série já completa" e não duplica; o script confere contagem e soma de lançamentos, parcelas existentes, saldos atual e previsto, investimentos e faturas antes de confirmar. Projeção de 60 meses antes/depois: nada muda até mar/2028; de abr/2028 a mar/2030 a despesa mensal passa de R$ 953,05 para R$ 2.932,67 (+ R$ 1.979,62) e volta a R$ 953,05 em abr/2030; a média da Projeção (R$ 953,05 / R$ 0) não mudou. Telas `index`, `lancamentos` (abr/2028, mar/2030 e busca "Carro") e `projecao` com 200 e sem erro PHP; a parcela aparece como "Carro(25/48) · Transporte · Itaú · − R$ 1.979,62".
- Produção: backup `backups/financeiro_antes_parcelas_carro_prod_20261029_152012.sql`; lançamentos 849 → 873, grupo do carro 23 → 47 linhas (a 5/48, paga pelo Nubank, está em outro grupo e não foi tocada), faturas 24 e soma dos movimentos de investimento (R$ 200.783,18) e saldos iniciais das contas iguais; execução pelo `fin_app` (`docker exec`), sem rebuild nem reinício; script e cópias temporárias removidos.

Pendências / ressalvas:
- Não vista em navegador real nem com a sessão do Thiago em produção.
- As parcelas existentes foram replicadas como estão; se o financiamento for quitado antes ou tiver correção, as futuras precisam ser ajustadas ou excluídas ("todas", no grupo).
- Reverter: apagar os lançamentos com `importacao_id = 11` e a linha 11 de `importacoes` (ou restaurar o backup acima).
- Nada commitado ainda (`tools/carga/completar_parcelas.php` e esta entrada).

## v1.13.3 — conta de destino obrigatória no resgate de investimento (build 20261031.1) — 31/10/2026, 15:56

**Status: validada com ressalvas.**

Arquivos: `sistema/investimentos.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Problema: no modal "Resgatar", a conta de destino vinha pré-marcada como "— sem crédito em conta —". Sem escolher a conta, o resgate era gravado só no investimento (obs. "Resgate sem crédito em conta") e não aparecia em Lançamentos.

Mudança: o campo passou a ser obrigatório, começa em "Selecione a conta…" e "sem crédito em conta" ficou como última opção, explícita. O servidor também recusa o POST sem `conta_id`. Regras de `RendaFixaService` e a importação de extrato não mudaram.

Verificado: sintaxe e testes de domínio (ver execução abaixo).

Pendências / ressalvas:
- Não testado em navegador nem em produção; não publicado.
- Resgates já gravados sem conta (e eventuais duplicados das tentativas anteriores) devem ser excluídos no histórico do investimento e refeitos escolhendo a conta.

**Publicação (31/10/2026, ~16:17):** arquivos enviados à VM, tag de reversão `sistema-financeiro-fin_app:rollback-1.13.2`, `docker compose build fin_app`, `php -l` e conferência do texto na imagem nova, troca só do `fin_app` com `--no-deps` (`fin_db` seguiu no ar, healthy). Login responde 200 pelo Caddy. Sem alteração de banco. Tela de resgate não vista autenticada.

## Correção de dados: resgate do Itaú CDB DI refeito (31/10/2026) — carga de dados, sem alterar o código do app

**Status: validada com ressalvas.** Arquivo: `tools/carga/refazer_resgate.php` (novo).

Situação encontrada em produção: dois resgates idênticos de R$ 244,44 em 31/10 no investimento "Itaú CDB DI" (movimentos 221 e 222), gravados sem conta (sem lançamento) e com IR e IOF zerados. Foram removidos e refeitos como **um** resgate pelo valor líquido, na conta Itaú, pelo motor de renda fixa (`rf_resgatar_liquido`): lançamento 1011 (transferência, efetivada), bruto R$ 244,44, IR R$ 0,00, IOF R$ 0,00.

Por que IR/IOF zero: o investimento tem um único lote de R$ 9.502,00 (26/10) e, após o reajuste de −R$ 256,38 (29/10), o saldo bruto é R$ 9.269,51, abaixo do principal; sem ganho, não há IR nem IOF. Se o Itaú cobrou imposto, os campos IR/IOF do modal de resgate são editáveis.

Backup: `backups/financeiro_antes_resgate_itau_20261031_160000.sql`. Reverter: restaurar o backup (ou apagar o lançamento 1011 e seu movimento e recriar os movimentos 221 e 222). Ensaio feito antes (sem gravar) e execução pelo `fin_app`; script apagado do contêiner.

Pendências: tela não vista autenticada; o saldo do investimento depende do reajuste de 29/10 estar correto.

## v1.13.4 — KPIs de rendimento bruto e líquido, mensal e anual, em Investimentos (build 20261031.2) — 31/10/2026, 16:19

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/RendaFixaService.php` (`rf_rendimento_periodo`), `sistema/servicos/InvestimentoService.php` (`investimentos_rendimento_periodos`), `sistema/investimentos.php` (4 KPIs), `tools/ci/testes_investimentos.php`, `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (RN-36 a RN-38), `config_versao.php`, `config_novidades.php`.

Fórmula (fonte única no motor): bruto = saldo bruto em hoje − saldo bruto na véspera do início − aportes + resgates brutos; líquido = saldo líquido (IR/IOF de resgatar tudo na data) hoje − o da véspera − aportes + resgates realmente pagos (valor − IR − IOF gravados). Mês = dia 1 até hoje; ano = 1º/jan até hoje; soma de todos os investimentos, inclusive inativos; movimentos depois de hoje ignorados.

Verificado: 21 asserções novas contra oráculos calculados à mão (pré-fixado 12%): bruto do mês, aporte e resgate no meio do período fora do rendimento, líquido com IR 22,5% e IOF de 30% no lote de 21 dias, IR corrigido no resgate reduz o líquido em exatamente R$ 1,00, movimentos futuros não mudam nada, investimento que começou no mês, LCI isenta, manual com reajuste negativo, soma da carteira com inativo. Sintaxe e suítes de teste em PHP 7.4. Com os dados reais de produção (somente leitura, nada gravado): mês R$ 781,59 bruto / R$ 550,51 líquido; ano R$ 3.287,03 / R$ 2.483,17.

Pendências / ressalvas:
- Não publicada; tela não vista no navegador.
- Dias até hoje sem CDI publicado usam o CDI atual, como o saldo exibido em Investimentos (não é projeção de data futura).
- O Itaú CDB DI aparece negativo no mês (−R$ 216,75 bruto) por causa do reajuste de −R$ 256,38 de 29/10; é dado, não erro do cálculo.

**Publicação da v1.13.4 (31/10/2026, ~16:25):** arquivos enviados, tag de reversão `sistema-financeiro-fin_app:rollback-1.13.3`, build do `fin_app`, `php -l` nos três arquivos na imagem nova, troca só do `fin_app` com `--no-deps` (`fin_db` seguiu healthy, 33 h no ar). Login responde 200 pelo Caddy. Sem alteração de banco. Tela com os KPIs não vista autenticada.

## v1.13.5 — painel de KPIs e gráficos por investimento (build 20261031.3) — 31/10/2026, 16:26

**Status: validada com ressalvas.**

Arquivos: `sistema/investimentos.php` (botão "KPIs e gráficos" na coluna Ações, nome do investimento abre o mesmo painel, modal e `id="detalhe"`), `sistema/api_investimento_painel.php` (novo), `sistema/servicos/InvestimentoService.php` (`investimento_painel`), `sistema/servicos/PermissaoService.php` (endpoint no módulo `investimentos`), `sistema/assets/js/inv_painel.js` (novo), `tools/ci/testes_investimentos.php`, `config_versao.php`, `config_novidades.php`.

Painel: 8 KPIs (saldo bruto e líquido, rendimento acumulado, do mês e do ano, bruto e líquido) e 3 gráficos (evolução do saldo com valor aplicado, rendimento por mês, composição do saldo). Tudo até hoje, últimos 36 meses, sem projeção. Rendimento mensal pela mesma fórmula de `rf_rendimento_periodo`. Os lotes e as movimentações continuam na tela de detalhe, aberta pelo botão "Lotes e movimentações" do modal (UX: antes o nome levava a uma seção escondida abaixo da tabela).

Code review (nível high): 7 achados; 5 corrigidos (resposta atrasada de um clique sobrescrevendo outro, aviso quando o Chart.js falha, uma simulação por mês no lugar de três, payload enxuto, teste de aplicações futuras que não falhava), 1 dispensado (reuso de `rf_serie`: não dá os acumulados de impostos pagos).

Verificado: sintaxe e 10 suítes em PHP 7.4; 12 asserções novas do painel (acumulado = motor, soma dos meses = acumulado, último ponto = saldo de hoje, composição fecha, aplicado/aportes sem os agendados, investimento vazio, outro perfil recusado). Com os 5 investimentos reais de produção (só leitura): JSON do painel gerado pelo código novo e `inv_painel.js` exercitado num DOM simulado (8 KPIs e 2–3 gráficos por investimento, rosca ocultada no Itaú sem rendimento positivo, corrida de cliques e falta do Chart.js).

Pendências / ressalvas:
- O visual (modal XL, grade dos gráficos, tooltip do botão) não foi visto em navegador real.

**Publicação da v1.13.5 (31/10/2026, ~16:35):** arquivos enviados, tag de reversão `sistema-financeiro-fin_app:rollback-1.13.4`, build do `fin_app`, `php -l` nos quatro PHP na imagem nova, troca só do `fin_app` com `--no-deps` (`fin_db` seguiu healthy). Pelo Caddy: login 200, `api_investimento_painel.php` sem sessão 401, `inv_painel.js` 200. Sem alteração de banco. Tela autenticada não vista.

## v1.13.6 — títulos de KPI sem corte (build 20261031.4) — 31/10/2026, 16:35

**Status: validada com ressalvas.**

Arquivos: `sistema/assets/css/financeiro.css` (`.kpi .kpi-label`: `white-space: normal; overflow-wrap: anywhere; line-height: 1.25` no lugar de `nowrap` + reticências), `config_versao.php`, `config_novidades.php`. Alteração global: vale para todos os KPIs do sistema; o título longo passa a ocupar mais de uma linha e o card cresce na altura.

Verificado: sintaxe PHP (ver execução abaixo). Pendências: não visto em navegador (desktop e celular); não publicado.

## v1.13.7 — lotes, projeção e movimentações dentro do modal do investimento (build 20261031.5) — 31/10/2026, 16:39

**Status: validada com ressalvas.**

Arquivos: `sistema/investimentos.php` (removida a seção de detalhe abaixo da tabela, modal com duas visões, redirecionamentos `?abrir=ID[&aba=mov]`), `sistema/servicos/InvestimentoService.php` (`investimento_painel` passa a devolver `lotes`, `projecao`, `movs`, `regras`, `liquidez`, `manual`, `hoje`), `sistema/assets/js/inv_painel.js`, `sistema/lancamentos.php` (link do investimento no lançamento abre o painel na aba de movimentações), `tools/ci/testes_investimentos.php`, `config_versao.php`, `config_novidades.php`.

Comportamento: o botão "Lotes e movimentações" do modal alterna com "Voltar ao resumo". A visão de movimentações traz os lotes com IR/IOF por lote, a projeção de 12 meses (a única parte que olha para frente, só para investimento ativo) e o histórico com exclusão (formulário com CSRF e confirmação) e, em investimento manual ativo, "Registrar rendimento". Depois de excluir movimento, registrar rendimento, aplicar, resgatar ou reajustar, a página recarrega e reabre o painel do mesmo investimento (movimentações nos dois primeiros casos); a URL é limpa em seguida. Movimentações agendadas aparecem na lista como "agendado" e não entram nos números.

Revisão: além da revisão formal da v1.13.5, passada na diferença desta versão: o único ponto achado foi o link de `lancamentos.php` (`investimentos.php?id=`), que deixaria de abrir o detalhe; corrigido.

Verificado: sintaxe e 10 suítes em PHP 7.4; 9 asserções novas (lista completa e ordenada, agendadas marcadas, resgate com IR/IOF gravados, soma dos lotes = saldos bruto e líquido, projeção de 12 meses, manual, inativo sem projeção, vazio). Com os 5 investimentos reais (só leitura): JSON do código novo e `inv_painel.js` num DOM simulado — 8 KPIs, 2–3 gráficos, linhas de lotes, projeção e movimentações iguais ao JSON, alternância entre as visões, formulário de exclusão com CSRF e confirmação, corrida de cliques, investimento vazio e falta do Chart.js.

Pendências / ressalvas:
- Não visto em navegador real (modal XL, tabelas largas no celular, empilhamento do modal "Registrar rendimento" sobre o painel, reabertura automática depois de uma ação).
- O atalho "Cenários na tela de Projeção" da antiga seção de projeção não foi levado para o modal.

**Publicação das v1.13.6 e v1.13.7 (31/10/2026, ~16:45):** a VM estava na 1.13.5; foram enviados juntos o CSS dos títulos de KPI (v1.13.6) e os arquivos desta versão. Tag de reversão `sistema-financeiro-fin_app:rollback-1.13.5`, build do `fin_app`, `php -l` nos três PHP alterados, troca só do `fin_app` com `--no-deps` (`fin_db` seguiu healthy). Pelo Caddy: login 200, `api_investimento_painel.php` sem sessão 401, `inv_painel.js` 200. Sem alteração de banco. Tela autenticada não vista.

## v1.13.8 — PWA e notificações identificados por aplicativo (build 20261101.1) — 01/11/2026

**Status: validada com ressalvas.**

Arquivos: `sistema/assets/js/app.js`, `sistema/sw.php`, `sistema/manifest.php`, `sistema/assets/icons/notification-badge.png`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Origem: esta versão foi feita e publicada direto na VM (junto com ajustes no ERP, no Instagram Tracker e no Hub) e **não foi commitada na época**; foi recuperada da cópia de implantação e incorporada ao repositório em 03/11/2026, junto da v1.14.0. O relatório completo e original está em `PWA_E_NOTIFICACOES_20261101.md` (cobre os quatro aplicativos).

Comportamento: o service worker e o registro passam a usar a origem completa com porta (`https://servidor.tail074692.ts.net:8453/sistema/`); a notificação mostra "Sistema Financeiro · título", ícone e símbolo monocromático próprios, e o clique só reutiliza janela da mesma origem/escopo, recusando outras portas, domínios, credenciais embutidas e URLs inválidas. O manifesto usa o caminho absoluto. Sem alteração de regra de negócio, de banco ou de assinaturas.

Verificado (segundo o relatório da época): 56 cenários de service worker em sandbox, sintaxe PHP, testes de domínio do Financeiro, Chromium real carregando os workers publicados e eventos push sintéticos; login do Financeiro inspecionado na versão 1.13.8.

Pendências / ressalvas:
- A origem `https://servidor.tail074692.ts.net:8453` está fixa em `app.js`, `sw.php` e `manifest.php`: em outro host ou ambiente local o registro do service worker e as notificações não funcionam. Candidata a configuração.
- Não validado no celular: nome, ícone e canal exibidos pelo Android, entrega FCM e clique físico. Limitação do Android (filtro de links sem porta): desativar "Abrir links compatíveis" em cada PWA.

## v1.14.0 — fatura importada manda nas faturas seguintes (build 20261103.1) — 03/11/2026

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/FaturaImportService.php`, `sistema/servicos/AjusteService.php`, `sistema/importar_fatura.php`, `tools/ci/testes_fatura_import.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (RN-39).

Motivo: o usuário cria "Reajuste de fatura" nos meses seguintes para projetar o gasto do cartão quando o banco não deixa exportar a prévia da fatura aberta. Ao importar a fatura real, esses reajustes e as parcelas que deixaram de existir precisam sair, deixando as faturas futuras como o banco informa.

Verificado (PHP 7.4 em contêiner, SQLite): `tools/ci/testes_fatura_import.php` com os cenários novos — reajustes das faturas seguintes removidos na importação (com contagem e valor), faturas futuras passam a ser só as parcelas, compra estornada/cancelada tem as parcelas projetadas removidas, série em dúvida mantida, importar fatura anterior à série não apaga a projeção, parcela lançada à mão e item comum preservados, reajuste de fatura paga preservado, série já gravada sem "restantes" passa a ter as parcelas que faltam e reler a fatura não duplica; as demais suítes (`testes_dominio`, `testes_projecao`, `testes_p2`, `testes_revisao`, `testes_reajustes_mobills`) e `validar_php.sh` seguem passando.

Pendências / ressalvas:
- Não exercitado em navegador nem com um PDF real/MariaDB: só em teste de domínio. Convém importar uma fatura real de teste e conferir a mensagem final e as faturas seguintes.
- A remoção usa o que a leitura do PDF devolveu: se a leitura falhar em reconhecer a parcela de uma linha, as parcelas projetadas dessa compra saem (a mensagem pós-importação informa a quantidade).
- Só a importação de fatura dispara a limpeza; pagar a fatura não mexe nos reajustes futuros. A tela ainda recusa importar quando nenhum item novo é aprovado, então reler uma fatura sem itens novos não sincroniza as faturas seguintes.

**Publicação da v1.14.0 (03/11/2026, ~09:08):** a VM estava na 1.13.8 (alteração de PWA/notificações que não está neste repositório, só na cópia de implantação); foram copiados para ela apenas `FaturaImportService.php`, `AjusteService.php`, `importar_fatura.php`, `config_versao.php`, a entrada de novidades e as notas de documentação, sem tocar nos arquivos da 1.13.8. Tag de reversão `sistema-financeiro-fin_app:rollback-1.13.8`, `php -l` nos cinco PHP, build do `fin_app` e troca só dele com `--no-deps` (`fin_db` seguiu healthy; Caddy e ERP intactos). `login.php` 200 e `importar_fatura.php` sem sessão 302 direto no contêiner. Sem alteração de banco. Importação real de fatura não exercitada.

## v1.14.1 — projeção: totais do mês atual (build 20261103.2) — 03/11/2026

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/ProjecaoService.php`, `sistema/assets/js/projecao.js`, `sistema/projecao.php`, `tools/ci/testes_projecao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`, `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md` (RN-40).

Causa: a projeção só somava lançamentos pendentes; o salário de novembro (R$ 17.580,25 em dois lançamentos recorrentes) estava efetivado em 01/11 e a fatura de R$ 3.845,37 paga em novembro também ficava fora, então a tabela mostrava receita zero e resultado de −R$ 10.514,54. Com a correção, novembro soma R$ 17.580,25 de receitas, R$ 9.632,07 de faturas (paga + em aberto) e resultado de R$ 3.220,34, que fecha com o saldo de R$ 3.282,90 (saldo inicial do mês + resultado). Números conferidos por consulta de leitura ao banco de produção; a tela não foi vista no navegador.

Verificado: `tools/ci/testes_projecao.php` (novo bloco: totais do mês = realizado + a realizar, realizado discriminado, meses seguintes iguais ao fluxo, saldo não conta o realizado duas vezes), as outras 9 suítes e `validar_php.sh` em PHP 7.4.

Pendências / ressalvas:
- Média de despesas avulsas: incluía o "Ajuste de saldo (saldo inicial zerado)" de R$ 5.781,41 de 26/10 (cerca de R$ 1.927 por mês de despesa projetada). Retirado com autorização do Thiago (RN-41): `sql_sem_reajuste_saldo()` na média e no abatimento do mês atual; teste novo em `testes_projecao.php`. O Reajuste de fatura de R$ 369,90 do período continua na média (não autorizado a alterar).

**Publicação da v1.14.1 (03/11/2026):** a cópia de implantação estava igual ao commit anterior nos cinco arquivos alterados. Tag de reversão `sistema-financeiro-fin_app:rollback-1.14.0`, `php -l`, build do `fin_app` e troca só dele com `--no-deps` (`fin_db`, Caddy e ERP intactos). Contêiner: versão 1.14.1, `login.php` 200, `api_projecao.php` sem sessão 401, `projecao.js` publicado com os totais do mês. Sem alteração de banco. Tela de projeção autenticada não vista.

## Revalidação das fórmulas de investimentos (aplicação, resgate e cálculos gerais) — 03/11/2026 11:01

**Status: validada.** Sem alteração de código (versão 1.14.1 mantida).

Arquivos conferidos: `sistema/servicos/RendaFixaService.php` (`rf_simular`, `rf_consumir`, `rf_liquidar`, `rf_previa_resgate`, `rf_previa_resgate_liquido`, `rf_bruto_do_liquido`, `rf_reajustar`).

Verificado:
- Suítes em PHP 7.4 (`php:7.4-cli`): `testes_investimentos`, `testes_dominio`, `testes_projecao`, `testes_reajustes_mobills`, `testes_p2`, `testes_extrato` — todas passaram.
- Cálculo independente (reimplementado à parte: lotes, PEPS, rendimento diário, IR e IOF, tabela do IOF digitada da legislação), lendo os dados reais em modo leitura dentro do `fin_app` e comparando com o motor nos 5 investimentos (CDB BV 110%, CDB BV 130%, Itaú CDB DI, Nubank Turbo Croma, Nubank Turbo NuCel): saldo bruto, principal e IR+IOF idênticos (diferença 0,0000).
- Tabela de IOF (dias 0 a 35) e faixas de IR (1, 179, 180, 181, 359, 360, 361, 719, 720, 721 e 2000 dias) iguais às do cálculo independente.
- Resgate parcial sobre dois lotes (63 e 10 dias, com IOF): IR 13,8991 e IOF 3,4435, iguais ao cálculo à mão.
- Ida e volta líquido → bruto → líquido em dois investimentos reais, com 25% e 60% do saldo: líquido devolvido igual ao pedido (centavos).
- Soma da carteira: rendimento = bruto − aplicado e líquido = bruto − (IR + IOF) em todas as linhas, com diferença de 1 centavo apenas no Nubank Turbo Croma (arredondamento dos componentes).

Achado (dado, não fórmula): o Itaú CDB DI mostra rendimento de −R$ 226,36 por causa do movimento 220, "Reajuste de saldo" de −R$ 256,38 em 29/10/2026. Sem esse reajuste o rendimento simulado seria +R$ 23,53. O resgate de R$ 244,44 só foi gravado em 31/10 (movimento 223), o que sugere que o banco já refletia a saída quando o reajuste foi feito. Não alterado: depende do saldo real do banco.

Pendências / ressalvas: não foi comparado o saldo do Itaú com o app do banco; a validação cobre o cálculo do sistema, não a exatidão dos movimentos digitados.

## v1.14.2 — loop de recarregamento da tela de Investimentos (build 20261103.3) — 03/11/2026 11:13

**Status: validada com ressalvas.**

Arquivos: `sistema/assets/js/inv_painel.js`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Causa: depois de aplicar, resgatar ou reajustar, a tela volta com `investimentos.php?abrir=ID` e o `inv_painel.js` reabria o painel com `gatilho.click()` no link `<a href="investimentos.php?abrir=ID" data-modal>`. Esse script roda no fim do body, antes do `DOMContentLoaded`, e o handler de `[data-modal]` (com `preventDefault`) do `app.js` só é registrado dentro do `DOMContentLoaded`. Sem o `preventDefault`, o navegador seguia o link e recarregava a mesma URL, em loop. No log de produção havia centenas de `GET investimentos.php?abrir=8` em cerca de 13 segundos, até o Chrome limitar as navegações.

Correção: o painel passa a abrir direto (`modal.classList.add('show')` e `abrir(...)`), sem depender do clique simulado.

Verificado:
- Reprodução em instância local descartável (PHP 7.4, SQLite, usuário de teste criado só para isso): antes da correção, um POST de aplicação gerou mais de 380 recargas de `?abrir=1`; depois, 1 carga, painel aberto, URL limpa e as 2 movimentações listadas.
- `lancamentos.js` usa a mesma ideia com `?novo=1`, mas o gatilho tem `href="#"`: sem risco de loop, não alterado.

Pendências / ressalvas: ainda não publicado no servidor; o fluxo com o navegador e a sessão reais do usuário não foi reproduzido (a reprodução foi na instância local).

## v1.14.3 — coluna de aplicações e resgates na projeção (build 20261103.4) — 03/11/2026 13:42

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/ProjecaoService.php`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `tools/ci/testes_projecao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Motivo: no detalhe mês a mês de novembro, receitas R$ 29.381,23, despesas R$ 3.667,77 e faturas R$ 9.632,07 davam resultado −R$ 9.517,03. O cálculo estava certo (o resultado já descontava as aplicações de hoje no CDB do Itaú, R$ 13.798,42 + R$ 11.800,00 = R$ 25.598,42), mas nenhuma coluna mostrava as aplicações e a linha não fechava a olho. Nenhuma regra de negócio mudou: só passou a ser exibido o valor que já entrava no resultado.

Verificado:
- Conferência com a projeção de produção (leitura): resultado do mês = realizado (−R$ 62,56) + a realizar (−R$ 9.454,47); contas com saldo R$ 0,00 hoje, primeira conta negativa em 04/11.
- `tools/ci/testes_projecao.php` (PHP 7.4): novo bloco com aplicação já feita e agendada; `invest_mes` = −20.300 e resultado do mês = receitas − despesas − faturas + aplicações/resgates; mês sem movimento fica zerado.
- Tela em instância local descartável (PHP 7.4, SQLite, usuário de teste): 11 colunas no cabeçalho e na linha, valor da coluna −R$ 25.598,42, resultado −R$ 14.569,82 batendo com a conta, tooltip do realizado.

Pendências / ressalvas: ainda não publicado no servidor; gráfico não alterado; tela não conferida com a sessão real do usuário.

## v1.14.4 — resultado da projeção sem aplicações e resgates (RN-42) (build 20261103.5) — 03/11/2026 13:48

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/ProjecaoService.php`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `tools/ci/testes_projecao.php`, `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Motivo: pedido do Thiago — o resultado negativo de novembro (−R$ 9.517,03) dava falsa impressão de perda, porque descontava R$ 25.598,42 aplicados em investimento. Interesse é conta corrente + investimentos juntos. Regra anterior e nova em RN-42.

Verificado:
- `tools/ci/testes_projecao.php` (PHP 7.4): resultado do mês = receitas − despesas − faturas mesmo com aplicação feita (20.000) e agendada (300); o fluxo `resultado` que alimenta o saldo continua descontando a aplicação agendada; blocos anteriores (RN-40, RN-41, RN-32) intactos.
- Tela em instância local descartável (PHP 7.4, SQLite, usuário de teste): 10 colunas no cabeçalho e na linha; com receita de R$ 11.800 e aplicação de R$ 25.598,42, o resultado mostra R$ 11.028,60 (11.800,00 − 771,40) e o tooltip informa o valor aplicado; sem erro de JavaScript.
- Dados reais de novembro (leitura): +R$ 16.081,39 esperado = 29.381,23 − 3.667,77 − 9.632,07.

Pendências / ressalvas: ainda não publicado nem conferido com a sessão real do usuário; o resultado não inclui o rendimento dos investimentos (aparece na evolução de Investido e Patrimônio); a coluna "Aplic. / resgates" da v1.14.3 foi removida (o campo `invest_mes` segue na API para o tooltip).

## v1.14.5 — opção e explicação da média de gastos avulsos na projeção (build 20261103.6) — 03/11/2026 13:53

**Status: validada com ressalvas.**

Arquivos: `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `sistema/assets/css/financeiro.css`, `sistema/servicos/ProjecaoService.php`, `tools/ci/testes_projecao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Mudança só de interface; nenhuma regra de negócio nem cálculo foi alterado. O checkbox "Incluir média histórica de gastos avulsos" passou a ser o campo "Média de gastos avulsos" (rótulo em cima, caixa de 38px como os demais filtros), e foi incluída uma faixa com a média mensal atual (despesas e receitas) que abre uma explicação baseada no código de `projetar()` (RN-28, RN-32, RN-41 e RN-25). O serviço devolve `media_meses` (os 3 meses completos considerados).

Verificado:
- `tools/ci/testes_projecao.php` (PHP 7.4): passou, com nova verificação de `media_meses` (3 meses, o último é o mês passado).
- Tela em instância local descartável (PHP 7.4, SQLite, usuário de teste): campo alinhado aos demais, faixa com "despesas R$ 300,00 por mês · receitas R$ 100,00 por mês", meses "ago/26, set/26, out/26", explicação abre e fecha, sem erro de JavaScript.

Pendências / ressalvas: não publicado ainda; conferido só na largura de ~800 px da instância local (o filtro quebra em linhas pelo CSS existente); não visto com a sessão real do usuário.

## v1.14.6 — rendimento esperado por mês na projeção (RN-43) (build 20261103.7) — 03/11/2026 13:56

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/ProjecaoService.php`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `tools/ci/testes_projecao.php`, `sistema/documentacao/REQUISITOS_E_REGRAS_DE_NEGOCIO.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Este pacote inclui também a v1.14.5 (campo e explicação da média de gastos avulsos), ainda não publicada quando esta foi feita.

Verificado:
- `tools/ci/testes_projecao.php` (PHP 7.4): novo bloco RN-43 com CDB a 100% do CDI e aplicação agendada de R$ 10.000 no dia 1 do mês seguinte; o rendimento do mês e do mês seguinte batem com a fórmula calculada à parte (dias úteis x CDI diário projetado), o mês anterior à aplicação fica zerado, o resgate agendado reduz o rendimento seguinte sem virar rendimento negativo. Blocos anteriores intactos; domínio, investimentos e lint também passaram.
- Dados reais de produção (leitura, código novo em cópia temporária dentro do `fin_app`, nada gravado): rendimento de R$ 1.039,58 em nov/26 a R$ 2.259,84 em out/27, coerente com cerca de R$ 106 mil a 13,65% a.a. Conferência de fechamento: investido no fim − investido hoje (R$ 99.442,31) = rendimentos + aportes futuros (R$ 99.374,11); a diferença de R$ 68,20 é o reajuste de −R$ 68,23 do Itaú feito hoje, que fica dentro do rendimento de novembro (RN-37).
- Tela em instância local descartável (PHP 7.4, SQLite, usuário de teste): cabeçalho e linhas com 11 colunas, coluna Rendimento entre Resultado e Investido na sobra, sem erro de JavaScript (o investimento de teste é manual, então mostra "—").

Pendências / ressalvas: rendimento é bruto (sem IR/IOF); o rendimento de novembro inclui o reajuste de −R$ 68,23 do Itaú; não visto com a sessão real do usuário; ainda não publicado.

