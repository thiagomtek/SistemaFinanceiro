# Validações de funcionalidades

Registro das validações recentes (`v1.15.0` em diante). O histórico anterior foi arquivado por versão preservando integralmente todas as entradas:

| Arquivo | Faixa de versões | Entradas |
|---|---|---|
| [VALIDACOES_v1.0_a_v1.12.md](validacoes_historico/VALIDACOES_v1.0_a_v1.12.md) | `v1.0.0` a `v1.12.1` (26/10/2026 a 29/10/2026) | 28 |
| [VALIDACOES_v1.13_a_v1.14.md](validacoes_historico/VALIDACOES_v1.13_a_v1.14.md) | `v1.13.0` a `v1.14.6` (29/10/2026 a 03/11/2026) | 19 |

---

## v1.18.46 — Fatura: compras parceladas parecidas não se misturam (build 20261218.05) — 18/12/2026 08:22

Status: **parcialmente validada**.

- **Publicado em produção em 18/12/2026 08:51** (autorizado pelo usuário): dump `backups/financeiro_antes_v1_18_46_20261218_085045.sql` (sem alteração de banco), imagem anterior marcada como `rollback-1.18.45`, só o `fin_app` reconstruído e recriado (`fin_db` intacto). Contêiner `Up`, login HTTP 200, raiz 302 e código novo (`fatura_diferenca_esperada`) presente na imagem. Reimportação do PDF Itaú **ainda não feita** (a fazer pelo usuário na tela).
- Problema do usuário: fatura Itaú Black Personalite (importação 18, 18/12/2026) com R$ 208,20 a menos de jan/27 a nov/27 e um "Reajuste de fatura" de 208,20 em dez/26. Causa (consulta somente leitura em produção): três compras "SAMSUNG NO ITA" de 208,20 em 21x (12/12 na parcela 11/21, 13/12 na 11/21 e 15/01 na 10/21) caíram em séries misturadas; a 10/21 de 15/01 foi dada como "já lançada" por haver a parcela 10 de outra compra na fatura de nov/26, e nenhuma de suas parcelas foi gravada.
- Regra autorizada pelo usuário em 18/12/2026 ("Sim, implementar"): (1) a série de parcelas inclui dia/mês da compra; (2) "já lançada" só vale se a parcela estiver na fatura de destino; (3) aviso na revisão e no resultado quando os itens gravados não fecham com o total do arquivo (o Reajuste de fatura continua sendo criado se o usuário marcar o ajuste).
- Código: `fatura_series`, `fatura_marcar_existentes` e `fatura_parcela_candidatas` em `FaturaImportService.php` (novo parâmetro `$ym`; nova `fatura_diferenca_esperada`); `importar_fatura.php` passa a fatura de destino e mostra os avisos.
- Testes (Docker `php:7.4-cli`): `testes_fatura_import.php` (novo caso Samsung 11/21, 11/21 e 10/21: a 10/21 é gravada, 11 parcelas projetadas, fatura de dez/26 fecha em 624,60 sem reajuste), `testes_extrato.php`, `testes_dominio.php`, `testes_http.php`, `testes_seguranca.php`, `testes_reajustes_mobills.php`, `testes_projecao.php`, `testes_p2.php`, `testes_revisao.php` e sintaxe PHP passam.
- **Não verificado:** reimportação real do PDF Itaú na tela; efeito em séries antigas já gravadas com o agrupamento anterior (grupos sem dia/mês continuam válidos para parcelas já lançadas, mas a reimportação delas depende do nome); correção dos dados de produção.

---

## v1.18.45 — Itens por página: padrão 100 (build 20261218.04) — 18/12/2026 08:09

Status: **parcialmente validada**.

- **Publicado em produção em 18/12/2026 08:10** (autorizado pelo usuário): dump `backups/financeiro_antes_v1_18_45_20261218_080943.sql` (sem alteração de banco), imagem anterior marcada como `rollback-1.18.44`, só o `fin_app` reconstruído e recriado (`fin_db` intacto). Contêiner `Up`, login HTTP 200, raiz 302 e padrão `100` presente na imagem. Telas **não abertas** logado em produção.
- Pedido do usuário em 18/12/2026 (padrão de interface, sem regra de negócio): `lancamentos.php` (`$_GET['pp']` ausente ou inválido agora vira `100`), `app.js` (`aplicarTabelaInterativa`, padrão `100`) e `data-pp-inicial="100"` em `cartoes.php`, `categorias.php` e `investimentos.php`. As opções (10, 20, 25, 50, 100, Todos) não mudaram, e a escolha do usuário na URL continua valendo.
- Navegador (Docker `php:7.4-cli` + SQLite descartável, 120 lançamentos de demonstração): `lancamentos.php` abre com "100" selecionado e "Mostrando 1–100 de 120".
- Testes (Docker `php:7.4-cli`): `testes_http.php`, `testes_dominio.php` e sintaxe PHP passam; `node --check` em `app.js` OK.
- **Não verificado:** tabelas interativas de categorias, cartões e investimentos com dados (o banco de demonstração não tinha linhas); impacto no tempo de carga com 100 linhas em celular.

---

## v1.18.44 — Leitura por IA escolhe o modelo que responde ao "oi" (build 20261218.03) — 18/12/2026 07:57

Status: **parcialmente validada**.

- **Publicado em produção em 18/12/2026 08:04** (autorizado pelo usuário): dump `backups/financeiro_antes_v1_18_44_20261218_080304.sql` (sem alteração de banco), imagem anterior marcada como `rollback-1.18.43`, só o `fin_app` reconstruído e recriado (`fin_db` intacto). Contêiner `Up`, login HTTP 200, raiz 302 e código novo (`ia_ping_modelos`) presente na imagem. Leitura de extrato real **não exercitada** após a publicação.
- Motivo: em 18/12/2026 o `gemini-3.5-flash` não respondia (0 bytes, mesmo a um pedido trivial) e o `gemini-flash-latest` dava 503, então cada leitura gastava o tempo desses dois antes de chegar nos modelos `lite`.
- Teste dos modelos (contêiner de produção, chave real, **PDF sintético** de 12 linhas sem dados reais, prompt e esquema reais): `gemini-flash-lite-latest` e `gemini-3.1-flash-lite` leram 12/12 linhas certas em ~3 s; `gemini-3.5-flash` e `gemini-3.5-flash-lite` responderam ao "oi" mas deram 503 com o PDF; `gemini-3-flash-preview` levou 138 s para dar 503; `gemini-3.6/3.7/3.8-flash` não responderam ao "oi" em 12 s; `gemini-2.5-flash` deu 404. Ou seja, o "oi" sozinho não garante a leitura, por isso a cadeia de fallback continua.
- Mudança: `ia_modelos_saudaveis` envia "oi" a todos os modelos em paralelo (`curl_multi`, 8 s) e guarda o resultado 120 s em arquivo temporário do servidor (sem dado do usuário); `ia_ordenar_modelos` põe os que responderam primeiro e os demais no fim; `ia_modelo_marcar_falha` tira da lista o modelo que falhar de verdade (sem resposta, 429, 500 ou 503). Tempos: 90 s por tentativa e 150 s no total (antes 120/180). Entrou `gemini-3.1-flash-lite` como reserva; 3.6/3.7/3.8 ficaram de fora.
- Validação real: `ia_modelos_saudaveis` rodado no contêiner de produção (sem publicar): 1º ping 8,0 s com `3.5-flash-lite`, `flash-lite-latest` e `3.1-flash-lite` saudáveis; 2ª chamada 0 s (cache); ordem final `lite` primeiro, `3.5-flash` e `flash-latest` no fim.
- Testes (Docker `php:7.4-cli`): `testes_extrato.php` com os casos de ordem, disjuntor, cache e limites passa; sintaxe PHP OK.
- **Atenção:** enquanto os modelos grandes estiverem fora, a leitura usa os `lite`, que são mais rápidos mas podem errar mais em PDFs complexos; a autoconferência de saldo continua avisando divergências. **Não verificado:** leitura de um extrato real com os `lite` (só PDF sintético simples) e o custo/limite de uso dos "oi" extras na cota do Gemini.

---

## v1.18.43 — Botão Novidades no rodapé e teto de tempo na leitura por IA (build 20261218.02) — 18/12/2026 07:33

Status: **parcialmente validada**.

- **Publicado em produção em 18/12/2026 07:43** (autorizado pelo usuário): dump `backups/financeiro_antes_v1_18_43_20261218_074219.sql` (sem alteração de banco), imagem anterior marcada como `rollback-1.18.42`, só o `fin_app` reconstruído e recriado (`fin_db` intacto). Contêiner `Up`, login HTTP 200, raiz 302 e código novo (`btn-novidades`, `ia_limites_tentativa`) presente na imagem. Botão e leitura por IA **não exercitados** logado em produção.
- Botão Novidades (pedido pelo usuário em 18/12/2026; nunca existiu antes, o catálogo `config_novidades.php` não era lido por nenhuma tela): `pagina_fim` mostra o botão no rodapé e `novidades_modal_html()` monta a janela `fin-modal` com as 8 versões mais recentes (a mais nova aberta, textos escapados, ícone só se casar com `fa-*`). O ponto de "novo" usa `localStorage` por versão (`app.js`). Estilos só com tokens em `admin_layout.css`.
- Navegador (Docker `php:7.4-cli` + SQLite descartável, tema escuro automático): botão visível no rodapé com o ponto; clique abre a janela com `role="dialog"`, a v1.18.43 aberta e as demais recolhidas; ponto some após o clique e não volta ao recarregar; Esc fecha. `testes_http.php` confere botão, janela e versão atual no HTML; `validar_cores_css.sh`, `validar_tema_escuro.py`, `validar_acessibilidade.py` e `testes_ci_gates.sh` passam; `node --check` em `app.js` OK.
- Causa do travamento (por leitura do código; não reproduzida com a IA real): `ia_gemini_json` tentava até 4 modelos x 2 tentativas, cada uma com até 120 s, sem limite total (até ~12 min por arquivo, 12 arquivos por envio). Além disso, `ia_mesma_transacao` roda ao desenhar a tela de revisão com a sessão travada; se a IA falhava, nada era guardado e cada clique repetia a espera, bloqueando as outras abas do usuário.
- Correção: orçamento total de 180 s por consulta (`ia_limites_tentativa`; a requisição restante usa só o tempo que sobra), 25 s para a comparação "mesma transação" com pausa de 5 min após falha (guardada na sessão) e teto de 240 s no envio de extratos (arquivos ainda não iniciados voltam como falha, com aviso).
- Testes (Docker `php:7.4-cli`): todas as suítes `tools/ci/testes_*.php` passam, incluindo os novos casos de limites em `testes_extrato.php`; sintaxe PHP OK.
- **Não verificado:** comportamento com a IA real lenta ou fora do ar; se 180 s bastam para PDFs grandes (um PDF que antes levava mais de 3 min agora falha com aviso); o botão de novidades no tema claro, no celular e com leitor de tela; foco devolvido ao botão ao fechar a janela (o código de modais atual não faz isso).

---

## v1.18.42 — Extrato sem linhas duplicadas e fatura de cartão reconhecida por boleto (build 20261218.01) — 18/12/2026 07:23

Status: **parcialmente validada**.

- **Publicado em produção em 18/12/2026 07:28** (autorizado pelo usuário): dump `backups/financeiro_antes_v1_18_42_20261218_072752.sql` (sem alteração de banco), imagem anterior marcada como `rollback-1.18.41`, só o `fin_app` reconstruído e recriado (`fin_db` intacto). Contêiner `Up`, login HTTP 200, raiz 302 e código novo presente na imagem. Fluxo real de importação de extrato **não exercitado** em produção.
- Causa: ao revisar vários arquivos, `extrato_montar_interno` numerava as ocorrências de cada linha **por arquivo**; o mesmo extrato enviado duas vezes (ou dois extratos com períodos sobrepostos) gerava linhas em dobro. Pela contagem do PDF informado (35 movimentações) e da listagem colada (~70 linhas, cada uma duas vezes, a cópia do 1º arquivo antes da do 2º), o padrão é de duas leituras do mesmo extrato; **não confirmado** com a tela "Extratos lidos" do caso real.
- Correção: linhas com o mesmo hash (destino, data, descrição normalizada, valor e ocorrência) vindas de outro arquivo da seleção são unificadas; `extrato_montar` devolve a contagem em `$repetidas` e a revisão exibe o aviso. Movimentações idênticas dentro do mesmo arquivo seguem como linhas distintas.
- Pagamento de fatura por boleto (autorizado pelo usuário em 18/12/2026): em `extrato_sugerir_acao`, saída classificada como despesa/transferência cujo texto cita fatura, cartão ou emissor de cartão (`extrato_texto_emissor_cartao`) e cujo valor é igual ao total de uma fatura em aberto sugere `fatura` (reaproveita `extrato_casar_fatura`); o usuário pode trocar a ação. A instrução da IA também passou a citar boleto a emissor de cartão como `pagamento_fatura`. Valor igual sem emissor no texto, ou emissor com valor diferente, continua despesa.
- Testes (Docker `php:7.4-cli`): `tools/ci/testes_extrato.php` (novos casos de fatura: boleto "BANCO BRADESCARD" de 490,74 sugere a fatura Amazon; "Cardoso" não conta como emissor; mesmo valor sem emissor e emissor com outro valor seguem como despesa; casos de duplicidade: mesmo extrato duas vezes = 3 linhas e 3 repetidas; ocorrência extra em período sobreposto mantida; destinos diferentes não unificados) passa inteiro; sintaxe PHP OK.
- **Não verificado:** reenvio do PDF real em navegador; sugestão de fatura com a IA real (só o mock foi usado) e com faturas de cartões diferentes de mesmo valor; se a duplicação veio de uma única leitura em que a IA repetiu a lista (a diferença de saldo do aviso por arquivo denunciaria); nova leitura não determinística da IA com descrição diferente entre as duas cópias (mantém as linhas separadas).

---

## v1.18.41 — Decisões da mesa sobre o tema escuro (build 20261213.01) — 13/12/2026 16:52

Status: **parcialmente validada**.

- **Publicado em produção em 14/12/2026** (autorizado pelo usuário): backup do banco, coluna `usuarios.tema` criada, imagem anterior marcada como `rollback-1.18.31`, só o `fin_app` reconstruído e trocado. Login 200 (local e HTTPS), `api_tema.php` sem sessão 401, `servicos/` 403, versão 1.18.41 no contêiner, sem erro PHP no log. Não testado em produção com sessão autenticada.
- Navegador (servidor `php:7.4-cli` + SQLite descartável, tema escuro): cores de conta `#1e293b` e `#166534` exibidas como `rgb(76, 104, 150)` e `rgb(26, 118, 61)` (ícone e borda); botão secundário `#334155` com texto `#e2e8f0`; escolha pendente (`finTemaPendente`) aplicada e reenviada, ficando limpa; foco por Tab com contorno de 2px `#7dd3fc` em Contas; `aria-sort` alterna com clique e Enter (tabela de teste injetada).
- 13 telas abertas sem erro PHP visível; o único controle sem nome acessível era o campo de arquivo de `importar_extrato.php`, corrigido.
- Gates (`validar_cores_css.sh`, `validar_tema_escuro.py`, `validar_acessibilidade.py`, `testes_cores_tema.js`, `testes_ci_gates.sh`, sintaxe, domínio e HTTP) passam.
- **Não verificado:** borda do modal com modal aberto, cores das contas no dashboard, leitor de tela, impressão, `forced-colors`, rede lenta. Erro de console do registro do service worker segue sem investigação.

---

## v1.18.40 — Correções da revisão de código do tema escuro (build 20261212.01) — 12/12/2026 19:05

Status: **parcialmente validada** (testes automatizados e gates; sem verificação em navegador real).

- Preferência pendente: `tema.js` grava `finTemaPendente` até o servidor confirmar; o script do `<head>` autenticado usa a escolha pendente em vez de sobrescrever o `localStorage`, e `reenviarPendente()` tenta de novo ao abrir a tela. Toast de sucesso só após a resposta ok (imediato apenas nas telas públicas); 401/419 têm aviso próprio. **Não verificado em navegador**: o fluxo de falha de rede com a página real.
- `TemaService`: `tema_coluna_ausente()` separa coluna inexistente (503) de outra falha do banco (500, com `error_log`) e sem sessão (401); `api_tema.php` devolve o código da exceção. Teste de domínio confere o 503 sem a coluna; `testes_dominio.php` e `testes_http.php` passam.
- `offline.html` ganhou variáveis do tema claro; `.fa-spin` continua girando (2,5 s) com `prefers-reduced-motion`.
- Gates: `validar_cores_css.sh` agora recusa `color-mix()` e nomes de cor (`white`, `black`, `red` etc.); `validar_acessibilidade.py` examina qualquer `<a>`/`<button>` só de ícone e achou um link real (anexo em `lancamentos.php`), corrigido com `aria-label`. `testes_ci_gates.sh`, `validar_php.sh`, `testes_cores_tema.js` (28/28) e `validar_tema_escuro.py` passam.
- Fora desta correção (registrado): cores inline de tipo de conta em `index.php` e nos ícones de menu seguem fixas.

---

## v1.18.39 — Resíduos da auditoria v1.0.0: avisos vazios e login (Épico 7, história 7.8) (build 20261211.08) — 11/12/2026 17:41

Status: **parcialmente validada** (validação estática e testes automatizados; sem verificação visual/teclado, ver abaixo).

- Dicas de senha (`login.php` no primeiro acesso, `cadastro.php`) e bloqueio de duplo envio com restauração no `pageshow`: **já presentes** desde histórias anteriores; conferidos por leitura, sem alteração.
- `.notif-vazio` em `app.js`: substituído por `.erp-empty-state` (vazio e falha ao carregar). O "Carregando…" de `LayoutService.php` segue com `.notif-vazio` (estado de carga, não vazio).
- Login: nome/e-mail digitados são repopulados após erro (a senha nunca).
- Código morto de `cartoes.php` (`$visiveis`) já inexistente; backdrop com `ERP.confirm` já protegido em `app.js` (`.modal.erp-modal.in/.show`).
- U-6 e U-7: reportados ao usuário, nada alterado.
- **Não verificado:** varredura por teclado das telas pendentes, `aria-sort` com dados reais e teste manual de rede lenta (servidor local descartável negado pelo ambiente).
- Executado: `validar_php.sh`, `validar_js_embutido.sh`, `validar_cores_css.sh`, `validar_tema_escuro.py`, `validar_acessibilidade.py`, `testes_cores_tema.js`, `testes_dominio/seguranca/http/usuarios.php`: todos OK.

## v1.18.38 — Acessibilidade WCAG 2.x AA: foco, movimento, contraste forçado e ARIA (Épico 7, história 7.7) (build 20261211.07) — 11/12/2026 17:40

**Status: parcialmente validada** (automatizado e conferência por teclado/estilo computado verdes; sem leitor de tela real e sem emulação nativa de `prefers-reduced-motion`/`forced-colors`).

Arquivos: `sistema/assets/css/{admin_layout,erp_design_system,financeiro}.css`, `sistema/assets/js/{app,erp_dialogs,tema,lancamentos}.js`, PHP com botões só de ícone (`cartoes`, `categorias`, `contas`, `fatura`, `importar_extrato`, `index`, `investimentos`, `lancamentos`, `usuarios`), `tools/ci/validar_acessibilidade.py` (novo), `tools/ci/testes_ci_gates.sh`, `.github/workflows/ci.yml`, `PADROES_INTERFACE.md`.

Achados da auditoria (antes → depois):
- A-1 (`outline: none/0`): 9 regras (3 em `admin_layout.css`, 6 em `erp_design_system.css`) → 0 sem substituto. Decisão por regra: `.close` modal, `.erp-btn-acao`/`.cli-btn-acao`, `.erp-filter-pill`/`.cli-filtro-btn` e `.sidebar-toggle-btn:focus`: linha removida (anel global `:focus-visible` assume); `.form-control` e `textarea` base de `admin_layout.css`: linha removida; `.erp-input:focus`, `.fin-modal .form-control:focus`, `.erp-select-limite:focus`/paginação e `input[type=search]:focus`: trocada por `outline: 2px solid var(--focus-ring)` (offset 1px), mantendo borda e sombra. `:focus-visible` global passou de só `financeiro.css` (com `--blue-600`) para `admin_layout.css` + `financeiro.css` com `--focus-ring`.
- A-2 (`prefers-reduced-motion`): 1 de 3 folhas → 3 de 3. Troca de tema anima só `background-color`/`color` por 150ms (classe `tema-transicao` posta por `tema.js` por 200ms; não é posta com movimento reduzido).
- A-3 (ARIA): `aria-` em PHP 10 → mais menu do usuário e sino (`aria-haspopup`, `aria-expanded`, `aria-controls`, Esc devolve o foco, via `app.js`), `ERP.modal` com `aria-modal`, `aria-labelledby` e foco devolvido; `aria-sort`, `role="dialog"` e o seletor de tema já existiam (histórias anteriores) e foram só conferidos.
- A-4 (botões só de ícone): 28 sem `aria-label` estático → 0 (gate); acrescentados também os links de mês anterior/próximo de `lancamentos.php`, `fatura.php` e `index.php`.
- A-5 (`forced-colors`): 0 → 3 folhas (foco e campos com `Highlight`, bordas `ButtonText` nos botões sem borda).

Verificado:
- `python3 tools/ci/validar_acessibilidade.py` passa e `testes_ci_gates.sh` cobre positivos e negativos (outline sem substituto, botão sem `aria-label`, par de contraste abaixo da meta falhando nomeando "anel de foco sobre superficie"); `validar_tema_escuro.py` e o gate novo entraram no `ci.yml`.
- Navegador (painel do navegador, SQLite descartável em `php:7.4-cli`, usuário de teste, teclado real): `login.php`, `index.php`, `lancamentos.php` e o modal "Novo lançamento" nos dois temas: anel `solid 2px` `rgb(37,99,235)` no claro e `rgb(125,211,252)` no escuro (estilo computado, com transições desligadas porque o painel em segundo plano congela transições); contraste do anel ≥ 3,45:1 (menor: sidebar escura no claro), 11,2:1 no escuro. Modal: `role="dialog"`, `aria-modal="true"`, `aria-labelledby`, Esc fecha e devolve o foco ao botão "Novo lançamento". Seletor de tema: Enter abre, seta navega, Esc fecha e devolve o foco, `aria-label="Tema: …"`. Menu do usuário: `aria-expanded` alterna, Esc fecha. Troca de tema: classe `tema-transicao` presente e removida em ~200ms.
- Movimento reduzido: o conteúdo das três regras `@media (prefers-reduced-motion: reduce)` aplicado sem a mídia zera a transição do `.btn` (`0.2s` → `0s/none`); o painel do navegador não tem emulação da preferência.
- E07-REQ-20: `validar_php.sh`, `validar_js_embutido.sh`, `validar_cores_css.sh`, `validar_tema_escuro.py`, `testes_cores_tema.js`, `testes_ci_gates.sh`, `testes_dominio.php`, `testes_seguranca.php` e `testes_http.php`: 0 falhas.

Pendências:
- Sem leitor de tela real; a árvore de acessibilidade do navegador mostrou nomes, `dialog`, `menu`/`menuitemradio` e links de mês nomeados.
- `forced-colors` e `prefers-reduced-motion` não foram emulados no navegador (só presença e efeito das regras); sem impressão/PDF.
- Tabelas ordenáveis (`aria-sort`) conferidas por código (`app.js`); o banco de teste estava vazio, sem cabeçalhos renderizados.
- O gate é textual: não vê botões de ícone montados fora de uma tag única nem confere o nome acessível calculado.
- Telas não percorridas por teclado: `projecao`, `cenario`, `investimentos`, `cartoes`, `fatura`, `importar_extrato`, `usuarios`, `cadastro`.
- A comparação do claro resolvido (`--base-claro`) contra a história 6 acusa só as 4/3/3 regras novas (foco, movimento, contraste forçado); a ausência de mudança visual além do anel não foi provada por captura de tela.

## v1.18.37 — Gráficos e cores de categoria legíveis nos dois temas (Épico 7, história 7.6) (build 20261211.06) — 11/12/2026 17:28

**Status: parcialmente validada** (automatizado verde; conferência no navegador numa página de teste com os scripts reais, não nas telas PHP autenticadas).

Arquivos: `sistema/assets/js/tema_cores.js` (novo), `sistema/assets/js/tema.js`, `sistema/assets/js/dashboard.js`, `sistema/assets/js/projecao.js`, `sistema/assets/js/inv_painel.js`, `sistema/assets/css/admin_layout.css`, `sistema/servicos/LayoutService.php`, `sistema/categorias.php`, `sistema/lancamentos.php`, `sistema/fatura.php`, `tools/ci/testes_cores_tema.js` (novo), `tools/ci/validar_tema_escuro.py`, `.github/workflows/ci.yml`, `sistema/documentacao/PADROES_INTERFACE.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- E07-REQ-15 (algoritmo): `node tools/ci/testes_cores_tema.js` = 28/28 casos: cor já legível permanece (`#94a3b8`, `#16a34a`, `#f87171`, `#ffffff`, `#fbbf24`); cores escuras (`#1e293b`, `#0f172a`, `#000000`, `#1e3a8a`, `#450a0a`, `#064e3b`...) sobem até ≥ 3:1 sobre `#111a2c`; matiz (< 4°) e saturação (< 0,06) preservados; sobe o mínimo (passo de 1%); valor inválido volta intacto; a entrada não é alterada. `#1e293b` vira `#4c6896` no escuro.
- E07-REQ-14 (sem hex): o mesmo teste varre `dashboard.js`, `projecao.js` e `inv_painel.js` e não acha `#hex`, `rgb()` nem `hsl()`.
- E07-REQ-14 (navegador, painel do navegador, página de teste com CSS e scripts reais, dados simulados): 10 gráficos (dashboard 4: receitas × despesas, rosca de despesas, rosca de receitas, patrimônio; projeção 3: saldo, fluxo, investido; painel de investimento 3: saldo, rendimento, composição). Clique em Escuro: séries trocam para `#34d399`/`#f87171`/`#fbbf24`/`#60a5fa`, texto `#cbd5e1`, grade `#223049`, fatia `#1e293b` vira `#4c6896` e a bolinha `rgb(76, 104, 150)`; clique em Claro: voltam os valores anteriores (`#16a34a`, `#dc2626`, texto `#475569`, grade `#f1f5f9`, bolinha `rgb(30, 41, 59)`). Automático acompanhou a emulação de `prefers-color-scheme` (escuro para claro) sem recarregar.
- E07-REQ-11 (contraste): `validar_tema_escuro.py` passou a conferir as séries `--grafico-*` sobre `--surface` (≥ 3:1; menor valor 6,28 no escuro).
- E07-REQ-20: `validar_php.sh`, `validar_js_embutido.sh`, `validar_cores_css.sh`, `validar_tema_escuro.py`, `testes_ci_gates.sh`, `testes_dominio.php`, `testes_seguranca.php` e `testes_http.php`: todos com 0 falhas.

Pendências:
- Não conferido nas telas PHP reais autenticadas (`index.php`, `projecao.php`, `investimentos.php`), nem com `categorias.cor` real no banco; a prova de que o banco não muda é por construção (nenhum código novo escreve em `categorias`; o ajuste só altera o estilo exibido). Salvar categoria com o escuro ativo não foi exercitado no navegador.
- Marcadores de categoria renderizados só no servidor: `categorias.php`, `lancamentos.php` e `fatura.php` (bolinhas). Não há outro marcador de categoria no código.
- Foco, movimento e ARIA seguem para a história 7.7.

## v1.18.36 — Tema escuro nos modais, badges, estados e botões; impressão sempre clara (Épico 7, história 7.5) (build 20261211.05) — 11/12/2026 17:21

**Status: parcialmente validada** (automatizado verde e conferência no navegador em 11 telas; falta a impressão real, as telas de fatura, importação de fatura e modelo, o erro 500 real e a captura lado a lado do claro de todas as telas).

Arquivos: `sistema/assets/css/admin_layout.css`, `sistema/assets/css/erp_design_system.css`, `sistema/assets/css/financeiro.css`, `sistema/assets/js/erp_dialogs.js`, `tools/ci/validar_tema_escuro.py`, `sistema/documentacao/PADROES_INTERFACE.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- E07-REQ-11 / E07-REQ-13 (contraste): `python3 tools/ci/validar_tema_escuro.py --base-claro <folhas de 7002d0a>` calcula 44 pares com os tokens lidos do CSS, todos acima da meta. Badges (pares `badge-*-dark` de `DESIGN.md`, valores exatos): sucesso `#6ee7b7` sobre `#0f3d2e` = 7,98; perigo `#fca5a5` sobre `#4a1d24` = 7,41; alerta `#fcd34d` sobre `#4a3410` = 8,14; neutro `#cbd5e1` sobre `#273449` = 8,45; info `#7dd3fc` sobre `#0c3a57` = 7,16. Modal: título sobre cabeçalho = 17,89, ícone = 8,74 (meta 3,0), texto sobre corpo = 14,10, atenuado sobre rodapé = 6,96. Estado vazio: texto = 6,78, ícone sobre disco `#273449` = 4,89, título = 14,10. Alertas de erro/aviso/sucesso/info = 8,94 / 10,58 / 9,94 / 8,93. Marca `.faixa-atual` `#f8fafc` sobre trilha = 11,99 e sobre faixa de referência = 6,48 (meta 3,0; antes `#334155` sobre `#273449`, ilegível). Nenhum par ficou abaixo da meta; nenhum token de `DESIGN.md` mudou (35 conferidos).
- E07-REQ-10 / INV-5 (claro idêntico): o mesmo script resolve `var()` e compara regra a regra contra `HEAD` anterior (`7002d0a`): `admin_layout.css` 247 regras, `erp_design_system.css` 219 e `financeiro.css` 277, todas com 0 diferenças (a regra `.btn:disabled` e o `opacity` do campo desabilitado valem `1` no claro e não contam).
- E07-REQ-11 (navegador, Docker `php:7.4-cli` + SQLite local, `prefers-color-scheme: dark`): estilos computados do modal de lançamento = véu `rgba(2, 6, 23, 0.7)`, cabeçalho `#0b1220`, corpo `#111a2c`, rodapé `#0f172a`, título `#f8fafc`; diálogo `ERP.confirm` legível (texto `#e2e8f0`); badges da tela de usuários com `rgb(15, 61, 46)`/`rgb(110, 231, 183)` (sucesso), `rgb(74, 29, 36)`/`rgb(252, 165, 165)` (perigo) e `rgb(12, 58, 87)`/`rgb(125, 211, 252)` (info); estado vazio com ícone, disco e texto (cartões, usuário leitor); `.modo-leitura` com o aviso "somente visualizar"; campo e botão `:disabled` visivelmente mais fracos que os normais; alerta `alert-danger`, botão em carregamento e badges alerta/neutro legíveis; marca `.faixa-atual` clara sobre a trilha. Auditoria de contraste por script no navegador (texto efetivo contra o fundo efetivo, limite 4,5): 0 falhas em dashboard, lançamentos, cartões, categorias, usuários, contas, investimentos, projeção, cenário, perfil e importar extrato.
- E07-REQ-12 (impressão): o `@media print` repete os 155 tokens do claro (o validador confere a identidade com o `:root`). No navegador, aplicando o conteúdo do bloco fora do `@media`, `data-tema="escuro"` e Automático com o sistema no escuro passam de `#0b1220`/`dark` para `#f1f5f9`/`light` (corpo `rgb(241, 245, 249)`, texto `rgb(51, 65, 85)`).
- E07-REQ-20: `validar_php.sh` (`Sintaxe PHP OK.`), `validar_js_embutido.sh` (`JS embutido OK`), `validar_cores_css.sh` (OK), `testes_ci_gates.sh`, `testes_dominio.php`, `testes_seguranca.php` e `testes_http.php` (`TUDO OK`): todos com 0 falhas. `node --check` em `erp_dialogs.js` sem erros; o arquivo não tem mais literal de cor.

Pendências:
- Não foi feita impressão real (pré-visualização do navegador ou PDF); a evidência é o cálculo do bloco aplicado fora do `@media print`. Não há PDFs gerados pelo servidor neste sistema para conferir.
- Não conferidas visualmente: `fatura.php`, `importar_fatura.php`, `modelo.php`, `login.php` e `cadastro.php`; erro 500 real (só o `alert-danger` injetado) e o estado de carregamento das telas de projeção e cenário (só o botão em carregamento).
- Capturas lado a lado do claro só de cartões e lançamentos; o restante do claro é por equivalência de CSS.
- Gráficos e cores de categoria seguem para a história 7.6; foco, movimento e ARIA para a 7.7.

## v1.18.35 — Tema escuro na base: layout, navegação, cartões, tabelas, campos e botões (Épico 7, história 7.4) (build 20261211.04) — 11/12/2026 17:12

**Status: parcialmente validada** (automatizado e conferência no navegador verdes para a base; modais, estados, badges, módulos de `financeiro.css` e gráficos ficam para as histórias 7.5 e 7.6).

Arquivos: `sistema/assets/css/admin_layout.css`, `sistema/assets/css/erp_design_system.css`, `tools/ci/validar_cores_css.sh`, `tools/ci/validar_tema_escuro.py`, `sistema/documentacao/PADROES_INTERFACE.md`.

Verificado:
- E07-REQ-10 (valores): `python3 tools/ci/validar_tema_escuro.py --base-claro <folhas>` confere 25 tokens de `DESIGN.md#colors` com o hex exato, a paridade dos 131 tokens entre `:root[data-tema="escuro"]` e `@media (prefers-color-scheme: dark)` e o contraste WCAG 2.x dos pares da base: texto `#e2e8f0` sobre `#111a2c` = 14,10; atenuado sobre elevada = 6,05; primário sobre superfície = 8,12; link sobre elevada = 6,10; sucesso/alerta/perigo/cartão sobre elevada = 8,07 / 9,29 / 5,61 / 5,87; botão primário `#0b1220` sobre `#38bdf8` = 8,74; borda de campo = 3,65 (meta 3,0); foco = 10,43; badges 7,16 a 8,14. Todos acima da meta.
- E07-REQ-10 (claro idêntico): o mesmo script resolve `var()` e compara regra a regra as três folhas contra a história 2 (`0c53c45`; `financeiro.css` contra `HEAD`, pois a história 3 só acrescentou regras do seletor): `admin_layout.css` 248 regras, `erp_design_system.css` 219 e `financeiro.css` 277, todas com 0 diferenças.
- E07-REQ-10 (navegador, Docker `php:7.4-cli` + SQLite local, painel do navegador com `prefers-color-scheme: dark`): dashboard, usuários e lançamentos em Automático ficam escuros; estilos computados: corpo `#0b1220`, navbar e KPI `#111a2c`, sidebar `#0b1220`, borda de cartão `#334155`, campo `#0f172a` com borda `#64748b`, botão primário `#38bdf8` com texto `#0b1220`, sombras transparentes, `color-scheme: dark`. Sem o atributo `data-tema` (equivalente a sem JS) o computado é igual (`#0b1220`, `dark`); com `data-tema="claro"` volta a `#f1f5f9` e `light`.
- E07-REQ-20: `validar_php.sh` (`Sintaxe PHP OK.`), `validar_js_embutido.sh` (`JS embutido OK`), `validar_cores_css.sh` (OK; passou a reconhecer `:root[...]`/`:root:not(...)` como bloco de tokens), `testes_ci_gates.sh` (`TODOS OS TESTES PASSARAM`) e `testes_http.php` (`TUDO OK`).
- Decisão registrada: 106 dos 131 tokens escuros não vêm de `DESIGN.md` (tokens de paleta como `blue-50`, `emerald-500`, `amber-800-text`, mais os novos abaixo) e foram derivados por papel; preenchimentos de destaque ficam claros com texto `#0b1220`; sombras pequenas ou coloridas viram `transparent`. Tokens novos: `--surface-raised`, `--field-bg`, `--text-on-inverse`.

Pendências:
- Aceite visual parcial esperado: corpo/rodapé de modais, badges, estados (vazio, loading, erro, leitura, desabilitado), módulos de `financeiro.css` (por exemplo a marca `.faixa-atual` sobre a faixa de referência) e gráficos não foram ajustados nem conferidos; telas além de dashboard, usuários e lançamentos não foram abertas.
- Captura lado a lado do claro antes/depois não feita; a equivalência do claro é por comparação de CSS resolvido.
- Contraste de `#94a3b8` sobre `#1a2438` e demais pares fora da lista do script não foram calculados.

## v1.18.34 — Seletor de tema com preferência salva na conta (Épico 7, história 7.3) (build 20261211.03) — 11/12/2026 17:01

**Status: parcialmente validada** (automatizado verde; falta o passo manual no navegador e a aplicação do SQL em MariaDB/produção).

Arquivos: `sql/alteracoes/20261211_usuarios_tema.sql`, `sql/schema.sql`, `sistema/servicos/TemaService.php`, `sistema/api_tema.php`, `sistema/bootstrap.php`, `sistema/servicos/LayoutService.php`, `sistema/login.php`, `sistema/cadastro.php`, `sistema/offline.html`, `sistema/assets/js/tema.js`, `sistema/assets/css/financeiro.css`, `tools/ci/testes_dominio.php`, `tools/ci/testes_http.php`, `sistema/documentacao/ALTERACOES_DE_BANCO.md`, `sistema/documentacao/DICIONARIO_DADOS.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado (Docker `php:7.4-cli` e `node` do host):
- E07-REQ-20: `validar_php.sh` (`Sintaxe PHP OK.`), `validar_js_embutido.sh` (`JS embutido OK (16 bloco(s) em 12 arquivo(s)...)`), `validar_cores_css.sh` (OK), `testes_ci_gates.sh`, `testes_dominio.php`, `testes_seguranca.php`, `testes_http.php` (`TUDO OK`), `testes_usuarios.php`, `testes_p2.php`, `testes_revisao.php`: todos com 0 falhas.
- E07-REQ-06: domínio (SQLite) cobre padrão `auto`, gravação válida, rejeição de `roxo`/vazio/`ESCURO`/`dark` mantendo o valor, outro usuário intacto, e coluna ausente (leitura devolve `auto`; gravação lança `RuntimeException`). HTTP real: sem sessão `401`, `PUT` `405`, sem CSRF `419` (convenção existente de `csrf_exigir()`; a história cita 403), inválido `422`, válido `200`, `GET` devolve o tema salvo.
- E07-REQ-08/09: HTTP real confirma `data-tema-pref="escuro"` e `data-tema-api` na página autenticada; `login.php` tem o seletor compacto e nenhum `data-tema-api`. O script do `<head>` renderizado passou em `node --check`.

Pendências:
- Teste manual no navegador (troca ao vivo, teclado, mobile, falha de rede, PWA offline, sem flash): não executado (não foi possível subir servidor de pré-visualização nesta sessão).
- `20261211_usuarios_tema.sql` ainda não rodou em MariaDB 10.5 nem em produção (job `mariadb-10-5` do CI cobre a idempotência). Produção: backup, aplicar, rodar uma 2ª vez; o código funciona antes do SQL (usa `auto`).

## v1.18.33 — Tokens de cor em financeiro.css, estilos inline por classes, contraste do claro e gate de CI (Épico 7, história 7.2) (build 20261211.02) — 11/12/2026 16:50

**Status: validada.**

Arquivos: `sistema/assets/css/financeiro.css`, `sistema/assets/css/admin_layout.css`, `sistema/assets/css/erp_design_system.css`, `sistema/cartoes.php`, `sistema/cenario.php`, `sistema/contas.php`, `sistema/index.php`, `sistema/investimentos.php`, `sistema/usuarios.php`, `tools/ci/validar_cores_css.sh`, `tools/ci/testes_ci_gates.sh`, `.github/workflows/ci.yml`, `sistema/documentacao/PADROES_INTERFACE.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- E07-REQ-02: `financeiro.css` tinha 111 linhas com literal de cor e `0` `var(--)`; agora tem `0` literais fora de `:root` (o bloco `:root` fica em `admin_layout.css`). Tokens novos (só os que faltavam): `--green-50`, `--green-800`, `--slate-400`, `--shadow-black-30`.
- E07-REQ-03: os 8 estilos inline estáticos de cor viram classes (`.resumo-inativos` em 4 telas, `.cenario-aviso`, `.conta-rodape`, `.kpi-negativo`, `.campo-liquido`); `grep -nE 'style="[^"]*#[0-9a-fA-F]{3,6}'` nos 6 PHP retorna `0`. Ficam inline apenas cores vindas de dados do usuário (`$est['cor']` de categoria/conta em `index.php` e `contas.php`), que dependem da derivação por tema da história de gráficos e categorias (7.6).
- E07-REQ-05: `bash tools/ci/validar_cores_css.sh` falha com `arquivo:linha` para hex/`rgb()`/`rgba()`/`hsl()` fora de `:root` (comentários ignorados) e roda no `ci.yml`; `bash tools/ci/testes_ci_gates.sh` cobre repositório limpo (passa), hex em `:root`/comentário (passa), `#123456` em `financeiro.css` (falha em `financeiro.css:3`) e `rgba()` (falha em `erp_design_system.css:1`). Estado final do repositório: gate `OK`.
- Equivalência: resolvendo cada `var(--token)` pelo `:root` (antes e depois) e comparando regra a regra as três folhas contra o commit `8b68c60`, as únicas diferenças computadas são as listadas abaixo (32 declarações); `financeiro.css` tem as 251 regras originais idênticas fora delas, mais 5 regras novas das classes acima.
- E07-REQ-04 — mudança visual registrada (tema claro; razões WCAG 2.x calculadas, sobre branco salvo indicação):
  - Texto atenuado `#94a3b8` (2,56:1) → `--text-muted` `#64748b` (4,76:1): placeholder de campos (`admin_layout.css`), ícone de ordenação de colunas e botão de fechar do toast (`erp_design_system.css`). Itens de menu na sidebar escura, botão de fechar do modal escuro e item de paginação desabilitado mantêm `--text-subtle`.
  - Texto primário `#0284c7` (4,10:1) → `--primary-text` `#0369a1` (5,93:1; 5,17:1 sobre `#e0f2fe`): `.btn-outline-info`, título de seção e ícone de modal, `.page-link:hover`, botão de ação "ver", ícone de ordenação ativa, ícone de KPI primário, ícone de toast info, `.sidebar-toggle-btn:hover` e, em `financeiro.css`, ícones `.kpi .kpi-icone` / `.kpi.azul` e ícone de ordenação ativa de `th[data-sort]`. Fundo e borda de botões primários continuam `#0284c7`.
  - Verde como texto `#16a34a` (3,30:1) → `--success-text-soft` `#15803d` (5,02:1): `.erp-btn-acao.btn-acao-sucesso`. O "Líquido na conta" (`investimentos.php`) deixou de ter estilo inline e usa `--success` `#15803d`; o valor exibido não muda, pois a regra `!important` de `.fin-modal .form-control` já prevalecia sobre o estilo inline (a verificar visualmente).
  - Laranja como texto `#d97706` (3,19:1) → `--warning-text-soft` `#b45309` (5,02:1; 4,51:1 sobre `#fef3c7`): `.btn-outline-warning`, botão de ação "reativar", ícone de KPI de alerta e `.kpi.laranja .kpi-icone`.
  - Borda de campo `#cbd5e1` (1,48:1) → `--border-control` `#8596ae` (3,01:1): `.form-control`/`select`, `textarea`, busca e seletor de limite do DataTables, `.erp-input`/campos de modal, `select` da paginação e a caixa de opção/`.erp-checkbox` dos filtros. Por efeito do valor do token, também escurecem de `#94a3b8` (2,56:1) para `#8596ae` as bordas de hover de campo, de `.page-link:hover` e de `.erp-filter-pill:hover`, e as bordas de `.erp-checkbox-box` e `.erp-radio-circle`.
  - Desvio do contrato: `DESIGN.md` define `border-control` como `#94a3b8`, que mede 2,56:1 (abaixo dos 3:1 exigidos pela história). Foi usado `#8596ae` (mesmo matiz, 3,01:1) em `admin_layout.css`; `DESIGN.md` precisa ser atualizado para o mesmo valor (o par de borda do claro da tabela de contraste).
  - Cálculo reproduzível: `L = 0,2126R + 0,7152G + 0,0722B` com canais sRGB linearizados; razão `(L1 + 0,05) / (L2 + 0,05)`.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (15 bloco(s) em 11 arquivo(s); assets JS validados).` (código de saída `0`).
- `bash tools/ci/testes_ci_gates.sh` — `TODOS OS TESTES PASSARAM`; `bash tools/ci/validar_repositorio.sh` — `Repositorio OK`.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` e `testes_http.php` — `TODOS OS TESTES PASSARAM` / `Resultado: TUDO OK`.

Não verificado: capturas antes/depois em navegador; a evidência é a equivalência estática e os cálculos acima.

---

## v1.18.32 — Tokens de cor nas folhas base admin_layout e erp_design_system, sem mudança visual (Épico 7, história 7.1) (build 20261211.01) — 11/12/2026 16:34

**Status: validada.**

Arquivos: `sistema/assets/css/admin_layout.css`, `sistema/assets/css/erp_design_system.css`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `grep` reproduzível: fora do bloco `:root`, `admin_layout.css` e `erp_design_system.css` têm `0` literais de cor (`#hex`, `rgb()/rgba()`, `white`); `transparent` foi mantido por não depender de tema. Antes: 227 e 168 hex, `0` `var(--)`.
- Equivalência de valores: substituindo cada `var(--token)` pelo valor do `:root`, o CSS resultante é idêntico ao original das duas folhas (comparação normalizada de caixa e espaços de `rgba`), logo nenhuma cor, fundo, borda ou sombra computada muda no tema claro. Todos os 136 tokens usados estão definidos, sem duplicatas.
- Os tokens do tema claro de `DESIGN.md#colors` estão em `:root` (incl. `--focus-ring`, `--neutral-bg`, `--primary-text-on`, ainda sem uso). Papéis distintos para texto atenuado (`--text-subtle`), texto primário (`--primary-text`), texto de sucesso/alerta (`--success-text-soft`, `--warning-text-soft`) e borda de campo (`--border-strong`), todos com o valor atual.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (15 bloco(s) em 11 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`).

Não verificado: comparação visual em navegador (capturas antes/depois); a evidência de igualdade é a equivalência estática acima.

---

## v1.18.31 — Feedback visual de estado desabilitado em .erp-switch e .erp-checkbox (build 20261206.12) — 06/12/2026 21:48

**Status: validada.**

Arquivos: `sistema/assets/css/financeiro.css`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (15 bloco(s) em 11 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`).

---

## v1.18.30 — Padronização de tokens (38px, KPIs, .erp-switch, .erp-badge, modais e paginação) (Story 6.4) (build 20261206.11) — 06/12/2026 21:30

**Status: validada.**

Arquivos: `sistema/assets/css/financeiro.css`, `sistema/assets/js/app.js`, `sistema/index.php`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `sistema/cenario.php`, `sistema/assets/js/cenario.js`, `sistema/lancamentos.php`, `sistema/fatura.php`, `sistema/fatura_modais.php`, `sistema/categorias.php`, `sistema/cartoes.php`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/usuarios.php`, `sistema/login.php`, `sistema/contas.php`, `sistema/investimentos.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (15 bloco(s) em 11 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`).
- `bash tools/ci/validar_repositorio.sh` — `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (código de saída `0`).
- Revisão de diff confirmando que `sistema/assets/css/admin_layout.css`, `sistema/assets/css/erp_design_system.css` e `sistema/servicos/*Service.php` não foram alterados.
- Observação: renderização visual no navegador (alinhamento `38px`, `.kpi-grid-5`, `#modal-excluir` em `#0f172a` e clique de backdrop com `ERP.confirm` aberto) não executada neste ambiente CLI sem browser; comportamento confirmado por inspeção de código e linters.

---

## v1.18.29 — Estados vazios canônicos (.erp-empty-state), loading e tratamento de erro (Story 6.3) (build 20261206.10) — 06/12/2026 21:19

**Status: validada.**

Arquivos: `sistema/contas.php`, `sistema/fatura.php`, `sistema/index.php`, `sistema/assets/js/dashboard.js`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `sistema/cenario.php`, `sistema/assets/js/cenario.js`, `sistema/investimentos.php`, `sistema/usuarios.php`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/assets/js/lancamentos.js`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (16 bloco(s) em 12 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`).
- `bash tools/ci/validar_repositorio.sh` — `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (código de saída `0`).
- Observação: verificação interativa no navegador (telas vazias e simulação de HTTP `500` em `api_favoritos.php` e `api_projecao_risco.php`) não executada neste ambiente CLI sem browser; comportamento confirmado por inspeção de código e linters.

---

## v1.18.28 — Fluxo de Categorias, permissões em modo leitura e microcopy de Cenário (Story 6.2) (build 20261206.9) — 06/12/2026 21:11

**Status: validada.**

Arquivos: `sistema/categorias.php`, `sistema/lancamentos.php`, `sistema/cartoes.php`, `sistema/contas.php`, `sistema/cenario.php`, `sistema/assets/js/cenario.js`, `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/login.php`, `sistema/cadastro.php`, `sistema/projecao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (16 bloco(s) em 12 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`).
- `bash tools/ci/validar_repositorio.sh` — `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (código de saída `0`).
- Observação: verificação interativa no navegador (criação de subcategoria de receita, sessão `leitor` e sessão não-admin em `cenario.php`) não executada neste ambiente CLI sem browser; comportamento confirmado por inspeção de código e linters.

---

## v1.18.27 — Responsividade mobile e sobreposição de .fin-field-suffix (Story 6.1) (build 20261206.8) — 06/12/2026 21:05

**Status: validada.**

Arquivos: `sistema/assets/css/financeiro.css`, `sistema/projecao.php`, `sistema/index.php`, `sistema/usuarios.php`, `sistema/lancamentos.php`, `sistema/assets/js/cenario.js`, `sistema/perfil.php`, `sistema/assets/js/dashboard.js`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (13 bloco(s) em 9 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`).
- `bash tools/ci/validar_repositorio.sh` — `Repositorio OK (803 arquivo(s) rastreado(s) verificado(s)).` (código de saída `0`).
- Observação: renderização visual em viewport `375x812` e redimensionamento interativo no navegador não foram executados neste ambiente CLI sem browser headless; verificação estrutural confirmada por inspeção de CSS/HTML/JS e linters.

---

## v1.18.26 — Entrega das 5 funcionalidades P3 (contas, favoritos e desempenho) (build 20261206.7) — 06/12/2026 17:05

**Status: validada.**

Arquivos: `sql/alteracoes/20261206_03_contas_estilo_e_favoritos.sql`, `sql/schema.sql`, `sistema/documentacao/ALTERACOES_DE_BANCO.md`, `sistema/documentacao/DICIONARIO_DADOS.md`, `sistema/servicos/CadastroService.php`, `sistema/servicos/PermissaoService.php`, `sistema/servicos/DashboardService.php`, `sistema/api_favoritos.php`, `sistema/contas.php`, `sistema/lancamentos.php`, `sistema/assets/js/lancamentos.js`, `sistema/index.php`, `sistema/assets/js/dashboard.js`, `sistema/assets/css/financeiro.css`, `tools/ci/testes_dominio.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Alteração de banco: colunas `contas.cor` e `contas.icone` e nova tabela `descricoes_favoritas` (`sql/alteracoes/20261206_03_contas_estilo_e_favoritos.sql`), validadas via `tools/ci/sqlite_schema.php` e pendentes de aplicação em produção com backup prévio.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (13 bloco(s) em 9 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`, incluindo os novos testes P3 de estilo de conta, favoritos isolados por `perfil_id()`, `receitas_por_categoria()` e `meu_desempenho()`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_revisao.php`, `tools/ci/testes_seguranca.php` e `tools/ci/testes_http.php` — todos aprovados com código de saída `0`.

---

## v1.18.25 — Alinhamento de UI ao padrão de interface (Story 4.1) (build 20261206.6) — 06/12/2026 16:12

**Status: validada.**

Arquivos: `sistema/assets/js/app.js`, `sistema/assets/css/financeiro.css`, `sistema/contas.php`, `sistema/cartoes.php`, `sistema/categorias.php`, `sistema/investimentos.php`, `sistema/assets/js/inv_painel.js`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- `bash tools/ci/validar_js_embutido.sh` — `JS embutido OK (13 bloco(s) em 9 arquivo(s); assets JS validados).` (código de saída `0`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` — `TODOS OS TESTES PASSARAM` (código de saída `0`).
- Revisão de diff confirmando ausência de alterações em `sistema/assets/css/admin_layout.css`, `sistema/assets/css/erp_design_system.css` e `sistema/servicos/*Service.php`.

---

## Auditoria e reforço de validação nas suítes de módulos (Story 3.2) — 06/12/2026 14:42

**Status: validada.**

Arquivos: `tools/ci/testes_investimentos.php`, `tools/ci/testes_projecao.php`, `tools/ci/testes_cenario.php`, `tools/ci/testes_risco.php`, `tools/ci/testes_alocacao.php`, `sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md`. Sem alteração em `sistema/servicos/`, `sql/` ou `docker/` (dispensado incremento de `config_versao.php`).

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` — `Sintaxe PHP OK.` (código de saída `0`).
- Execução individual sob `E_ALL` em `php:7.4-cli` das 5 suítes reforçadas (`testes_investimentos.php`, `testes_projecao.php`, `testes_cenario.php`, `testes_risco.php`, `testes_alocacao.php`) cobrindo limites/clamps, caminhos de erro, mocks malformados, carteiras vazias e isolamento `perfil_id()` nos serviços `InvestimentoService`, `ProjecaoService`, `CenarioService`, `InflacaoService`, `RiscoService` e `AlocacaoService` — 100% aprovadas sem chamadas de rede externa.
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash -c 'for f in tools/ci/testes_*.php; do echo "=== $f ==="; php "$f" || exit 1; done'` — todas as 16 suítes `tools/ci/testes_*.php` aprovadas com código de saída `0`.

---

## v1.18.24 — Modularização de ExtratoService em submódulos coesos (Story 3.1) (build 20261206.5) — 06/12/2026 13:45

**Status: validada.**

Arquivos: `sistema/servicos/ExtratoService.php` (429 linhas), `sistema/servicos/ExtratoLeituraService.php` (362 linhas), `sistema/servicos/ExtratoConciliacaoService.php` (461 linhas), `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `wc -l sistema/servicos/Extrato*.php` (todos abaixo de 500 linhas: 362, 461 e 429).
- `tools/ci/validar_php.sh` (0 erros de sintaxe PHP 7.4).
- `tools/ci/testes_extrato.php`, `tools/ci/testes_dominio.php`, `tools/ci/testes_http.php` e `tools/ci/testes_revisao.php` 100% aprovados em `php:7.4-cli`.

---

## v1.18.23 — Robustez em serviços, telas/JS, índices SQL, Apache e suíte HTTP (Story 5.4) (build 20261206.4) — 06/12/2026 13:17

**Status: validada.**

Arquivos: `sistema/servicos/AjusteService.php`, `CartaoService.php`, `CadastroService.php`, `LancamentoService.php`, `LoteService.php`, `ExtratoService.php`, `FaturaImportService.php`, `FaturaPdfService.php`, `AnexoService.php`, `ImportacaoService.php`, `XlsxReaderService.php`, `CenarioService.php`, `CenarioFiltroService.php`, `InflacaoService.php`, `IndiceService.php`, `NotificacaoService.php`, `ProjecaoService.php`, `AlocacaoService.php`, `PushService.php`, `LayoutService.php`, `sistema/sw.php`, `lancamentos.php`, `cartoes.php`, `fatura.php`, `contas.php`, `index.php`, `importar_extrato.php`, `importar_fatura.php`, `categorias.php`, `investimentos.php`, `usuarios.php`, `assets/js/app.js`, `assets/js/inv_painel.js`, `sql/schema.sql`, `sql/alteracoes/20261206_02_indices_lancamentos_relacoes.sql`, `sistema/documentacao/ALTERACOES_DE_BANCO.md`, `docker/apache-financeiro.conf`, `tools/ci/validar_js_embutido.sh`, `tools/ci/testes_http.php`, `.github/workflows/ci.yml`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Alteração de banco: índices `ix_lanc_investimento`, `ix_lanc_fatura_id` e `ix_lanc_importacao` em `lancamentos`, pendentes de aplicação em produção com backup prévio. Observação: `PermissaoService::login_autenticar()` preservou a resposta `'pendente'` para cadastro público aguardando aprovação (conta nasce `ativo = 0`) e `IndiceService` preservou `idx_tentativa` antes da chamada ao BCB para manter o throttle anti-rajada entre páginas (RN-51/testes_seguranca).

Verificado:
- `tools/ci/validar_php.sh` (0 erros de sintaxe PHP 7.4).
- `tools/ci/validar_js_embutido.sh` (0 erros de sintaxe JS em blocos inline e `sistema/assets/js/*.js`).
- `tools/ci/validar_repositorio.sh` e `tools/ci/testes_ci_gates.sh` 100% aprovados.
- Todas as 16 suítes `tools/ci/testes_*.php` (incluindo `tools/ci/testes_http.php` com servidor `php -S` real) 100% aprovadas em `php:7.4-cli` com SQLite.

---

## v1.18.22 — Integridade de extratos, importações, crons CLI e PWA (Story 5.3) (build 20261206.3) — 06/12/2026 12:59

**Status: validada.**

Arquivos: `sql/schema.sql`, `sql/alteracoes/20261206_extrato_hashes.sql`, `sistema/documentacao/ALTERACOES_DE_BANCO.md`, `sistema/servicos/CartaoService.php`, `sistema/servicos/ExtratoService.php`, `sistema/servicos/ImportacaoService.php`, `sistema/servicos/PushService.php`, `sistema/servicos/RiscoService.php`, `sistema/manifest.php`, `sistema/sw.php`, `tools/ci/testes_extrato.php`, `tools/ci/testes_fatura_import.php`, `tools/ci/testes_push.php`, `tools/ci/testes_risco.php`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Alteração de banco: tabela `extrato_hashes` (`perfil_id`, `hash_unico` único) validada em SQLite e pendente de aplicação em produção com backup prévio.

Verificado:
- `tools/ci/validar_php.sh` (0 erros de sintaxe PHP 7.4).
- `tools/ci/testes_extrato.php`, `tools/ci/testes_fatura_import.php`, `tools/ci/testes_push.php`, `tools/ci/testes_risco.php`, `tools/ci/testes_seguranca.php` e `tools/ci/testes_dominio.php` 100% aprovados em `php:7.4-cli` com SQLite em memória (incluindo requisição HTTP real a `manifest.php`).

---

## v1.18.21 — Integridade contábil em lançamentos, cartões, renda fixa, dashboard e alocação (Story 5.2) (build 20261206.2) — 06/12/2026 12:45

**Status: validada.**

Arquivos: `sistema/servicos/LancamentoService.php`, `sistema/servicos/CartaoService.php`, `sistema/servicos/RendaFixaService.php`, `sistema/servicos/DashboardService.php`, `sistema/servicos/AlocacaoService.php`, `tools/ci/testes_dominio.php`, `tools/ci/testes_p2.php`, `tools/ci/testes_revisao.php`, `tools/ci/testes_investimentos.php`, `tools/ci/testes_alocacao.php`, `tools/ci/testes_fatura_import.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- `tools/ci/validar_php.sh` (0 erros de sintaxe PHP 7.4).
- `tools/ci/testes_dominio.php`, `tools/ci/testes_p2.php`, `tools/ci/testes_revisao.php`, `tools/ci/testes_investimentos.php`, `tools/ci/testes_alocacao.php`, `tools/ci/testes_fatura_import.php` e `tools/ci/testes_seguranca.php` 100% aprovados em `php:7.4-cli` com SQLite em memória.

---

## v1.18.20 — Segurança, isolamento (`perfil_id`), sessão, APIs e política única de senhas (Story 5.1) (build 20261206.1) — 06/12/2026 11:37

**Status: validada.**

Arquivos: `sistema/importar_extrato.php`, `sistema/importar_fatura.php`, `sistema/fatura.php`, `sistema/cartoes.php`, `sistema/contas.php`, `sistema/categorias.php`, `sistema/servicos/InvestimentoService.php`, `sistema/auth_check.php`, `sistema/bootstrap.php`, `sistema/api_cenario_atualizar.php`, `sistema/api_cenario_perfil.php`, `sistema/api_resgate_previa.php`, `sistema/login.php`, `sistema/servicos/PermissaoService.php`, `sistema/usuarios.php`, `sistema/servicos/PerfilService.php`, `sistema/servicos/FormatoService.php`, `tools/ci/testes_seguranca.php`, `tools/ci/testes_usuarios.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- `validar_php.sh` (0 erros de sintaxe PHP 7.4) e `validar_js_embutido.sh` (0 erros de JS embutido).
- `tools/ci/testes_seguranca.php`, `tools/ci/testes_usuarios.php` e `tools/ci/testes_dominio.php` 100% aprovados em `php:7.4-cli` com SQLite em memória.

---

## v1.18.19 — Debounce/sequência em `fetch`, lote/confirmações, bfcache e responsividade `<= 360px` (Story 7.3) (build 20261205.18) — 05/12/2026 19:11

**Status: validada.**

Arquivos: `sistema/investimentos.php`, `sistema/assets/js/projecao.js`, `sistema/assets/js/lancamentos.js`, `sistema/assets/js/app.js`, `sistema/assets/css/financeiro.css`, `sistema/fatura.php`, `sistema/importar_fatura.php`, `sistema/importar_extrato.php`, `sistema/assets/js/cenario.js`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 6 falhas antes da correção em `tools/ci/testes_seguranca.php` (seção Story 7.3).
- Revisão independente apontou 1 achado crítico (`requestSubmit(aplicar)` em `button[type=button]` em `lancamentos.js`), 1 alto (`querySelector` simples para `[data-confirmar-click]` em `importar_extrato.php`), 2 médios (`.catch()` de `carregarRisco` e `clearTimeout(timerPrevia)` em `previa()`) e 2 baixos (`#sel-todos` com `disabled` em `importar_fatura.php` e guarda `if (!f)`), todos corrigidos antes da integração.
- `node --check` em todos `sistema/assets/js/*.js`, `validar_js_embutido.sh`, `validar_repositorio.sh`, `validar_php.sh` e 15/15 suítes PHP 7.4 (com `testes_seguranca.php` sob `E_ALL`) verdes.

---

## v1.18.18 — Renda Fixa, Reserva Líquida, Importações/XML e Locks Transacionais (Story 7.2) (build 20261205.17) — 05/12/2026 16:51

**Status: validada.**

Arquivos: `sistema/servicos/RendaFixaService.php`, `sistema/servicos/AlocacaoService.php`, `sistema/servicos/FaturaImportService.php`, `sistema/servicos/XlsxReaderService.php`, `sistema/servicos/AnexoService.php`, `sistema/importar_extrato.php`, `sistema/contas.php`, `sistema/servicos/PermissaoService.php`, `sistema/servicos/CadastroPublicoService.php`, `sistema/servicos/LimiteService.php`, `sistema/servicos/LancamentoService.php`, `tools/ci/testes_investimentos.php`, `tools/ci/testes_alocacao.php`, `tools/ci/testes_fatura_import.php`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas as falhas antes da correção nas suítes afetadas.
- Revisão independente apontou 3 achados médios (`SELECT ... FOR UPDATE` em `LimiteService`/`PermissaoService`, validação de resgate em `$d === $hoje` com resgate futuro agendado sem `usort` instável, e cobertura comportamental) e 3 baixos (`isset($c->is->r)` em `XlsxReaderService`, atualização de `$_SESSION['senha_sig']` após `commit()` em `PermissaoService`), corrigidos antes da integração.
- `bash tools/ci/validar_repositorio.sh`, `bash tools/ci/validar_js_embutido.sh`, `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` e 15/15 `tools/ci/testes_*.php` (5 suítes alteradas sob `E_ALL`) verdes.

---

## v1.18.17 — Blindagem de fatura parcial, ajustes de sistema, Projeção e anexos pós-commit (Story 7.1) (build 20261205.16) — 05/12/2026 16:46

**Status: validada.**

Arquivos: `sistema/servicos/CartaoService.php`, `sistema/cartoes.php`, `sistema/servicos/LancamentoService.php`, `sistema/servicos/LoteService.php`, `sistema/servicos/ProjecaoService.php`, `tools/ci/testes_dominio.php`, `tools/ci/testes_projecao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 8 falhas antes da correção (`5` em `tools/ci/testes_dominio.php` e `3` em `tools/ci/testes_projecao.php`).
- Revisão independente apontou 1 achado alto (`cartao_atualizar` em séries não-mensais/buracos), 2 médios (`cartoes.php` coleta de anexos e simetria de transferências pendentes atrasadas em `ProjecaoService`) e 2 baixos (`atualizar_lancamento` em `ajuste='saldo'` e avulsos efetivados de conta inativa), todos corrigidos antes da integração.
- `bash tools/ci/validar_repositorio.sh`, `bash tools/ci/validar_js_embutido.sh`, `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` e 15/15 `tools/ci/testes_*.php` (com `testes_dominio.php` e `testes_projecao.php` sob `E_ALL`) verdes.

---

## v1.18.16 — Expiração de `FINMANTER` em `logout.php` e `Allow: POST` em `api_cenario_perfil.php` (Story 6.1) (build 20261205.15) — 05/12/2026 16:33

**Status: validada.**

Arquivos: `sistema/logout.php`, `sistema/api_cenario_perfil.php`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Bug detectado ao vivo na Onda 4 via logs do `fin_app_dev` (`PHP Warning: Use of undefined constant SESSAO_COOKIE_MANTER`).
- Reproduzidas 2 falhas antes da correção em `tools/ci/testes_seguranca.php` (seção Story 6.1).
- Revalidado ao vivo em `fin_app_dev` (`http://127.0.0.1:8098`): `POST /sistema/logout.php` expira `FINMANTER` e `FINSESSID` com 0 warnings no log Apache; `GET /sistema/api_cenario_perfil.php` retorna `405` com `Allow: POST`.
- CI completo (`validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e `testes_seguranca.php` sob `E_ALL`) verde.

---

## v1.18.15 — Resiliência de notificações/push, HTTP 405 em APIs, logout seguro e Apache (Story 5.2) (build 20261205.14) — 05/12/2026 16:28

**Status: validada.**

Arquivos: `sistema/servicos/NotificacaoService.php`, `sistema/servicos/PushService.php`, `sistema/servicos/PermissaoService.php`, `sistema/servicos/LayoutService.php`, `sistema/logout.php`, `sistema/api_cenario.php`, `sistema/api_projecao.php`, `sistema/api_projecao_risco.php`, `sistema/api_investimento_painel.php`, `sistema/api_resgate_previa.php`, `sistema/api_notificacoes.php`, `sistema/api_push.php`, `docker/apache-financeiro.conf`, `tools/ci/testes_push.php`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 18 falhas antes da correção (`3` em `tools/ci/testes_push.php` e `15` em `tools/ci/testes_seguranca.php`).
- Revisão independente identificou 1 achado alto (`logout.php` retornando 419 em POST com sessão expirada), 4 médios (`sessao_reiniciar` emitindo `Set-Cookie` duplicado, header `Allow:` em respostas 405, HTTP 429 via `limite_exigir_api` em `api_push.php` e testes comportamentais de resiliência do cron e isolamento do limite de 10 dispositivos) e 1 baixo (`(?i)` + `.key/.crt/.p12/.pfx` no Apache), todos corrigidos antes da integração.
- `bash tools/ci/validar_repositorio.sh`, `bash tools/ci/validar_js_embutido.sh`, `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` e 15/15 `tools/ci/testes_*.php` (com `testes_push.php` e `testes_seguranca.php` sob `E_ALL`) verdes.

---

## v1.18.14 — Lote atômico/travas, agrupamento de cartão, escopo `perfil_id`, `FormatoService` e documentação (Story 5.1) (build 20261205.13) — 05/12/2026 16:20

**Status: validada.**

Arquivos: `sistema/servicos/LoteService.php`, `sistema/servicos/AnexoService.php`, `sistema/servicos/CartaoService.php`, `sistema/servicos/FormatoService.php`, `sistema/lancamentos.php`, `sistema/contas.php`, `sistema/cartoes.php`, `sistema/documentacao/DOCUMENTACAO_TECNICA.md`, `sistema/documentacao/DICIONARIO_DADOS.md`, `tools/ci/testes_p2.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas as falhas antes da correção em `tools/ci/testes_p2.php` (seção Story 5.1).
- Revisão independente identificou 1 achado médio (remoção física de anexos antes do `commit()` em `lote_aplicar('excluir')`) e 4 baixos (faturas vencidas de cartões inativos no Dashboard, `/D` em `mes_label()`, query redundante em `contas.php` e 3 cenários extras de teste), todos corrigidos antes da integração.
- `bash tools/ci/validar_repositorio.sh`, `bash tools/ci/validar_js_embutido.sh`, `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` e 15/15 `tools/ci/testes_*.php` (com `testes_p2.php` sob `E_ALL`) verdes.

---

## v1.18.13 — UX Desktop/Mobile, `z-index`/focus trap, ordem CSS, `categorias.php` e JS seguro (Story 4.2) (build 20261205.12) — 05/12/2026 16:14

**Status: validada.**

Arquivos: `sistema/assets/css/financeiro.css`, `sistema/assets/css/erp_design_system.css`, `sistema/servicos/LayoutService.php`, `sistema/assets/js/app.js`, `sistema/categorias.php`, `sistema/assets/js/projecao.js`, `sistema/assets/js/cenario.js`, `sistema/assets/js/inv_painel.js`, `sistema/assets/js/dashboard.js`, `sistema/assets/js/lancamentos.js`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 7 falhas antes da correção em `tools/ci/testes_seguranca.php` (seção Story 4.2).
- Revisão independente aprovou com 1 achado médio (especificidade `.modal.erp-modal .modal-dialog, .modal.fin-modal .modal-dialog` em `financeiro.css`) e 1 baixo (classes `.erp-empty-state-icon`/`.erp-empty-state-desc` em `categorias.php`), ambos corrigidos antes da integração.
- `node --check` em todos os JS alterados, `validar_js_embutido.sh`, `validar_repositorio.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4.

## v1.18.12 — Importações atômicas/sem IDOR, anti-Zip Bomb, limpeza de senha PDF e anexos seguros (Story 3.2) (build 20261205.11) — 05/12/2026 16:08

**Status: validada.**

Arquivos: `sistema/servicos/ExtratoService.php`, `sistema/servicos/LancamentoService.php`, `sistema/servicos/RendaFixaService.php`, `sistema/servicos/IndiceService.php`, `sistema/servicos/XlsxReaderService.php`, `sistema/servicos/FaturaPdfService.php`, `sistema/servicos/FaturaImportService.php`, `sistema/servicos/ImportacaoService.php`, `sistema/servicos/AnexoService.php`, `sistema/anexo.php`, `sistema/importar_fatura.php`, `sistema/importar_extrato.php`, `tools/ci/testes_extrato.php`, `tools/ci/testes_fatura_import.php`, `tools/ci/testes_p2.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas falhas antes da correção em `testes_extrato.php`, `testes_fatura_import.php` e `testes_p2.php`.
- Revisão independente apontou risco de `sandbox` em PDF `inline` no Chrome/Edge, transação aberta durante chamada HTTP em `extrato_bruto_do_liquido()`, `indices_gravar()` não-reentrante e whitelist MIME `.csv`/`.xlsx`: todos corrigidos antes da integração.
- `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4 sob `E_ALL`.

## v1.18.11 — Segurança de sessão, senhas, cota IA anti-DoS, aprovação estrita e `JSON_HEX_TAG` (Story 3.1) (build 20261205.10) — 05/12/2026 16:01

**Status: validada.**

Arquivos: `sistema/servicos/LimiteService.php`, `sistema/bootstrap.php`, `sistema/auth_check.php`, `sistema/login.php`, `sistema/perfil.php`, `sistema/servicos/PermissaoService.php`, `sistema/servicos/LayoutService.php`, `sistema/servicos/PushService.php`, `docker/php.ini`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 9 falhas antes da correção em `tools/ci/testes_seguranca.php` (seção Story 3.1).
- Revisão independente apontou brecha de sessões pré-deploy sem `senha_sig`, redefinição da própria senha em `usuario_salvar()`, retorno `void` de `cadastro_senha_valida()` e `minlength="8"` em `perfil.php`: todos corrigidos antes da integração.
- `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4 sob `E_ALL`.

## v1.18.10 — Risco (liquidez diária e carteira isenta), Alocação (reserva 6m, trava e VARCHAR 255) e Inflação pessoal (Story 2.2) (build 20261205.9) — 05/12/2026 15:56

**Status: validada.**

Arquivos: `sistema/servicos/RiscoService.php`, `sistema/servicos/AlocacaoService.php`, `sistema/servicos/InflacaoService.php`, `tools/ci/testes_alocacao.php`, `tools/ci/testes_cenario.php`, `DECISOES-AGENTES.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 8 falhas antes da correção em `testes_alocacao.php` e `testes_cenario.php`.
- `DEC-008`: `aporte_mensal` em `ProjecaoService.php` confirmado como regra de negócio pelo teste pré-existente `testes_projecao.php` e mantido intacto.
- Revisão independente identificou uso de chave `$i['saldo_liquido']` (inexistente) em `RiscoService.php:320`, corrigida para `$i['liquido']` e coberta com teste positivo de cobertura diária (nível 3) validado sob `error_reporting=E_ALL`.
- `validar_repositorio.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4.

## v1.18.9 — Consistência contábil de Renda Fixa e Patrimônio (Story 2.1) (build 20261205.8) — 05/12/2026 15:49

**Status: validada.**

Arquivos: `sistema/servicos/RendaFixaService.php`, `sistema/servicos/InvestimentoService.php`, `sistema/servicos/ProjecaoService.php`, `sistema/servicos/LoteService.php`, `tools/ci/testes_investimentos.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 4 falhas antes da correção em `tools/ci/testes_investimentos.php` (seção Story 2.1).
- Revisão independente aprovou com ressalvas endereçadas antes da integração (`rf_movs(..., true)` em projeções futuras para consistência conta×investimento, flag `pendente` em `investimento_painel()` com 1 query só e identidade exata `bruto - ir - iof` no ramo total).
- `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4.

## v1.18.8 — Fatura negativa, consistência de saldo previsto, ajustes atômicos e `pagar_fatura` robusto (Story 1.3) (build 20261205.7) — 05/12/2026 15:44

**Status: validada.**

Arquivos: `sistema/servicos/CadastroService.php`, `sistema/servicos/LoteService.php`, `sistema/servicos/AjusteService.php`, `sistema/servicos/CartaoService.php`, `sistema/cartoes.php`, `tools/ci/testes_revisao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 6 falhas antes da correção em `tools/ci/testes_revisao.php` (seção Story 1.3).
- Revisão independente aprovou com ressalva baixa (`$fid === null` antes de converter `SQLSTATE 23000` em `'Esta fatura já está paga.'`), aplicada antes da integração.
- `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4.

## v1.18.7 — Parcelamento/recorrência em cartão, cartão/conta inativo e edição segura de cartão (Story 1.2) (build 20261205.6) — 05/12/2026 15:39

**Status: validada.**

Arquivos: `sistema/servicos/LancamentoService.php`, `sistema/servicos/CartaoService.php`, `sistema/cartoes.php`, `tools/ci/testes_revisao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 6 falhas antes da correção em `tools/ci/testes_revisao.php` (seção Story 1.2).
- Após a correção e ajustes da revisão independente (`excluir_lancamento(..., 'todas')` encerrando série fixa quando há fatura paga, `conta_destino_id` inativa em `recorrencias_gerar()` e transação reentrante em `cartao_inativar()`): `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4.

## v1.18.6 — Anti-duplo clique global/ERP.confirm, `finFetchJson`, URL segura de notificações e SW dinâmico (Story 4.1) (build 20261205.5) — 05/12/2026 15:34

**Status: validada.**

Arquivos: `sistema/assets/js/app.js`, `sistema/assets/js/erp_dialogs.js`, `sistema/assets/js/projecao.js`, `sistema/assets/js/cenario.js`, `sistema/assets/js/inv_painel.js`, `sistema/investimentos.php`, `sistema/sw.php`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 7 falhas antes da correção em `tools/ci/testes_seguranca.php` (seção Story 4.1).
- Revisão independente apontou risco crítico de desabilitar `submitter` sincronamente omitindo `name=value` no `POST`: corrigido adiando o `disabled`/`ERP.btnLoading` para `setTimeout(..., 0)` com trava síncrona `dataset.enviando = '1'`, checagem de `e.defaultPrevented` antes de `data-confirmar`, flag única em 401/419 e preservação de erro em `btnTeste` de push.
- `node --check` em todos os 5 JS alterados, `validar_js_embutido.sh`, `validar_repositorio.sh`, `validar_php.sh` e `testes_seguranca.php` passaram 100%.

## v1.18.5 — Imutabilidade de faturas pagas, preservação de créditos negativos e reabertura atômica (Story 1.1) (build 20261205.4) — 05/12/2026 15:26

**Status: validada.**

Arquivos: `sistema/servicos/CartaoService.php`, `sistema/servicos/LancamentoService.php`, `sistema/servicos/LoteService.php`, `sistema/fatura.php`, `tools/ci/testes_revisao.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`. Sem alteração de banco.

Verificado:
- Reproduzidas 9 falhas antes da correção em `tools/ci/testes_revisao.php` (seção Story 1.1).
- Após a correção e ajustes da revisão independente: `validar_repositorio.sh`, `validar_js_embutido.sh`, `validar_php.sh` e todas as 15 suítes `tools/ci/testes_*.php` passaram 100% em PHP 7.4 (`docker run php:7.4-cli`).
- Coberto por testes: bloqueio de criar/editar/mover/excluir (individual, lote, séries `todas`/`futuras` e rollback de parcelamento) em fatura já paga, preservação de sinal negativo ao editar créditos/estornos (DEC-002), `reabrir_fatura()` atômico bloqueando quando a fatura seguinte com saldo restante já está paga, e `recorrencias_gerar()` pulando faturas pagas.

## v1.15.0 — risco do patrimônio frente à Selic, fase 1 (RN-44) (build 20261103.8) — 03/11/2026 14:08

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/RiscoService.php` (novo), `sistema/api_projecao_risco.php` (novo), `sistema/bootstrap.php`, `sistema/projecao.php`, `sistema/assets/js/projecao.js`, `tools/ci/testes_risco.php` (novo), `.github/workflows/ci.yml`, `sistema/documentacao/DOCUMENTACAO_TECNICA.md`, `REQUISITOS_E_REGRAS_DE_NEGOCIO.md`, `config_versao.php`, `config_novidades.php`. Sem alteração de banco.

Escopo combinado com o Thiago: entrega em fases; fase 1 = cenários de Selic sobre o patrimônio na Projeção. Fases 2 (notícias diárias com Gemini e busca do Google, risco consolidado e histórico) e 3 (sugestões por classe de ativo) ainda não implementadas. A mensagem do pedido terminou no meio ("O sistema deve dar…"): o que faltava ainda precisa ser confirmado.

Verificado:
- `tools/ci/testes_risco.php` (PHP 7.4, SQLite, CDI de mentira): pré-fixado e manual não reagem (diferença zero nos 5 cenários); com CDB pós-fixado, o patrimônio cresce com a Selic, o cenário base é igual ao patrimônio da projeção e a sensibilidade = (+2 − −2) ÷ 4; ordem de grandeza (4 p.p. sobre R$ 100 mil ≈ R$ 4 mil em 12 meses, obtido R$ 4.218); exposição fecha com o total por tipo e por instituição, FGC e ações fora do FGC, inativo sai. Também passaram projeção, domínio e investimentos.
- Dados reais de produção (leitura, cópia temporária no `fin_app`, nada gravado): 0,17 s para os 5 cenários; carteira 100% pós-fixada; sensibilidade de R$ 1.462,80 por p.p. em 12 meses (Selic −2 p.p.: −R$ 2.924,96, −1,42%); instituições BV 47,9%, Itaú 32,7%, Nubank 19,4%, nenhuma acima de 21% do limite do FGC. O rendimento do cenário base (R$ 19.871,92) é o mesmo da coluna Rendimento da projeção.
- Tela em instância local descartável (PHP 7.4, SQLite, usuário de teste): painel carrega depois da tela principal, 5 cenários, tabelas de tipo e de instituição, sem erro de JavaScript; com carteira sem pós-fixado a frase explica que a Selic não altera o patrimônio.

Pendências / ressalvas: não publicado ainda; marcação a mercado de pré-fixados e risco de ações/FII/fundos/cripto não são medidos; o limite do FGC é estimativa (o sistema não separa Tesouro e fundos de CDB/LCI/LCA); poupança segue a Selic de hoje nos cenários; não visto com a sessão real do usuário.

## v1.16.0 — cenário e risco, fase 2 (RN-45 a RN-48) (build 20261103.9) — 03/11/2026 14:44

**Status: validada com ressalvas.**

Arquivos novos: `sistema/servicos/InflacaoService.php`, `sistema/servicos/CenarioService.php`, `sistema/cenario.php`, `sistema/api_cenario.php`, `sistema/api_cenario_atualizar.php`, `sistema/cron_cenario.php`, `sistema/assets/js/cenario.js`, `sql/alteracoes/20261103_cenario_risco.sql`, `tools/ci/testes_cenario.php`. Alterados: `RiscoService.php`, `InvestimentoService.php`, `investimentos.php`, `PermissaoService.php`, `LayoutService.php`, `bootstrap.php`, `financeiro.css`, `sql/schema.sql`, `.github/workflows/ci.yml`, `ALTERACOES_DE_BANCO.md`, `DOCUMENTACAO_TECNICA.md`, `REQUISITOS_E_REGRAS_DE_NEGOCIO.md`, `config_versao.php`, `config_novidades.php`.

Escopo combinado com o Thiago: notícias diárias, risco consolidado e histórico para comparar passado, presente e futuro; inflação real e percebida como base do risco (carro, imóvel e outros itens que sobem acima do IPCA, mais os reajustes dos gastos recorrentes dele); sinal sobre dolarizar (comprar dólar ou investir no exterior). Decisão de desenho: o Gemini com a **busca do Google não pôde ser usado** (a chave devolve 429 de cota em todos os modelos testados, com e sem a ferramenta, e só o modo sem busca responde); em vez disso as manchetes vêm de feeds RSS públicos e o Gemini só resume e classifica.

Verificado:
- Todas as suítes no PHP 7.4 passaram (domínio, fatura, p2, investimentos, extrato, projeção, risco, **cenário (novo)**, usuários, revisão, push, reajustes) e o lint de sintaxe. O `testes_cenario.php` usa mocks de BCB, IBGE, Focus, RSS e IA e cobre: atualização por fonte (IBGE fora do ar isola o erro), juro real, IPCA esperado, ranking de itens acima do IPCA, valor ausente do IBGE, reajuste de recorrentes e cesta com cobertura, manchetes e destaques (número inexistente e tema inválido ignorados, links só da coleta), IA fora do ar (dia só com manchetes, leitura por IA mantida, nova tentativa na rodada seguinte), fechamento mensal, seis dimensões, dolarização com e sem exposição, fotos e histórico por mês. O teste encontrou um defeito real (código da série virava número como chave de array): corrigido.
- **Migração no MariaDB 10.5.29 descartável** (não o de produção): schema antigo do commit anterior + alteração executada 2 vezes sem erro; schema novo do zero com 21 tabelas; `REPLACE`, unicidade e chave estrangeira de `risco_snapshots` funcionam e rejeitam perfil inexistente.
- **Fluxo completo com dados reais** em instância local descartável (PHP 7.4, SQLite): Banco Central (CDI/Selic, IPCA, INPC, dólar), IBGE (120 valores), Focus (156) e Google Notícias (64 manchetes, 8 temas) e o Gemini de verdade com só manchetes públicas: sem erros. Números reais: Selic 13,75%, CDI 13,65%, IPCA 12 meses 4,58%, Focus de Selic 13,50% e 12,50%, juro real 8,7% a.a.; passagem aérea +42,52% (+37,94 p.p. acima do IPCA), automóvel usado −2,38%, automóvel novo +0,71%, aluguel +4,71%, plano de saúde +5,70%. A tela renderizou (KPIs, 6 dimensões, dolarização, leitura do dia com links, inflação percebida, histórico) sem erro de JavaScript, e "Atualizar agora" funcionou. Em uma rodada a IA falhou e a leitura sem IA sobrescreveu a boa: defeito corrigido (leitura por IA nunca é trocada por pior) e coberto por teste.

Pendências / ressalvas:
- **Ainda não aplicado em produção**: precisa de backup do banco, aplicar `sql/alteracoes/20261103_cenario_risco.sql` **antes** de publicar o código (o cadastro de investimentos grava `moeda`), publicar o `fin_app`, rodar a rotina uma vez e incluir as linhas no `crontab` do host.
- A cesta de inflação pessoal depende de categorias: nos dados de produção "Outros" concentra cerca de 65% dos gastos, então ela deve ficar marcada como pouco confiável e fora do risco até recategorizar.
- Nenhum investimento tem exposição em dólar cadastrada ainda (campo novo `moeda`); sem isso a exposição cambial aparece como 0%.
- O risco de ações, FII, fundos e cripto lançados como manuais não é medido; marcação a mercado de pré-fixados não é calculada; o limite do FGC é estimativa.
- A leitura por IA se baseia em títulos de manchetes (não nas matérias) e a IA pode falhar (já visto uma vez): há nova tentativa na rodada seguinte.
- Não conferido com a sessão real do usuário nem com os dados reais de produção (as tabelas novas ainda não existem lá).

## v1.17.0 — sugestões por classe de ativo, fase 3 (RN-49) (build 20261103.10) — 03/11/2026 14:55

**Status: validada com ressalvas.**

Arquivos novos: `sistema/servicos/AlocacaoService.php`, `sistema/api_cenario_perfil.php`, `sistema/certs/globalsign_root_r46.pem`, `tools/ci/testes_alocacao.php`, `tools/ci/mocks_cenario.php` (mocks compartilhados, extraídos do `testes_cenario.php`). Alterados: `InflacaoService.php` (taxas do Tesouro, `cenario_http_get` com raiz de confiança por endereço), `RiscoService.php` (foto de risco guarda o sinal por classe), `cenario.php`, `cenario.js`, `api_cenario.php`, `PermissaoService.php`, `bootstrap.php`, `financeiro.css`, `.github/workflows/ci.yml`, documentação, `config_versao.php`, `config_novidades.php`. **Sem alteração de banco**: o perfil fica em `parametros`.

Escopo combinado com o Thiago: sugestões por classe de ativo (ações, dólar, fundos, aluguel, imóvel), com decisões do sistema explicadas. Decisões de desenho: indicações por classe e não por produto; faixas de referência editáveis (a política é dele); reserva de emergência antes de qualquer aumento de risco; cada fator vale ±1 e aparece com o motivo.

Verificado:
- Todas as suítes no PHP 7.4 passaram; o `testes_alocacao.php` cobre: taxas do Tesouro (vencimento mais próximo de 3 e 6 anos, vírgula decimal, linha mais antiga e título vencido ignorados, inflação implícita), classificação (dólar manda sobre o tipo), perfil (padrões, validações e persistência), reserva (liquidez diária × média de despesas), fatores e pontos por classe, trava pela reserva abaixo do alvo, regras de sinal, retorno mínimo do aluguel e a foto de risco com os sinais.
- Verificação real que achou um defeito: a coleta do Tesouro falhava no PHP (`SSL certificate problem`) porque a cadeia termina na GlobalSign Root R46, que o pacote de certificados da imagem não tem. Em vez de desligar a verificação, a raiz pública foi incluída e vale só para esse endereço; a impressão digital SHA-256 (`4F:A3:12:6D:...:40:C9`) foi conferida contra a loja do sistema e o site da GlobalSign, e a cadeia valida usando só essa raiz. Também troquei a leitura do CSV (14,6 MB) para linha a linha: pico de 28 MB e 11 s.
- Dados reais em instância local descartável (PHP 7.4, SQLite): rotina com 5 fontes sem erro; Tesouro de 30/10/2026: IPCA+ 2032 a 7,89% acima da inflação, Prefixado 2032 a 15,38%, inflação implícita de 6,94% ao ano contra IPCA esperado de 4,84%. A seção renderizou (seis cartões com faixa visual, Tesouro, imóvel), e o modal de perfil abriu, trocou as faixas ao mudar a tolerância, recusou faixa inválida com mensagem e salvou o perfil válido.

Pendências / ressalvas:
- **Ainda não publicado** (sem mudança de banco; só trocar o `fin_app`).
- As faixas padrão são genéricas e não foram revisadas por profissional habilitado; a tela avisa e deixa editar.
- A indicação é regra simples: não conhece objetivos, prazo, impostos nem bens fora do sistema, não mede o risco de ações, FII e fundos lançados à mão e não calcula marcação a mercado.
- A reserva só considera renda fixa não pré-fixada com liquidez diária e contas positivas.
- Preço de venda de imóveis não existe no sistema (só o retorno mínimo do aluguel).
- Não conferido com a sessão real do usuário nem com os dados reais de produção.

## v1.17.1 — qualidade das notícias do cenário (RN-48a) (build 20261103.11) — 03/11/2026 15:06

**Status: validada com ressalvas.**

Arquivos: `sistema/servicos/CenarioFiltroService.php` (novo), `sistema/servicos/CenarioService.php`, `sistema/assets/js/cenario.js`, `sistema/bootstrap.php`, `tools/ci/mocks_cenario.php`, `tools/ci/testes_cenario.php`, documentação, `config_versao.php`, `config_novidades.php`. Sem alteração de banco (a contagem de descartes vai no JSON do dia).

Problema apontado pelo Thiago: o tema Imóveis trazia notícia de outro país (protesto por moradia em Portugal, compra de casas nos EUA por celebridades) e a leitura usava portais de fofoca ou pouco confiáveis (SB24horas, Tupi FM). Causa: a coleta aceitava qualquer veículo e qualquer assunto que o Google Notícias devolvesse.

Correção em camadas: lista de fontes confiáveis (por domínio, com subdomínios mas sem sufixo parecido, e por nome na falta do domínio; conteúdo patrocinado recusado), filtro de ruído, filtro de país nos temas do Brasil, filtro de tema e descarte pela IA (campo `descartar`), com contagem por motivo guardada e exibida.

Verificado:
- `tools/ci/testes_cenario.php` (PHP 7.4) passou, com os três casos apontados e outros: Portugal na Agência Brasil recusado por país; SB24horas e Tupi FM recusados por fonte, e a matéria do morango recusada por ruído mesmo vinda de fonte aceita; Fed e Wall Street não contam como outro país; o tema internacional aceita o exterior; subdomínio de fonte aceita vale e sufixo falso não; conteúdo patrocinado (Blue Studio) recusado; descarte pela IA com número inexistente ignorado; nada recusado é gravado.
- Feed real do Google Notícias (dados de 03/11/2026), duas rodadas: a primeira mostrou defeitos meus, corrigidos (o padrão `imoveis?` não reconhecia "imóvel" no singular e o tema Imóveis ficava quase vazio; notícias do Brasil com "Midterms" ou "arroba a R$ 400" eram cortadas; conteúdo patrocinado e fofoca de fonte aceita passavam). Na segunda, de 242 manchetes distintas: 85 aceitas, 157 recusadas por fonte, 4 por país (Portugal duas vezes, eleição nos EUA, I bonds dos EUA) e 2 por ruído (mansão de Elvis, Stevie Wonder).
- Rodada completa com o Gemini de verdade (instância local descartável): 52 manchetes gravadas, a IA descartou mais 4, e **Portugal, Ana Castela, "capital do morango" e Presley não foram gravados**. Veículos gravados: Estadão, Valor, CNN Brasil, Agência Brasil, InfoMoney, Money Times, CartaCapital, Poder360, SBT News e similares.

Pendências / ressalvas:
- **Ainda não publicado** (sem mudança de banco; trocar o `fin_app` e refazer a leitura do dia com `cron_cenario.php --forcar`).
- A lista de fontes é uma escolha editorial minha e pode estar estreita ou larga demais (veículos regionais e sites de opinião ficaram de fora; CartaCapital e VEJA entraram); ajusta-se em `CenarioFiltroService.php`.
- Os filtros usam o título: uma manchete de título genérico de fonte aceita pode passar (a IA descarta parte), e o tema Imóveis tem poucas manchetes, porque o feed traz pouca coisa de veículos da lista.
- O resumo do Gemini veio uma vez sem acentos; o prompt agora pede acentuação correta.
- Não conferido com a sessão real do usuário.

## v1.18.0 — cadastro público, administrador único e segurança (RN-50 a RN-53) (build 20261103.12) — 03/11/2026 15:54

**Status: validada com ressalvas.**

Arquivos novos: `sistema/servicos/LimiteService.php`, `sistema/servicos/CadastroPublicoService.php`, `sistema/cadastro.php`, `sql/alteracoes/20261103_cadastro_publico.sql`, `tools/ci/testes_seguranca.php`. Alterados: `PermissaoService.php`, `login.php`, `usuarios.php`, `bootstrap.php`, `api_cenario_atualizar.php`, `investimentos.php`, `IndiceService.php`, `RendaFixaService.php`, `InvestimentoService.php`, `CadastroService.php`, `LancamentoService.php`, `AnexoService.php`, `FaturaPdfService.php`, `ImportacaoService.php`, `RiscoService.php`, `contas.php`, `cartoes.php`, `categorias.php`, `api_projecao.php`, `api_projecao_risco.php`, `api_cenario.php`, `api_cenario_perfil.php`, `api_investimento_painel.php`, `api_resgate_previa.php`, `api_push.php`, `sql/schema.sql`, testes de usuários e de cenário, documentação, `config_versao.php`, `config_novidades.php`.

Decisões do Thiago: cadastro de novos usuários na página inicial com segurança; permissões e nenhuma exposição de dados; usuários não acionam o que gasta recursos do servidor; **o único usuário com privilégio administrativo é o dele**. Decisões de desenho minhas: modo padrão com aprovação; contas novas sem importação por IA (libera caso a caso); sem recuperação de senha por e-mail; modo "aberto" disponível, mas sem verificação de e-mail.

Verificado:
- Todos os conjuntos de testes no PHP 7.4 passaram, incluindo o novo `testes_seguranca.php`, que cobre administrador único (papel `admin` adulterado no banco, permissão de usuários gravada à mão, criação e promoção recusadas, administrador inativo), cadastro (modos, isca, tempo, limites por IP e teto diário, validações de nome, e-mail e senha, resposta igual para e-mail existente, permissões padrão, senha com hash), login (pendente, bloqueio por e-mail e por IP, conta recusada ou inativa), aprovação (só o administrador, recusa, exclusão, importação por IA, lista sem dado financeiro), **isolamento entre dois usuários** (mais de 30 tentativas de um usuário nos dados do outro, e listas, saldo, projeção e exposição sem vazamento), limites (janela, IP, IA por usuário e global, anexos, itens por perfil, movimentos, lançamentos, datas, intervalo da busca no Banco Central e a rotina diária só para quem usa) e regressão estática dos gatilhos.
- **Teste de mutação:** removi de propósito quatro travas (posse em `alternar_efetivado`, `anexo_dados` e `rf_investimento`, e o bloqueio do módulo de usuários) e o teste falhou em cada uma; as travas foram restauradas.
- Os testes encontraram defeitos meus, corrigidos: toda tentativa, inclusive com erro de digitação, gastava a cota de 3 cadastros por hora do IP (agora só conta envio válido, com limite geral folgado à parte); e o teste de teto de lançamentos estourava a memória por comparar inteiro com texto no SQLite.
- Achado que já existia: `indices_garantir()` rodava a cada página, e uma data de aplicação anterior à série do CDI (por exemplo 1900) fazia **cada visita consultar o Banco Central** (até 3 tentativas de 25 s). Corrigido com validação de datas (1995 a 10 anos à frente) e intervalo na busca.
- **Migração validada no MariaDB 10.5 descartável**: com o dono + um segundo `admin` antigo + um editor com permissão de usuários antiga (o segundo `admin` virou editor e a permissão foi removida), segunda execução sem erro, schema novo do zero e banco vazio.
- Em produção há um único usuário (o administrador, `id 1`); a migração o marca como administrador do sistema.

Pendências / ressalvas:
- **Não aplicado em produção**: precisa de backup do banco, aplicar `sql/alteracoes/20261103_cadastro_publico.sql` **antes** de publicar o código, e trocar o `fin_app`.
- Navegador (instância local descartável, PHP 7.4, SQLite): cadastro enviado na página pública (campo isca fora da tela, aviso de aprovação, mensagem de recebimento); a conta pendente tentando entrar recebeu "aguarda a aprovação"; o painel do administrador listou o pedido, mostrou o modo e o limite e a opção "Administrador" ficou desabilitada no formulário de usuário; depois de aprovada, a conta comum entrou e **não tinha** Usuários nem Importações no menu, `usuarios.php` e as importações redirecionaram, "Atualizar agora" devolveu 403, a atualização manual de índices foi recusada (e o botão não aparece), e quem está logado é redirecionado para fora do cadastro. O botão "Atualizar agora" ainda aparecia para a conta comum e passou a ser escondido (a API já recusava). Não foi conferido com a sessão real do usuário em produção.
- Não há verificação de e-mail nem recuperação de senha por e-mail; o administrador não redefine senhas de outros (de propósito). Quem administra o servidor tem acesso técnico aos dados no banco.
- Limites por IP valem para quem está atrás do mesmo endereço; o teto diário global de cadastros pode ser consumido por um atacante com vários IPs.
- Sem política CSP (as telas usam scripts embutidos); HSTS cabe ao Caddy.
- Revisão de isolamento foi feita por leitura das consultas e por teste das funções de serviço; as páginas (formulários) seguem o mesmo padrão `pertence_ao_perfil`, mas não há teste de ponta a ponta de cada formulário.

## v1.18.1 — abas não travam durante a importação por IA (build 20261118.1) — 18/11/2026 13:30

**Status: validada com ressalvas.**

Arquivos: `sistema/bootstrap.php` (novas `sessao_liberar()` e `sessao_reabrir()`), `sistema/importar_fatura.php`, `sistema/importar_extrato.php`, `sistema/api_cenario_atualizar.php`, `config_versao.php`, `config_novidades.php`.

Causa: o PHP trava o arquivo da sessão até o fim da requisição. A leitura de PDF por IA leva até 2 minutos, e qualquer outra aba do mesmo usuário (mesmo cookie de sessão) ficava esperando. Não há mudança de regra de negócio nem de banco.

Verificado:
- Teste em contêiner descartável `php:7.4-cli` com servidor embutido de 4 workers e uma requisição "lenta" de 4 s: **sem liberar a sessão, a segunda requisição esperou 3 s; liberando, respondeu em 0 s.** Ao reabrir, o conteúdo gravado durante a liberação (cache `ia_pares`, mais a chave `flash` gravada depois) foi persistido e o que já existia na sessão foi preservado.
- Em caso de erro na leitura (`try/finally`), a sessão é reaberta antes do `flash()` de erro, então a mensagem não se perde.

Pendências / ressalvas:
- **Publicado em produção em 18/11/2026**: só os arquivos desta versão foram copiados para a pasta do serviço, a imagem anterior ficou com a tag `rollback-1.18.0`, `fin_app` trocado com `up -d --no-deps` (`fin_db` intacto), login responde 200 e a versão 1.18.1 está no contêiner. Ainda não testado com uma fatura real (Apache + sessão longa `FINMANTER` em pasta própria) nem com um PDF real lido pela IA; o mecanismo foi provado com um script de teste, não com a tela de importação de ponta a ponta.
- Outras requisições longas (por exemplo a rotina diária do cenário disparada fora do "Atualizar agora") não foram alteradas por estarem fora do escopo.

## v1.18.2 — Cache-Control no-store e regressão estrutural de APIs (build 20261205.1) — 05/12/2026 10:58

**Status: validada.**

Arquivos: `sistema/servicos/FormatoService.php`, `tools/ci/testes_seguranca.php`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh`: `Sintaxe PHP OK.` (0 erros).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_seguranca.php`: `TODOS OS TESTES PASSARAM`, incluindo emissão de `Cache-Control: no-store` junto a `Content-Type: application/json; charset=utf-8` em `json_out()`, preservação do HTTP `419` em `csrf_exigir()`, validação estrutural `AD-2` nos 9 arquivos `sistema/api_*.php` (`$API_JSON = true` antes de `auth_check.php` e `csrf_exigir()` antes de escrita nos 4 endpoints mutantes) e 5 testes negativos com fixtures citando o arquivo ofensor (incluindo escrita com verbo prefixado e escrita em ramo condicional sem CSRF).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php`: `TODOS OS TESTES PASSARAM`.

Pendências / ressalvas:
- Ainda não publicado na VM de produção; alteração pronta na branch `feat/1-2-seguranca-apis-cache-control`.

## v1.18.3 — endurecimento de bd.php (AD-3) e validação MariaDB 10.5 no CI (build 20261205.2) — 05/12/2026 11:10

**Status: validada com ressalvas.**

Arquivos: `sistema/bd.php`, `tools/ci/testes_bd.php`, `.github/workflows/ci.yml`, `sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `bash tools/ci/validar_repositorio.sh`: `Repositorio OK (664 arquivo(s) rastreado(s) verificado(s)).`
- `bash tools/ci/validar_js_embutido.sh`: `JS embutido OK (10 bloco(s) em 8 arquivo(s)).`
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh`: `Sintaxe PHP OK.` (0 erros).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_bd.php`: `TODOS OS TESTES PASSARAM.` — validou SQLite em memória (`PRAGMA foreign_keys = ON`, sem `SET time_zone`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`), opções MySQL (`PDO::ATTR_TIMEOUT => 2`, `DB_PORT` opcional no DSN, `SET time_zone = '-03:00'` restrito ao ramo `mysql`), relançamento de `PDOException` + `error_log` em CLI sem saída HTML/JSON, e respostas HTTP `503` (JSON com `Cache-Control: no-store` quando `$API_JSON = true` e HTML amigável PT-BR na web) via `php -S` sem vazar DSN, credenciais ou stack trace.
- Contêiner descartável `mariadb:10.5` isolado (removido ao término): `mysqladmin ping` saudável, `sql/schema.sql` aplicado com 0 erros, todos os 9 arquivos `sql/alteracoes/*.sql` executados 2x em ordem lexicográfica com 0 erros SQL, e `SET time_zone = '-03:00'; SELECT @@session.time_zone;` retornou `-03:00`.
- Suítes existentes em `php:7.4-cli`: 13 de 14 suítes (`testes_alocacao`, `testes_cenario`, `testes_dominio`, `testes_extrato`, `testes_fatura_import`, `testes_investimentos`, `testes_p2`, `testes_projecao`, `testes_push`, `testes_reajustes_mobills`, `testes_revisao`, `testes_seguranca`, `testes_usuarios`) passaram com 0 falhas.

Pendências / ressalvas:
- Achado pré-existente fora do escopo em `tools/ci/testes_risco.php` (linha 90): `total investido (bruto de hoje, com o rendimento do pós-fixado)` falhou por margem temporal (`esperado 170000 ± 3000`, `obtido 173011.56` na data de 05/12/2026). Não foi alterado por estar fora do escopo desta story.
- Ainda não publicado na VM de produção nem executado diretamente no GitHub Actions (job `mariadb-10-5` validado localmente em contêiner descartável `mariadb:10.5`).


## v1.18.4 — Endurecimento completo de CI, CSRF em APIs e conexão PDO (build 20261205.3) — 05/12/2026 11:39

**Status: validada.**

Arquivos: `sistema/bd.php`, `sistema/servicos/FormatoService.php`, `tools/ci/extrair_js_embutido.php`, `tools/ci/validar_js_embutido.sh`, `tools/ci/validar_repositorio.sh`, `tools/ci/testes_ci_gates.sh`, `tools/ci/testes_seguranca.php`, `tools/ci/testes_bd.php`, `.github/workflows/ci.yml`, `sistema/documentacao/PADROES_ARQUITETURA_E_CODIGO.md`, `sistema/config_versao.php`, `sistema/config_novidades.php`.

Verificado:
- `bash tools/ci/validar_repositorio.sh`: `Repositorio OK (719 arquivo(s) rastreado(s) verificado(s)).` (extensões case-insensitive, `DB_PASS`/`ERP_DB_PASS`/`MYSQL_*_PASSWORD` monitorados, isenção ampla de `testes_*.php` removida).
- `bash tools/ci/validar_js_embutido.sh`: `JS embutido OK (13 bloco(s) em 9 arquivo(s)).` (varredura recursiva incluindo os 3 blocos de `sistema/servicos/LayoutService.php`, regex `src=`/`type=` protegida contra `data-src=`, checagem PCRE e falha explícita quando `blocos=0`).
- `bash tools/ci/testes_ci_gates.sh`: `TODOS OS TESTES PASSARAM` (6 cenários positivos e negativos para `validar_repositorio.sh` e `validar_js_embutido.sh`).
- `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh`: `Sintaxe PHP OK.` (0 erros).
- Todas as 15 suítes `tools/ci/testes_*.php` em `php:7.4-cli`: **15/15 `TODOS OS TESTES PASSARAM`** (incluindo `testes_risco.php`, testes HTTP reais via `php -S` para `json_out()` e `csrf_exigir()` em `testes_seguranca.php`, e validação de `DB_PORT` não numérico + `try/finally` em `testes_bd.php`).
- Contêiner descartável `mariadb:10.5` + `php:7.4-cli` com `pdo_mysql`: `sql/schema.sql` + 2 passadas em `sql/alteracoes/*.sql` sem erros e smoke test real de `sistema/bd.php` confirmando `driver=mysql`, `@@session.time_zone='-03:00'`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC` e 21 tabelas.
