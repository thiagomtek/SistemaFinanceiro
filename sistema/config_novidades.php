<?php
/**
 * CATALOGO DE NOVIDADES DO SISTEMA FINANCEIRO (CHANGELOG AMIGAVEL)
 *
 * REGRA: toda alteracao registra uma entrada NO TOPO, espelhando versao/build de config_versao.php.
 * A hora deve ser a real da release (America/Sao_Paulo); nunca estimar.
 */

if (!function_exists('sistema_obter_novidades')) {
    function sistema_obter_novidades()
    {
        return array(
            array(
                'versao' => '1.18.46', 'build' => '20261218.05', 'data' => '18/12/2026', 'hora' => '08:22',
                'titulo' => 'Fatura: compras parceladas parecidas deixam de se misturar',
                'destaque' => 'Corrigida a importação de fatura quando há várias compras com o mesmo nome, valor e total de parcelas (ex.: três "SAMSUNG 208,20 em 21x" comprados em dias diferentes). Uma compra nova podia ser tratada como "já lançada" e ficar sem as parcelas futuras. Agora o sistema avisa quando a fatura não fecha com o total do arquivo.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Compras de dias diferentes não se misturam', 'descricao' => 'A série de parcelas agora considera o dia da compra, além do nome, valor e total de parcelas.'),
                        array('titulo' => 'Parcela "já lançada" só vale na mesma fatura', 'descricao' => 'A parcela 10 de uma compra em nov/26 não cobre mais a parcela 10 de outra compra em dez/26.'),
                    )),
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Aviso quando a fatura não fecha', 'descricao' => 'A revisão da importação mostra, antes de confirmar, quanto faltaria para chegar ao total do arquivo; ao confirmar, o resultado destaca o Reajuste de fatura criado.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.45', 'build' => '20261218.04', 'data' => '18/12/2026', 'hora' => '08:09',
                'titulo' => 'Listas abrem com 100 itens por página',
                'destaque' => 'Lançamentos, categorias, cartões e investimentos passam a mostrar 100 itens por página por padrão (antes 10). Você ainda pode escolher 10, 20, 25, 50 ou Todos.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Itens por página', 'descricao' => 'O padrão das listagens mudou de 10 para 100 itens.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.44', 'build' => '20261218.03', 'data' => '18/12/2026', 'hora' => '07:57',
                'titulo' => 'Leitura por IA escolhe o modelo que está respondendo',
                'destaque' => 'Antes de ler um extrato ou fatura, o sistema manda um "oi" a todos os modelos de IA ao mesmo tempo e usa primeiro os que responderam. Modelos fora do ar deixam de atrasar a leitura.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Verificação rápida dos modelos', 'descricao' => 'O "oi" em paralelo leva até 8 segundos e vale por 2 minutos; um modelo que falha na leitura sai da fila até a próxima verificação.'),
                        array('titulo' => 'Tempos menores', 'descricao' => 'Cada tentativa espera no máximo 90 segundos e a leitura inteira no máximo 150 (antes 120 e 180). Entrou mais um modelo rápido de reserva.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.43', 'build' => '20261218.02', 'data' => '18/12/2026', 'hora' => '07:33',
                'titulo' => 'Botão Novidades no rodapé e leitura por IA sem ficar presa',
                'destaque' => 'O rodapé ganhou o botão Novidades, que abre as últimas versões do sistema. A leitura de extratos e faturas por IA agora tem um tempo máximo e, se a IA demorar ou falhar, o sistema avisa em vez de ficar esperando. A tela de revisão também deixou de travar o sistema enquanto a IA decide se uma linha já existe.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-bell', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Botão Novidades no rodapé', 'descricao' => 'Abre uma janela com as versões mais recentes e o que mudou em cada uma; um ponto avisa quando há versão que você ainda não viu neste navegador.'),
                    )),
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Tempo máximo na leitura por IA', 'descricao' => 'Cada leitura tem até 3 minutos no total (antes podia passar de 10) e o envio de vários extratos para de começar novas leituras após 4 minutos.'),
                        array('titulo' => 'Revisão sem travar', 'descricao' => 'A conferência de duplicados pela IA tem limite de 25 segundos e, se falhar, não é repetida a cada clique por 5 minutos.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.42', 'build' => '20261218.01', 'data' => '18/12/2026', 'hora' => '07:23',
                'titulo' => 'Extrato sem linhas duplicadas e pagamento de fatura reconhecido pelo valor',
                'destaque' => 'Se o mesmo extrato for enviado em mais de um arquivo, cada movimentação aparece uma só vez na revisão. Boletos pagos a emissores de cartão (como Bradescard) passam a sugerir o pagamento da fatura de mesmo valor.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Linhas repetidas entre arquivos', 'descricao' => 'Movimentações iguais (mesmo destino, data, descrição e valor) vindas de arquivos diferentes são unificadas, e a tela avisa quantas foram.'),
                        array('titulo' => 'Pagamento de fatura por boleto', 'descricao' => 'Saída com nome de emissor de cartão e valor igual ao total de uma fatura em aberto sugere pagar essa fatura; você ainda pode trocar a ação.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.41', 'build' => '20261213.01', 'data' => '13/12/2026', 'hora' => '16:52',
                'titulo' => 'Ajustes finais do tema escuro',
                'destaque' => 'No tema escuro, as cores das contas ficam legíveis, o botão Cancelar deixa de competir com o principal e as janelas ganham borda.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Cores das contas no escuro', 'descricao' => 'Ícones e bordas das contas ajustam a luminosidade, sem mudar a cor escolhida.'),
                        array('titulo' => 'Botões e janelas', 'descricao' => 'Botão secundário discreto e borda nas janelas no tema escuro.'),
                        array('titulo' => 'Envio de extrato', 'descricao' => 'O campo de arquivo passou a ter nome para leitores de tela.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.40', 'build' => '20261212.01', 'data' => '12/12/2026', 'hora' => '19:05',
                'titulo' => 'Tema escolhido não se perde mais quando o salvamento falha',
                'destaque' => 'Se a rede, a sessão ou o banco falharem ao salvar o tema, a escolha continua valendo neste navegador e é reenviada na próxima tela. Os avisos de sucesso e de falha deixaram de se contradizer.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Escolha de tema preservada', 'descricao' => 'A preferência fica pendente no navegador até o servidor confirmar, e a mensagem de sucesso só aparece depois da confirmação.'),
                        array('titulo' => 'Mensagens de erro corretas', 'descricao' => 'Sessão expirada, banco desatualizado e falha passageira agora têm avisos diferentes.'),
                        array('titulo' => 'Tela sem conexão no tema claro', 'descricao' => 'A tela offline acompanha o tema claro; o indicador de carregamento continua girando devagar com movimento reduzido.'),
                        array('titulo' => 'Anexo de lançamento com nome acessível', 'descricao' => 'O link do anexo passou a ter nome para leitores de tela.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.39', 'build' => '20261211.08', 'data' => '11/12/2026', 'hora' => '17:41',
                'titulo' => 'Lista de avisos com estado vazio padrão e login que mantém o e-mail digitado',
                'destaque' => 'Quando não há avisos, o sino agora mostra o mesmo estado vazio dos demais painéis, nos dois temas. Se o primeiro acesso ou o login falhar, o nome e o e-mail digitados continuam no campo.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Aviso vazio padronizado', 'descricao' => 'A lista de avisos usa o estado vazio canônico, com ícone e texto, também quando não consegue carregar.'),
                        array('titulo' => 'Login mantém os valores digitados', 'descricao' => 'Após um erro de envio, nome e e-mail permanecem preenchidos; a senha nunca é reexibida.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.38', 'build' => '20261211.07', 'data' => '11/12/2026', 'hora' => '17:40',
                'titulo' => 'Acessibilidade: foco visível, movimento reduzido, contraste forçado e nomes para leitores de tela',
                'destaque' => 'Quem navega pelo teclado agora vê um anel de foco de 2px em todos os controles, nos dois temas. Preferências do sistema de movimento reduzido e de contraste forçado são respeitadas, e botões só de ícone, menus e diálogos ganham nome e estado para leitores de tela. O visual do tema claro não muda além do anel de foco.',
                'categorias' => array(
                    array('nome' => 'Acessibilidade', 'icone' => 'fa-universal-access', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Foco visível em todo o sistema', 'descricao' => 'Links, botões, campos, filtros e o menu lateral mostram o anel de foco (azul no claro, azul-claro no escuro, com contraste de pelo menos 3:1) ao navegar com Tab.'),
                        array('titulo' => 'Movimento reduzido e contraste forçado', 'descricao' => 'Com "reduzir movimento" ativo no sistema não há transições; no contraste forçado do Windows o foco e as bordas usam as cores do sistema. A troca de tema anima só fundo e cor em até 150ms.'),
                        array('titulo' => 'Nomes e estados para leitores de tela', 'descricao' => 'Botões só de ícone (editar, excluir, ver, mês anterior/próximo), o menu do usuário, o sino de avisos e os diálogos informam nome, papel e estado; Esc fecha os menus e devolve o foco.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.37', 'build' => '20261211.06', 'data' => '11/12/2026', 'hora' => '17:28',
                'titulo' => 'Gráficos e cores de categoria legíveis nos dois temas',
                'destaque' => 'Os gráficos do dashboard, da projeção e do painel de investimentos agora seguem o tema: cores, grade, eixos, legenda e dicas mudam na hora ao trocar Claro, Escuro ou Automático, sem recarregar. No escuro, cores de categoria muito escuras são clareadas só na exibição; o valor salvo não muda.',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-moon-o', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Gráficos acompanham o tema', 'descricao' => 'Receitas, despesas, patrimônio, saldo e fatias de categoria usam cores próprias de cada tema, e os gráficos são redesenhados ao trocar o tema ou quando o sistema muda no modo Automático.'),
                        array('titulo' => 'Cores de categoria no escuro', 'descricao' => 'Bolinhas e fatias de categoria com pouco contraste sobre o fundo escuro ficam mais claras (mesmo matiz e saturação) até 3:1; no claro vale a cor que você escolheu. A cor guardada na categoria nunca é alterada.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.36', 'build' => '20261211.05', 'data' => '11/12/2026', 'hora' => '17:21',
                'titulo' => 'Tema escuro nos modais, badges, estados e botões; impressão sempre clara',
                'destaque' => 'No tema escuro, as etiquetas de status (badges) usam as cores aprovadas do desenho, o véu atrás dos modais fica mais suave, os diálogos de confirmação e aviso acompanham o tema, campos e botões desabilitados ficam atenuados e a marca de posição das faixas de referência ganha contraste. Ao imprimir, a página sai sempre no tema claro. O tema claro não mudou.',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-moon-o', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Badges e modais no escuro', 'descricao' => 'Badges de sucesso, perigo, alerta, informação e neutro seguem os pares de fundo e texto do desenho; modais têm cabeçalho escuro, corpo e rodapé na superfície do tema e véu rgba(2, 6, 23, 0,7).'),
                        array('titulo' => 'Estados e controles', 'descricao' => 'Campos e botões desabilitados ficam com opacidade reduzida no escuro; o ícone do estado vazio ganha disco visível; a marca da faixa atual tem contraste de 6,5 a 12 contra a trilha.'),
                        array('titulo' => 'Impressão sempre clara', 'descricao' => 'Com o tema escuro ativo, imprimir ou gerar PDF do navegador renderiza as cores do tema claro.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.35', 'build' => '20261211.04', 'data' => '11/12/2026', 'hora' => '17:12',
                'titulo' => 'Tema escuro na base da interface (layout, navegação, cartões, tabelas e campos)',
                'destaque' => 'Escolher Escuro (ou Automático com o sistema no escuro) agora muda a barra superior, o menu lateral, os cartões, as tabelas, os campos e os botões. Modais, avisos e gráficos ainda serão ajustados nas próximas versões; o tema claro não mudou.',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-moon-o', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Cores do tema escuro', 'descricao' => 'Paleta ardósia azulada com contraste calculado (WCAG 2.x AA): barra superior na superfície escura, menu lateral mais escuro, cartões com borda e sem sombra, campos rebaixados e botão primário com texto escuro.'),
                        array('titulo' => 'Modo Automático sem JavaScript', 'descricao' => 'Com o sistema no escuro, a página já abre escura por CSS puro, mesmo sem o script do seletor.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.34', 'build' => '20261211.03', 'data' => '11/12/2026', 'hora' => '17:01',
                'titulo' => 'Seletor de tema (Automático, Claro, Escuro) com preferência salva na conta',
                'destaque' => 'Novo botão de tema na barra superior e nas telas de entrada: a escolha vale na hora e fica gravada na sua conta. As cores do tema escuro chegam nas próximas versões.',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-sliders', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Seletor de tema', 'descricao' => 'Escolha Automático (segue o sistema), Claro ou Escuro na navbar (no celular, dentro do menu do usuário) e nas telas de login e cadastro, com teclado e aviso de confirmação.'),
                        array('titulo' => 'Preferência na conta', 'descricao' => 'A escolha é gravada no usuário (coluna usuarios.tema, SQL de 11/12/2026), abre sem piscar e mantém uma cópia no navegador para uso offline; se não salvar, o tema continua valendo só neste navegador.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.33', 'build' => '20261211.02', 'data' => '11/12/2026', 'hora' => '16:50',
                'titulo' => 'Tokens de cor em financeiro.css e contraste do tema claro',
                'destaque' => 'Preparação do tema escuro: financeiro.css e as telas passam a usar variáveis de cor, e quatro pares de cor do tema claro ficam mais legíveis (padrão WCAG AA).',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-sliders', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Cores por token em financeiro.css e telas', 'descricao' => 'Todas as cores de financeiro.css vêm de var(--...) e os estilos inline de cor estáticos de Cartões, Cenário, Contas, Dashboard, Investimentos e Usuários viraram classes.'),
                        array('titulo' => 'Contraste do tema claro', 'descricao' => 'Texto atenuado, texto primário pequeno, verde e laranja usados como texto ficam mais escuros, e a borda dos campos de formulário fica mais visível (mínimo 3:1).'),
                        array('titulo' => 'Verificação automática de cores', 'descricao' => 'A CI passa a falhar se uma folha de estilo base tiver cor fixa fora do bloco de tokens.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.32', 'build' => '20261211.01', 'data' => '11/12/2026', 'hora' => '16:34',
                'titulo' => 'Base de tokens de cor nas folhas admin_layout e erp_design_system',
                'destaque' => 'Preparação interna para o tema escuro: as cores das folhas base passam a vir de variáveis CSS, sem nenhuma mudança visual.',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-sliders', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Tokens de cor em :root', 'descricao' => 'admin_layout.css declara os tokens semânticos do tema claro (DESIGN.md) e erp_design_system.css os reutiliza; todos os literais hex/rgba foram trocados por var(--...) mantendo exatamente os mesmos valores.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.31', 'build' => '20261206.12', 'data' => '06/12/2026', 'hora' => '21:48',
                'titulo' => 'Feedback visual de estado desabilitado em .erp-switch e .erp-checkbox',
                'destaque' => 'Controles .erp-switch e .erp-checkbox com input:disabled agora exibem opacidade reduzida e cursor not-allowed em importações e modo leitura.',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-sliders', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Estado :disabled em .erp-switch e .erp-checkbox', 'descricao' => 'Adicionado feedback visual em financeiro.css para switches e checkboxes desabilitados (usados em Importar extrato e Importar fatura para usuários leitores ou linhas sem destino).'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.30', 'build' => '20261206.11', 'data' => '06/12/2026', 'hora' => '21:30',
                'titulo' => 'Padronização de tokens (38px, KPIs, .erp-switch, .erp-badge, modais e paginação)',
                'destaque' => 'Controles de filtro e selects de paginação alinhados em 38px com .form-control; paginação inicial de Lançamentos em 10 itens com aviso acima de 5.000 registros; KPIs com .kpi-icone e grade .kpi-grid-5 equilibrada; checkboxes, badges e botões de ação migrados para .erp-checkbox, .erp-switch, .erp-badge e .erp-btn-acao; modais padronizados com #0f172a, .form-grid e proteção de backdrop sobre ERP.confirm.',
                'categorias' => array(
                    array('nome' => 'Interface e Design System', 'icone' => 'fa-sliders', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Filtros em 38px, KPIs e paginação padronizados', 'descricao' => 'Removidas alturas inline de 32px/36px; adicionada grade .kpi-grid-5 responsiva em Cenário e Fatura; .kpi-icone incluído em Dashboard (saldo por conta) e importações; Lançamentos inicia com 10 itens/página e alerta ao exceder 5.000 em "Todos".'),
                        array('titulo' => 'Controles .erp-switch, .erp-checkbox, .erp-badge e .erp-btn-acao', 'descricao' => 'Checkboxes, toggles, badges e botões de ação unificados para os componentes canônicos do ERP em Lançamentos, Projeção, Cenário, Cartões, Categorias, Contas, Investimentos, Usuários, Importações e Login.'),
                        array('titulo' => 'Modais, tabelas e proteção de backdrop', 'descricao' => '#modal-excluir agora usa cabeçalho escuro #0f172a; formulários usam .form-grid; Cartões remove card vazio e #modal-faturas clonado; Usuários ganha table-hover; clique no backdrop não fecha o modal subjacente quando ERP.confirm está aberto.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.29', 'build' => '20261206.10', 'data' => '06/12/2026', 'hora' => '21:19',
                'titulo' => 'Estados vazios canônicos, loading com ERP.btnLoading e tratamento de erro',
                'destaque' => 'Todas as telas e painéis agora usam o componente canônico .erp-empty-state no lugar de .vazio e textos soltos; gráficos zerados do Dashboard exibem estado vazio; ações assíncronas adotam ERP.btnLoading e falhas em api_projecao_risco.php e api_favoritos.php oferecem recuperação ou toast de erro.',
                'categorias' => array(
                    array('nome' => 'Interface e Feedback', 'icone' => 'fa-spinner', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Estados vazios e carregamento padronizados (.erp-empty-state)', 'descricao' => 'Contas, Fatura, Dashboard, Projeção, Cenário, Investimentos, Usuários e revisões de Importação passaram a exibir .erp-empty-state; gráficos ch-rd e ch-proj sem dados substituem o .chart-box por estado vazio.'),
                        array('titulo' => 'Botões com ERP.btnLoading e recuperação de falhas', 'descricao' => 'Projeção, Cenário e importações de extrato/fatura usam ERP.btnLoading; falha em api_projecao_risco.php exibe botão Tentar novamente e falha em api_favoritos.php dispara ERP.toast.error.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.28', 'build' => '20261206.9', 'data' => '06/12/2026', 'hora' => '21:11',
                'titulo' => 'Fluxo de Categorias, permissões em modo leitura e microcopy de Cenário',
                'destaque' => 'Categorias agora pré-seleciona o tipo ao criar, filtra categorias principais por tipo e preserva a hierarquia pai › filha; CTAs e telas de importação respeitam o modo leitura; Cenário omite instruções exclusivas de administrador; Login, Cadastro e Projeção ganharam melhorias de usabilidade.',
                'categorias' => array(
                    array('nome' => 'Interface e Fluxos', 'icone' => 'fa-tags', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Categorização hierárquica e modal inteligente', 'descricao' => 'Em Categorias, "+ Nova categoria" pré-seleciona Receita ou Despesa conforme o card, filtra as opções de categoria principal pelo tipo e remove a ordenação plana que quebrava a hierarquia pai › filha.'),
                        array('titulo' => 'Permissões e modo leitura consistentes', 'descricao' => 'Botões de Importar extrato, Importar fatura, Aplicar em investimento e Perfil e faixas ficam ocultos sem permissão de edição; Importar extrato e Importar fatura exibem aviso de modo leitura e desabilitam controles.'),
                        array('titulo' => 'Cenário, Login, Cadastro e Projeção', 'descricao' => 'Cenário omite a instrução "Atualizar agora" para não-administradores; Login exibe regras de senha no primeiro acesso; Login e Cadastro travam duplo envio com spinner; Projeção organiza notas longas em blocos expansíveis.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.27', 'build' => '20261206.8', 'data' => '06/12/2026', 'hora' => '21:05',
                'titulo' => 'Responsividade mobile e ajuste de sufixos na Projeção',
                'destaque' => 'Corrigida a sobreposição de sufixos multi-palavra (% do CDI e % a.a.) em Projeção, adicionados wrappers .table-responsive e classes fluidas em telas e modais para viewports até 640px, e reposicionamento dinâmico da legenda dos gráficos de rosca no Dashboard.',
                'categorias' => array(
                    array('nome' => 'Interface e Mobile', 'icone' => 'fa-mobile', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Sufixos sem sobreposição em Projeção', 'descricao' => 'Adicionadas classes .fin-field-suffix-lg e .fin-field-suffix-md em financeiro.css para reservar espaço adequado aos sufixos % do CDI e % a.a. sem afetar os demais campos de %.'),
                        array('titulo' => 'Tabelas e formulários fluidos em <= 640px', 'descricao' => 'Tabelas do Dashboard e da matriz de permissões em Usuários envolvidas em .table-responsive, larguras inline substituídas por classes CSS (.campo-busca, .us-col-perm, .pf-input-pct), quebra de linha em cabeçalhos de painel, espaçamento entre botões de notificação em Perfil e padding lateral na tela de login/cadastro.'),
                        array('titulo' => 'Legenda responsiva nos gráficos do Dashboard', 'descricao' => 'Gráficos de rosca de despesas e receitas por categoria agora reposicionam a legenda entre bottom e right ao cruzar 640px.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.26', 'build' => '20261206.7', 'data' => '06/12/2026', 'hora' => '17:05',
                'titulo' => 'Contas personalizadas, favoritos de descrição e painel de desempenho (P3)',
                'destaque' => 'Entregues as 5 funcionalidades P3: cor e ícone customizáveis nas contas, atalho "Adicionar despesa" por conta, favoritos de descrição no modal de lançamentos, rosca de receitas por categoria e painel "Meu desempenho" no dashboard.',
                'categorias' => array(
                    array('nome' => 'Contas e Lançamentos', 'icone' => 'fa-university', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Cor e ícone das contas', 'descricao' => 'Cada conta agora permite escolher cor hexadecimal e ícone em Contas, refletidos nos cards de Contas e no Saldo por conta do Dashboard.'),
                        array('titulo' => 'Atalho Adicionar despesa', 'descricao' => 'Cards de contas ativas exibem o atalho "Adicionar despesa" que abre o modal de lançamentos já pré-preenchido com tipo despesa e a conta selecionada (oculto em modo somente leitura).'),
                        array('titulo' => 'Favoritos de descrição', 'descricao' => 'Novo botão ♥ e pílulas de favoritos no modal de lançamentos para salvar, aplicar e remover descrições frequentes por perfil via api_favoritos.php.'),
                    )),
                    array('nome' => 'Dashboard', 'icone' => 'fa-pie-chart', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Receitas por categoria e Meu desempenho', 'descricao' => 'Novo gráfico de rosca de receitas por categoria e painel "Meu desempenho" com taxa de poupança, resultado efetivado e variações em relação ao mês anterior, com descarte seguro de instâncias Chart.js.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.25', 'build' => '20261206.6', 'data' => '06/12/2026', 'hora' => '16:12',
                'titulo' => 'Alinhamento de UI ao padrão de interface (Story 4.1)',
                'destaque' => 'Adicionados helpers globais em app.js para tooltips com descarte seguro no re-render, ordenação dinâmica por coluna e paginação tripartite (10..100, Todos com limite de 1.000 linhas), além de controles .erp-switch e reforço de escape XSS em investimentos.',
                'categorias' => array(
                    array('nome' => 'Interface e Usabilidade', 'icone' => 'fa-desktop', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Tooltips nos KPIs e descarte seguro', 'descricao' => 'Contas, Cartões, Investimentos e o painel de investimento agora exibem explicações via data-toggle="tooltip", com tooltip("dispose") antes da reinicialização em renderResumo.'),
                        array('titulo' => 'Ordenação por coluna e paginação tripartite', 'descricao' => 'Tabelas de Cartões (cards e modal de faturas), Categorias e Investimentos (carteira, inativos, lotes, projeção e movimentações) suportam ordenação por clique (fa-sort*) e paginação tripartite com limite de segurança de 1.000 linhas em Todos.'),
                        array('titulo' => 'Controles erp-switch e escape XSS', 'descricao' => 'Checkboxes de efetivação em Contas (#tr-ef) e Investimentos (#ap-ef, #rs-ef) convertidos para .erp-switch; dados dinâmicos de #pn-lotes e m.obs em inv_painel.js protegidos contra XSS e valores nulos.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.24', 'build' => '20261206.5', 'data' => '06/12/2026', 'hora' => '13:45',
                'titulo' => 'Modularização de ExtratoService em submódulos coesos (Story 3.1)',
                'destaque' => 'ExtratoService.php foi dividido em três arquivos abaixo de 500 linhas (ExtratoLeituraService.php, ExtratoConciliacaoService.php e fachada ExtratoService.php), preservando 100% das constantes e assinaturas das 44 funções extrato_* sem alterar chamadores.',
                'categorias' => array(
                    array('nome' => 'Arquitetura e Serviços', 'icone' => 'fa-cubes', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Fachada e submódulos de extrato', 'descricao' => 'Extraídas as 13 funções de leitura/IA/OFX para ExtratoLeituraService.php e as 12 funções de montagem/pareamento/conciliação para ExtratoConciliacaoService.php, mantendo ExtratoService.php como fachada compatível via require_once.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.23', 'build' => '20261206.4', 'data' => '06/12/2026', 'hora' => '13:17',
                'titulo' => 'Robustez em serviços, telas/JS, índices SQL, Apache e suíte HTTP (Story 5.4)',
                'destaque' => 'Corrigidos os achados médios/baixos remanescentes nos serviços transacionais, importações/PDF/anexos/XLSX, módulos avançados/crons/PWA e telas/JS; adicionados índices de relação em lancamentos (investimento_id, fatura_id, importacao_id), bloqueio de dotfiles e composer.* no Apache, validação de assets JS e nova suíte de testes HTTP reais.',
                'categorias' => array(
                    array('nome' => 'Serviços e Importações', 'icone' => 'fa-cogs', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Núcleo financeiro e validação', 'descricao' => 'AjusteService valida valores numéricos/competência e usa FOR UPDATE/transação; CadastroService aplica whitelist em limite_entidade_exigir() e filtra cartao_id IS NULL em saldos_por_conta(); CartaoService valida faixa 1..31, posse de conta e evita colisões no deslocamento de parcelas; LancamentoService e LoteService preservam "0", validam rep/fatura_mes/categoria e operam em chunks de 400.'),
                        array('titulo' => 'Importação, PDF, Anexos e XLSX', 'descricao' => 'ExtratoService suporta OFX 1.x SGML com FITID e parse_valor(), emite avisos de truncamento e registra $mov após sucesso; FaturaImportService protege mes_label((string)...) e filtra ignorar=0/ajuste IS NULL; FaturaPdfService checa tempnam/json_encode e limite de 20 MB; AnexoService rejeita arquivo vazio, trava cota em transação e usa basename(); XlsxReaderService resolve ../ e confere tamanho descomprimido real.'),
                    )),
                    array('nome' => 'Módulos Avançados, UI/JS e Infra', 'icone' => 'fa-desktop', 'cor' => '#059669', 'itens' => array(
                        array('titulo' => 'Cenário, Inflação, Índices, Notificações, Projeção e Push', 'descricao' => 'CenarioService usa LIBXML_NONET, deduplica URLs e amostra leituras do mês; InflacaoService guarda divisão por zero/-100% e valores <= 0; IndiceService grava idx_tentativa após sucesso e detecta gaps; NotificacaoService filtra contas ativas e fatura fechada ontem; ProjecaoService remove escrita em leitura; PushService valida 65/16 bytes decodificados e envia todos os avisos.'),
                        array('titulo' => 'Telas, JS, Banco e CI', 'descricao' => 'Corrigidos $volta em lancamentos, % e foco em cartoes/fatura, texto/modo em contas, 5 atrasados + horizonte 60m em index, remover/PDOException em importar_extrato, max() vazio em importar_fatura, limite de 80 chars em categorias, resgate/movs em investimentos, guarda admin em usuarios, guardas DOM em app.js/LayoutService/inv_painel.js, índices em lancamentos, hardening Apache e nova suíte testes_http.php.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.22', 'build' => '20261206.3', 'data' => '06/12/2026', 'hora' => '12:59',
                'titulo' => 'Integridade de extratos, importações, crons CLI e PWA (Story 5.3)',
                'destaque' => 'Criada a tabela extrato_hashes para indexar todos os hashes de operações de extrato (pares entre arquivos, pagamento de fatura, resgate sem conta e rendimento); criação de investimento + posição inicial em extrato_aplicar_posicoes() agora roda em transação PDO; ImportacaoService alinha a contagem de ocorrências de hash entre análise e aplicação; crons CLI protegem $_SESSION sem notices e restauram em finally; manifest.php deriva a URL base dinamicamente e sw.php retorna Response 503 válida offline.',
                'categorias' => array(
                    array('nome' => 'Importações, Crons e PWA', 'icone' => 'fa-shield', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Extratos, posições e planilhas', 'descricao' => 'extrato_executar() e extrato_hashes_existentes() persistem e consultam todos os hashes em extrato_hashes e lancamentos.hash_unico (incluindo pagar_fatura()); extrato_aplicar_posicoes() envolve investimento_salvar() + rf_posicao_inicial() em transação; importar_aplicar() calcula $ocorr no início do loop antes de filtros e mutações.'),
                        array('titulo' => 'Crons CLI e PWA', 'descricao' => 'push_notificar_pendentes() e risco_snapshot_todos() usam $_SESSION ?? [] e restauram em try...finally; manifest.php monta $base dinamicamente via requisicao_https() e Host; sw.php garante Response 503 quando offline sem cache.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.21', 'build' => '20261206.2', 'data' => '06/12/2026', 'hora' => '12:45',
                'titulo' => 'Integridade contábil em lançamentos, cartões, renda fixa, dashboard e alocação (Story 5.2)',
                'destaque' => 'Corrigido avanço de ocorrências em séries fixas diárias > 5000 dias com respeito ao teto por perfil em transação; bloqueada troca de tipo em ajuste=saldo e edição direta de ajuste=fatura; inativação de cartão bloqueada quando houver fatura em aberto ou saldo restante pendente; revalidação de resgate líquido editado, mesma data e IR/IOF proporcionais em Renda Fixa; Dashboard exclui reajustes de saldo e histórico importado e valida meses; Alocação classifica liquidez no vencimento em prazo e calcula reserva pelos meses reais com despesa.',
                'categorias' => array(
                    array('nome' => 'Integridade Contábil e Cálculos', 'icone' => 'fa-calculator', 'cor' => '#059669', 'itens' => array(
                        array('titulo' => 'Lançamentos, recorrências e cartões', 'descricao' => 'recorrencias_gerar() calcula o índice inicial sem teto de 5000, checa LANCAMENTOS_MAX_POR_PERFIL e executa em transação PDO; atualizar_lancamento() bloqueia troca de tipo em ajuste=saldo e edição de ajuste=fatura; cartao_inativar() bloqueia enquanto houver fatura aberta ou ajuste=restante pendente.'),
                        array('titulo' => 'Renda Fixa, Dashboard e Alocação', 'descricao' => 'rf_previa_resgate_liquido() revalida bruto editado contra resgates posteriores; rf_previa_resgate() checa <= $maxDataMov; rf_simular() escala/zera IR e IOF quando o saldo é menor que o resgate; DashboardService aplica sql_sem_reajuste_saldo() e sql_sem_historico() e valida $ym; AlocacaoService classifica liquidez=vencimento como prazo e divide reserva pelos meses reais com despesa (mín. 1).'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.20', 'build' => '20261206.1', 'data' => '06/12/2026', 'hora' => '11:37',
                'titulo' => 'Endurecimento de isolamento por perfil, sessão, APIs e política única de senhas (Story 5.1)',
                'destaque' => 'Corrigido IDOR em importações de extrato/fatura e fallback silencioso de cartão em fatura.php; edição com ID alheio ou inexistente em cartões, contas, categorias e investimentos passa a lançar erro explícito em vez de criar registro novo; auth_check.php valida usuário antes de garantir perfil e expira cookie de sessão; sessao_reiniciar() protege contra sessão inativa; api_cenario_atualizar.php usa lock transacional e headers Allow/Retry-After; política única de 10+ caracteres com cadastro_senha_valida() no primeiro acesso e usuários, mais rate limit na troca de senha.',
                'categorias' => array(
                    array('nome' => 'Segurança e Isolamento', 'icone' => 'fa-shield', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Bloqueio de IDOR e criação silenciosa', 'descricao' => 'importar_extrato.php valida cp, cat e pos_inv com pertence_ao_perfil(); importar_fatura.php valida $_POST[cat]; fatura.php rejeita POST com cartao_id inválido/alheio; cartoes.php, contas.php, categorias.php e InvestimentoService lançam InvalidArgumentException quando $id > 0 não pertence ao perfil.'),
                        array('titulo' => 'Sessão, APIs e política única de senhas', 'descricao' => 'auth_check.php valida ativo/aprovacao/senha_sig antes de garantir_perfil() e expira session_name(); sessao_reiniciar() checa PHP_SESSION_ACTIVE e session_create_id(); api_cenario_atualizar.php usa lock transacional e Allow/Retry-After; login.php e PermissaoService adotam cadastro_senha_valida() (10+ caracteres) e rate limit em perfil_trocar_senha().'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.19', 'build' => '20261205.18', 'data' => '05/12/2026', 'hora' => '19:11',
                'titulo' => 'Resiliência de fetch (debounce/sequência), lote, confirmações e responsividade 360px (Story 7.3)',
                'destaque' => 'Prévia de resgate e projeção usam controle de sequência e debounce evitando respostas fora de ordem; ação em lote e confirmações de exclusão (anexo e extrato) funcionam com bfcache (pageshow); corrigidos overflows horizontais em viewports <= 360px; checkboxes desabilitados ignorados na importação de fatura e formatação numérica protegida contra NaN.',
                'categorias' => array(
                    array('nome' => 'Interface, JS e Mobile', 'icone' => 'fa-mobile', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Controle de concorrência em fetch e proteção de formulários', 'descricao' => 'investimentos.php aplica debounce (200 ms) e seqPrevia na prévia de resgate; projecao.js usa seqProj/seqRisco; lancamentos.js usa requestSubmit() no lote e confirma exclusão de anexo; importar_extrato.php delega data-confirmar-click ao remover arquivo; app.js limpa dataset.confirmado em pageshow.'),
                        array('titulo' => 'Responsividade <= 360px e formatação segura', 'descricao' => 'Grids de investimentos e cenário usam min(100%, ...); filtros de projeção e fatura quebram linha em telas estreitas; importar_fatura.php ignora checkboxes disabled; projecao.js e cenario.js protegem pct()/num() com isFinite.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.18', 'build' => '20261205.17', 'data' => '05/12/2026', 'hora' => '16:51',
                'titulo' => 'Endurecimento de Renda Fixa, Reserva Líquida, Importações/XML e Locks Transacionais (Story 7.2)',
                'destaque' => 'RendaFixaService garante identidade bruto=líquido+IR+IOF em resgate bruto, usa impostos gravados em rf_simular, zera principal de lote zerado por reajuste negativo e bloqueia resgates que inviabilizem resgates futuros/posteriores; AlocacaoService usa saldo líquido na reserva; FaturaImportService apaga anexos após commit; XlsxReader desabilita entity loader e suporta inlineStr rich-text; flash em importar_extrato consolidado; transações e FOR UPDATE em rate limit, usuários e contas.',
                'categorias' => array(
                    array('nome' => 'Investimentos e Alocação', 'icone' => 'fa-line-chart', 'cor' => '#059669', 'itens' => array(
                        array('titulo' => 'Precisão e consistência em Renda Fixa', 'descricao' => 'rf_previa_resgate mantém identidade exata bruto = líquido + IR + IOF e impede resgate que comprometa resgate posterior/agendado; rf_simular considera IR/IOF gravados e zera principal de lotes zerados por reajuste negativo; rf_posicao_inicial e rf_excluir_mov são atômicos.'),
                        array('titulo' => 'Reserva de emergência líquida', 'descricao' => 'alocacao_reserva() passa a somar o saldo líquido após IR/IOF dos investimentos de liquidez diária.'),
                    )),
                    array('nome' => 'Importações, XML e Transações', 'icone' => 'fa-shield', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'XML seguro, anexos pós-commit e avisos preservados', 'descricao' => 'XlsxReaderService desabilita entity loader em PHP 7.4 e lê inlineStr rich-text; FaturaImportService apaga anexos somente após commit; anexo_excluir remove do banco antes do disco; importar_extrato consolida falhas no flash.'),
                        array('titulo' => 'Locks e atomicidade em usuários, contas e limites', 'descricao' => 'usuario_salvar, cadastro_publico_registrar e exclusão de contas usam transações; limite_consumir e login_registrar_falha usam SELECT ... FOR UPDATE no MariaDB.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.17', 'build' => '20261205.16', 'data' => '05/12/2026', 'hora' => '16:46',
                'titulo' => 'Blindagem de fatura parcial, lançamentos de sistema, projeção de contas ativas e anexos pós-commit (Story 7.1)',
                'destaque' => 'Pagamento parcial bloqueia se a fatura seguinte já estiver paga (dentro da transação); saldo restante e reajuste de saldo protegidos contra edição/exclusão/troca de conta indevida; reclassificação de ciclo de cartão preserva séries mensais sem colisão; projeção filtra contas ativas, ignora fatura negativa e alinha investimentos pendentes atrasados; remoção física de anexos movida para pós-commit em cartões e lançamentos.',
                'categorias' => array(
                    array('nome' => 'Integridade Financeira e Projeção', 'icone' => 'fa-shield', 'cor' => '#059669', 'itens' => array(
                        array('titulo' => 'Faturas, séries e lançamentos de sistema', 'descricao' => 'pagar_fatura() valida fatura atual e seguinte dentro da transação; ajuste=\'restante\' e ajuste=\'saldo\' protegidos em LancamentoService e LoteService; cartao_atualizar() preserva espaçamento mensal em séries parceladas/fixas sem distorcer recorrências não-mensais.'),
                        array('titulo' => 'Projeção e atomicidade de anexos', 'descricao' => 'ProjecaoService filtra contas ativas em pendentes/realizado/avulsos, ignora faturas negativas e alinha rf_movs(..., false) com saldo_investimentos_por_dia(); anexos em reabrir_fatura, cartao_inativar, excluir cartão e excluir_lancamento são apagados do disco apenas após commit.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.16', 'build' => '20261205.15', 'data' => '05/12/2026', 'hora' => '16:33',
                'titulo' => 'Correção da expiração do cookie FINMANTER no logout e header Allow em api_cenario_perfil (Story 6.1)',
                'destaque' => 'Corrigido warning de constante indefinida em logout.php garantindo a expiração real do cookie FINMANTER ao sair, e adicionado header Allow: POST na resposta HTTP 405 de api_cenario_perfil.php.',
                'categorias' => array(
                    array('nome' => 'Segurança e Sessão', 'icone' => 'fa-sign-out', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Expiração real do cookie FINMANTER no logout', 'descricao' => 'Substituída constante indefinida por \'FINMANTER\' em logout.php, eliminando warning no log do servidor e garantindo limpeza do marcador de sessão longa.'),
                        array('titulo' => 'Header Allow em HTTP 405', 'descricao' => 'api_cenario_perfil.php envia Allow: POST ao rejeitar requisições fora de POST.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.15', 'build' => '20261205.14', 'data' => '05/12/2026', 'hora' => '16:28',
                'titulo' => 'Resiliência de notificações/push, HTTP 405 em APIs, logout seguro e Apache (Story 5.2)',
                'destaque' => 'Cron de notificações/push isola falhas por usuário e trata colisões concorrentes; assinaturas push limitadas a 10 aparelhos por usuário com hosts FCM restritos e rate limit 429; APIs validam método HTTP com 405 + Allow; permissões tratam PUT/PATCH/DELETE como escrita; logout migra para POST+CSRF expirando cookies sem 419 em sessão expirada; Apache bloqueia sistema/certs/ e chaves/certificados.',
                'categorias' => array(
                    array('nome' => 'Segurança e Resiliência', 'icone' => 'fa-lock', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Notificações e Web Push resilientes', 'descricao' => 'NotificacaoService trata colisão SQLSTATE 23000; push_notificar_pendentes() isola exceções por usuário e restaura $_SESSION em finally; PUSH_HOSTS_PERMITIDOS restrito a fcm/android.googleapis.com; limite de 10 aparelhos por usuário e rate limit 429 em api_push.php.'),
                        array('titulo' => 'HTTP 405, permissões e logout seguro', 'descricao' => 'Endpoints api_*.php retornam HTTP 405 com header Allow para métodos não suportados; permissao_exigir_pagina() cobre PUT/PATCH/DELETE; botão Sair convertido em formulário POST com CSRF expirando FINSESSID e FINMANTER; Apache bloqueia sistema/certs/ e extensões .pem/.key/.crt/.p12/.pfx.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.14', 'build' => '20261205.13', 'data' => '05/12/2026', 'hora' => '16:20',
                'titulo' => 'Travas e atomicidade em lote, agrupamento de cartão, escopo perfil_id e FormatoService (Story 5.1)',
                'destaque' => 'Ações em lote agora protegem transferências de investimento e categorias de ajuste, com exclusão atômica reentrante e remoção de anexos apenas após commit; agrupamento de cartão em Lançamentos alinha total ao KPI com sql_sem_restante; escopo perfil_id reforçado em subqueries/auxiliares; mes_label e add_dias endurecidos; documentação alinhada à regra de créditos/ajustes negativos de fatura.',
                'categorias' => array(
                    array('nome' => 'Integridade e Domínio', 'icone' => 'fa-shield', 'cor' => '#059669', 'itens' => array(
                        array('titulo' => 'Lote atômico e travas de integridade', 'descricao' => 'lote_aplicar() bloqueia troca de conta em transferências de investimento e alteração de categoria em lançamentos de ajuste; exclusão em lote usa transação reentrante e remove arquivos de anexos somente após commit bem-sucedido.'),
                        array('titulo' => 'Agrupamento de cartão e escopo por perfil', 'descricao' => 'Linha agrupada por cartão em Lançamentos aplica sql_sem_restante() para bater com o KPI; modal de transferência em Contas lista apenas contas ativas; reforçado filtro perfil_id em subqueries de categorias, contas e cartões.'),
                        array('titulo' => 'FormatoService e documentação', 'descricao' => 'mes_label() valida formato YYYY-MM com modificador /D sem gerar warning; add_dias() usa DateTimeImmutable preservando horário de verão; DICIONARIO_DADOS.md e DOCUMENTACAO_TECNICA.md atualizados para créditos/estornos e ajustes negativos de fatura.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.13', 'build' => '20261205.12', 'data' => '05/12/2026', 'hora' => '16:14',
                'titulo' => 'Correções de UX Desktop/Mobile, z-index entre modais e formatação segura (Story 4.2)',
                'destaque' => 'Badge e dropdown de notificações corrigidos no mobile; ERP.confirm/ERP.alert ficam acima de .fin-modal com focus trap e Escape seguros; ordem CSS ajustada com responsividade mobile de modais; tabela de categorias responsiva com estado vazio; brl() e dataBR() protegidos contra nulos/NaN e window.alert substituído por ERP.toast.',
                'categorias' => array(
                    array('nome' => 'Interface e Mobile', 'icone' => 'fa-mobile', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Notificações, modais e responsividade mobile', 'descricao' => 'Badge do sino visível em <= 640px; dropdown de notificações encaixado na viewport 360px; .modal.erp-modal elevado para z-index 2700 com Escape/Tab respeitando o diálogo de topo; erp_design_system.css carregado antes de financeiro.css e tabela de categorias com .table-responsive e .erp-empty-state.'),
                        array('titulo' => 'Resiliência JS e gráficos mobile', 'descricao' => 'brl() protege contra NaN/undefined; dataBR() valida ISO retornando — quando ausente; rosca #ch-cat usa legenda inferior em telas < 640px; lancamentos.js usa ERP.toast em vez de window.alert.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.12', 'build' => '20261205.11', 'data' => '05/12/2026', 'hora' => '16:08',
                'titulo' => 'Importações atômicas, correção de IDOR, anti-Zip Bomb, senha PDF e anexos seguros (Story 3.2)',
                'destaque' => 'Importação de extratos agora grava hash_unico dentro da transação (sem duplicados órfãos), bloqueia IDOR em investimento_movs e debita o valor real do extrato ao pagar fatura; XlsxReader bloqueia Zip Bomb em workbook.xml/orçamento global; arquivo de senha PDF é apagado imediatamente após qpdf; anexos validam MIME real e enviam Cache-Control: no-store e CSP.',
                'categorias' => array(
                    array('nome' => 'Importações e Segurança', 'icone' => 'fa-shield-alt', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Extratos, Faturas e Planilhas atômicos e sem IDOR', 'descricao' => 'extrato_executar() e fatura_importar_itens() rodam em transação atômica com transações reentrantes; extrato_candidatos() filtra investimentos por perfil_id; pagar_fatura via extrato usa o valor real; importações validam categorias.tipo (RN-29) e faturas pagas.'),
                        array('titulo' => 'Anti-Zip Bomb, limpeza imediata de senha PDF e anexos', 'descricao' => 'XlsxReader limita workbook.xml, .rels, 30 abas e 50 MB globais; FaturaPdfService apaga o arquivo de senha em finally logo após qpdf; AnexoService valida MIME via finfo e anexo.php envia Cache-Control: no-store, CSP restritiva e RFC 6266.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.11', 'build' => '20261205.10', 'data' => '05/12/2026', 'hora' => '16:01',
                'titulo' => 'Endurecimento de sessão, política de senhas e cota de IA anti-DoS (Story 3.1)',
                'destaque' => 'Troca/redefinição de senha agora invalida imediatamente outras sessões ativas (inclusive sessões longas); troca de senha exige a mesma política forte do cadastro; cota individual de IA é validada antes da global; sessao_configurar(false) restaura save_path; X-Forwarded-Proto normalizado; rate limit contra enumeração de e-mails e JSON_HEX_TAG em flash().',
                'categorias' => array(
                    array('nome' => 'Segurança e Sessão', 'icone' => 'fa-shield-alt', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Invalidação de sessões e política de senha unificada', 'descricao' => 'auth_check.php exige assinatura senha_sig e aprovacao=\'aprovado\' (invalidando sessões antigas após troca/redefinição de senha); perfil_trocar_senha() aplica cadastro_senha_valida() (mínimo 10 caracteres, DEC-005).'),
                        array('titulo' => 'Cota de IA anti-DoS, rate limit e XSS em flash()', 'descricao' => 'ia_cota_consumir() valida a cota individual antes da global; perfil_salvar_dados() limita trocas repetidas de e-mail; LayoutService usa JSON_HEX_TAG em flash(); bootstrap.php normaliza X-Forwarded-Proto e restaura session_save_path.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.10', 'build' => '20261205.9', 'data' => '05/12/2026', 'hora' => '15:56',
                'titulo' => 'Correções de Risco, Alocação e Inflação pessoal (Story 2.2)',
                'destaque' => 'Risco de liquidez agora considera apenas investimentos de liquidez diária; carteiras 100% isentas não sofrem IR fictício de 17,5%; reserva de 6 meses não sofre transbordo em dias 29–31; trava de reserva vale no teto da faixa e cesta/recorrentes de inflação consideram subcategorias e despesas fixas no cartão.',
                'categorias' => array(
                    array('nome' => 'Risco, Alocação e Inflação', 'icone' => 'fa-shield-alt', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Risco de liquidez diária e carteira isenta', 'descricao' => 'RiscoService usa apenas investimentos de liquidez diária ($i[\'liquido\']) para avaliar cobertura de saldo negativo e pondera alíquota fallback pela parcela tributável.'),
                        array('titulo' => 'Alocação e inflação pessoal', 'descricao' => 'alocacao_reserva() usa add_meses sem transbordo em dias 29–31; trava de reserva cobre o teto da faixa; faixas arredondadas cabem em VARCHAR(255); cesta de inflação mapeia subcategorias via pai_id e recorrentes incluem cartão (DEC-007).'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.9', 'build' => '20261205.8', 'data' => '05/12/2026', 'hora' => '15:49',
                'titulo' => 'Consistência contábil de Renda Fixa e Patrimônio (Story 2.1)',
                'destaque' => 'Resgate pelo valor líquido agora garante bruto = líquido + IR + IOF ao centavo em todos os cenários; aplicações/resgates pendentes não duplicam nem somem no patrimônio; rendimentos negativos não geram saldo bruto negativo e posição inicial alcança a faixa de IR de 15%.',
                'categorias' => array(
                    array('nome' => 'Investimentos e Patrimônio', 'icone' => 'fa-line-chart', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Resgate líquido e patrimônio consistente', 'descricao' => 'rf_previa_resgate_liquido() preserva bruto = líquido + IR + IOF inclusive dentro da tolerância de 2%; rf_movs() exclui movimentos pendentes (efetivado=0 até hoje) do saldo realizado mantendo consistência com projeções futuras.'),
                        array('titulo' => 'Proteção contra saldo negativo e IR de 15%', 'descricao' => 'rf_simular() aplica piso 0,00 em lotes com rendimento/reajuste negativo maior que o saldo; rf_posicao_inicial() busca até 750 dias para alcançar a alíquota regressiva de 15% (>720 dias).'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.8', 'build' => '20261205.7', 'data' => '05/12/2026', 'hora' => '15:44',
                'titulo' => 'Fatura negativa, consistência de saldo previsto, ajustes atômicos e pagamento robusto (Story 1.3)',
                'destaque' => 'Faturas com saldo negativo (estornos maiores que compras) não somam mais saldo fictício na conta nem travam como vencidas; saldo previsto de contas e por dia agora batem mesmo com efetivados futuros; saldos normalizam centavos (sem -R$ 0,00); ajustes rodam em transação e pagar_fatura valida data/conta ativa e concorrência.',
                'categorias' => array(
                    array('nome' => 'Integridade Financeira', 'icone' => 'fa-shield-alt', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Fatura negativa e consistência de saldos', 'descricao' => 'Faturas abertas com total <= 0 não são descontadas/creditadas em contas, não ficam presas como fatura corrente e não exibem botão Pagar; saldos_previstos_por_conta() usa a mesma fórmula de saldo_previsto_por_dia() com efetivados futuros; arredondar_moeda() elimina -R$ 0,00.'),
                        array('titulo' => 'Ajustes atômicos e pagar_fatura() endurecido', 'descricao' => 'reajustar_saldo() e ajustar_fatura() rodam em transação reentrante removendo reajustes duplicados; pagar_fatura() valida data via parse_data(), exige conta ativa e converte colisão concorrente em mensagem amigável.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.7', 'build' => '20261205.6', 'data' => '05/12/2026', 'hora' => '15:39',
                'titulo' => 'Parcelamento e recorrências em cartão sem duplicar fatura e edição segura de cartão (Story 1.2)',
                'destaque' => 'Parcelamentos e séries fixas mensais/anuais no cartão agora avançam em faturas consecutivas mesmo em viradas de mês (28–31); inativar cartão/conta encerra séries fixas; editar cartão só reclassifica compras quando o ciclo muda e nunca move itens para fatura já paga.',
                'categorias' => array(
                    array('nome' => 'Integridade Financeira', 'icone' => 'fa-shield-alt', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Faturas consecutivas e bloqueio de parcela zerada', 'descricao' => 'Compras parceladas e séries fixas em cartão em dias 28–31 não duplicam nem pulam faturas; fatura manual respeita periodicidade anual/semanal/diária; parcelamento com valor menor que R$ 0,01 por parcela é recusado.'),
                        array('titulo' => 'Séries fixas e edição segura de cartão', 'descricao' => 'Inativar cartão encerra séries fixas; recorrencias_gerar() ignora cartões e contas (origem/destino) inativos; excluir última ocorrência ou série fixa encerra a série; cartao_atualizar() preserva faturas manuais ao editar nome/limite e nunca move compras para fatura paga.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.6', 'build' => '20261205.5', 'data' => '05/12/2026', 'hora' => '15:34',
                'titulo' => 'Proteção anti-duplo clique, tratamento de sessão em APIs e PWA dinâmico (Story 4.1)',
                'destaque' => 'Formulários financeiros e confirmações ERP.confirm agora bloqueiam duplo clique sem perder parâmetros de botões nomeados; chamadas fetch tratam sessão expirada (401) e CSRF (419); URLs de notificações validam esquema/origem e o Service Worker usa origem dinâmica.',
                'categorias' => array(
                    array('nome' => 'Confiabilidade e Segurança Frontend', 'icone' => 'fa-shield-alt', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Anti-duplo clique global e ERP.confirm', 'descricao' => 'Envios POST financeiros e confirmações agora bloqueiam reenvios duplicados, preservando name=value do submitter e restaurando botões ao voltar pelo histórico.'),
                        array('titulo' => 'Sessão expirada em fetch, URLs seguras e Service Worker dinâmico', 'descricao' => 'finFetchJson trata 401/419/HTML de login em Projeção, Cenário, Investimentos, Notificações e Push; links de notificações validam esquema e origem (/sistema/); domínio hardcoded removido de app.js e sw.php (DEC-004).'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.5', 'build' => '20261205.4', 'data' => '05/12/2026', 'hora' => '15:26',
                'titulo' => 'Imutabilidade de faturas já pagas e reabertura atômica (Story 1.1)',
                'destaque' => 'Faturas já pagas agora ficam protegidas contra criação, edição, exclusão individual/em lote e extensão automática de recorrências; créditos/estornos negativos preservam o sinal ao editar; reabrir fatura agora roda em transação e bloqueia quando a fatura seguinte com saldo restante já está paga.',
                'categorias' => array(
                    array('nome' => 'Integridade Financeira', 'icone' => 'fa-shield-alt', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Faturas pagas protegidas', 'descricao' => 'Criar, editar, mover ou excluir lançamentos (individual, série ou lote) em fatura já paga é bloqueado exigindo reabrir a fatura antes; recorrências fixas também não injetam itens em faturas pagas e a tela de fatura oculta ações de ajuste quando quitada.'),
                        array('titulo' => 'Reabertura atômica e preservação de créditos', 'descricao' => 'reabrir_fatura() executa em transação, remove anexos do lançamento de pagamento e impede reabrir uma fatura parcial se a fatura seguinte que recebeu o saldo restante já estiver paga; editar créditos/estornos negativos em fatura aberta preserva o sinal negativo.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.4', 'build' => '20261205.3', 'data' => '05/12/2026', 'hora' => '11:39',
                'titulo' => 'Endurecimento completo dos portões de CI, CSRF em APIs e conexão PDO',
                'destaque' => 'Fechamento de todos os achados da retrospectiva do épico de CI e segurança: respostas 419 de CSRF em JSON com no-store, limpeza de buffer no HTTP 503 de banco, validação recursiva de JS embutido (incluindo LayoutService), testes negativos automatizados e smoke test real de bd.php no MariaDB 10.5.',
                'categorias' => array(
                    array('nome' => 'Segurança e Qualidade (CI)', 'icone' => 'fa-shield-alt', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'CSRF 419 em JSON e HTTP 503 protegido', 'descricao' => 'csrf_exigir() agora emite Cache-Control: no-store e responde JSON {"erro":"..."} com HTTP 419 quando $API_JSON está ativo; bd.php limpa buffers ativos antes do HTTP 503, valida DB_PORT numérico e trata falhas de SQLite no mesmo bloco seguro.'),
                        array('titulo' => 'Cobertura real de CI e MariaDB 10.5', 'descricao' => 'extrair_js_embutido.php agora varre sistema/ recursivamente (13 blocos em 9 arquivos), validar_repositorio.sh amplia detecção de credenciais e extensões case-insensitive, testes_ci_gates.sh garante regressão negativa no CI e o job mariadb-10-5 testa a conexão real de sistema/bd.php.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.3', 'build' => '20261205.2', 'data' => '05/12/2026', 'hora' => '11:10',
                'titulo' => 'Conexão ao banco endurecida e validação MariaDB 10.5 no CI',
                'destaque' => 'A conexão com o MariaDB agora aplica tempo limite curto, fuso horário de Brasília (-03:00) e respostas HTTP 503 padronizadas sem expor detalhes internos; o CI passou a validar o schema e a idempotência das migrações em MariaDB 10.5 real.',
                'categorias' => array(
                    array('nome' => 'Estabilidade e Segurança', 'icone' => 'fa-shield-alt', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Conexão PDO endurecida (AD-3)', 'descricao' => 'sistema/bd.php agora configura PDO::ATTR_TIMEOUT de 2 segundos, executa SET time_zone = \'-03:00\' no MariaDB e trata falhas de conexão com HTTP 503 em JSON (com Cache-Control: no-store) para APIs, HTML amigável na web e relançamento de exceção em CLI, sem vazar credenciais ou DSN.'),
                        array('titulo' => 'Validação de schema e migrações no MariaDB 10.5', 'descricao' => 'O workflow de CI ganhou o job mariadb-10-5, que sobe um MariaDB 10.5 com healthcheck, aplica sql/schema.sql e executa todos os scripts de sql/alteracoes/*.sql duas vezes para garantir idempotência.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.2', 'build' => '20261205.1', 'data' => '05/12/2026', 'hora' => '10:58',
                'titulo' => 'Respostas de API sem cache e validação estrutural de segurança',
                'destaque' => 'Todas as respostas JSON agora instruem o navegador e proxies a não armazenar dados financeiros em cache, e os testes de segurança passaram a verificar automaticamente o contrato de cada API.',
                'categorias' => array(
                    array('nome' => 'Segurança', 'icone' => 'fa-lock', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Cabeçalho Cache-Control: no-store em json_out()', 'descricao' => 'As respostas JSON emitidas por json_out() agora incluem Cache-Control: no-store junto ao Content-Type, evitando cache indevido de dados financeiros.'),
                        array('titulo' => 'Regressão estrutural das APIs no CI', 'descricao' => 'A suíte de segurança agora valida automaticamente que todos os endpoints api_*.php definem $API_JSON = true antes de auth_check.php e exigem CSRF antes de qualquer escrita em mutações.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.1', 'build' => '20261118.1', 'data' => '18/11/2026', 'hora' => '13:30',
                'titulo' => 'Outras abas não travam mais durante a importação por IA',
                'destaque' => 'Enquanto uma fatura ou extrato era lido pela IA (1 a 2 minutos), abrir outra aba ficava esperando. Agora o sistema segue funcionando normalmente nas outras abas.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-bug', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Abas travadas na importação', 'descricao' => 'A leitura de fatura e de extrato por IA, e o "Atualizar agora" do cenário, seguravam a sessão do usuário até terminar, e as outras abas aguardavam na fila. A sessão agora é liberada antes do trabalho demorado e retomada ao final, sem perder os avisos nem o resultado.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.18.0', 'build' => '20261103.12', 'data' => '03/11/2026', 'hora' => '15:54',
                'titulo' => 'Cadastro de novos usuários na tela de entrada, com segurança',
                'destaque' => 'A tela de entrada ganhou "Criar conta". Cada pessoa cadastrada tem dados próprios e isolados, e só o administrador do sistema aprova, administra e aciona o que gasta recursos do servidor.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-star', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Criar conta', 'descricao' => 'Página pública de cadastro com três modos definidos pelo administrador (fechado, com aprovação ou aberto), campo isca contra robôs, tempo mínimo de preenchimento, limite por endereço IP, teto diário e senha forte. O padrão é com aprovação.'),
                        array('titulo' => 'Administrador único', 'descricao' => 'Só o seu usuário tem privilégio administrativo. Ninguém mais pode ser administrador nem abrir Usuários e permissões, mesmo que o banco diga o contrário. Quem se cadastra nasce sem importação por IA, que você libera caso a caso.'),
                        array('titulo' => 'Aprovação de cadastros', 'descricao' => 'Em Usuários e permissões, o painel Cadastro público mostra quem aguarda, aprova ou recusa, libera a importação por IA, inativa ou reativa e define o modo e o limite diário. A lista não mostra nenhum dado financeiro.'),
                    )),
                    array('nome' => 'Segurança', 'icone' => 'fa-lock', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Gatilhos de recurso só para o administrador', 'descricao' => '"Atualizar agora" do cenário e a atualização manual de índices exigem o administrador do sistema. Leituras por IA têm cota diária por usuário e global; telas de cálculo pesado têm limite de uso por usuário; há tetos de contas, cartões, investimentos, movimentações, lançamentos e anexos por perfil.'),
                        array('titulo' => 'Consulta ao Banco Central a cada página', 'descricao' => 'Uma data de aplicação muito antiga fazia cada página consultar o Banco Central (até 3 tentativas de 25 s). Agora datas fora de 1995 até 10 anos à frente são recusadas e a busca respeita um intervalo.'),
                        array('titulo' => 'Login mais firme', 'descricao' => 'Além do bloqueio por e-mail e IP, um endereço com 30 falhas em e-mails diferentes é bloqueado, e conta pendente, recusada ou inativa não revela a situação a quem erra a senha.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.17.1', 'build' => '20261103.11', 'data' => '03/11/2026', 'hora' => '15:06',
                'titulo' => 'Notícias do cenário: só fontes confiáveis, do Brasil e de economia',
                'destaque' => 'A leitura diária das notícias passou a recusar portais de fofoca e pouco confiáveis, matérias de outros países em temas do Brasil e assuntos que não são de economia.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-bug', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Fontes confiáveis', 'descricao' => 'Só entram manchetes de veículos de uma lista de fontes (Valor, InfoMoney, Estadão, Folha, CNN Brasil, Agência Brasil, Reuters, Money Times e outros). Blogs, redes sociais, portais regionais, sites partidários e conteúdo patrocinado ficam de fora.'),
                        array('titulo' => 'Brasil e economia', 'descricao' => 'Nos temas do Brasil, matéria sobre outro país só entra se tratar também do Brasil, e entretenimento, celebridades e turismo são descartados. O tema Cenário internacional continua aceitando o exterior.'),
                        array('titulo' => 'IA também descarta', 'descricao' => 'A IA recebe a ordem de apontar manchetes que não tratam do tema, e elas não são usadas. A tela mostra quantas manchetes foram descartadas e por quê.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.17.0', 'build' => '20261103.10', 'data' => '03/11/2026', 'hora' => '14:55',
                'titulo' => 'Sugestões por classe de ativo (fase 3): ações, renda fixa de prazo, imobiliário, dólar e reserva',
                'destaque' => 'A tela Cenário e risco compara o que você tem em cada classe com a sua faixa de referência e com o momento (juros, inflação, Tesouro e notícias), sem indicar produtos.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-star', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Sugestões por classe', 'descricao' => 'Seis classes (pós-fixado e caixa, renda fixa de prazo, ações, imobiliário, exterior e dólar, outros), cada uma com a posição atual, a faixa de referência, os fatores do momento com o motivo e uma indicação: aumentar, manter, reduzir ou aguardar.'),
                        array('titulo' => 'Reserva de emergência primeiro', 'descricao' => 'Calcula quantos meses de despesas você tem em liquidez diária. Com a reserva abaixo do alvo, a tela não sugere aumentar risco.'),
                        array('titulo' => 'Perfil e faixas editáveis', 'descricao' => 'Você escolhe a tolerância a risco (conservador, moderado ou arrojado), a reserva alvo e ajusta as faixas de cada classe. As faixas padrão são só um ponto de partida.'),
                        array('titulo' => 'Tesouro e imóvel para aluguel', 'descricao' => 'Mostra as taxas atuais do Tesouro IPCA+ e Prefixado e a inflação implícita entre eles, e quanto o aluguel precisa render para um imóvel empatar com a renda fixa depois do imposto.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.16.0', 'build' => '20261103.9', 'data' => '03/11/2026', 'hora' => '14:44',
                'titulo' => 'Cenário e risco: inflação, dólar, notícias do dia e histórico de risco (fase 2)',
                'destaque' => 'Nova tela Cenário e risco: nível de risco do patrimônio em seis dimensões, juro real, inflação percebida, sinal sobre dolarizar e a leitura diária das notícias, com histórico mensal.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-star', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Risco consolidado', 'descricao' => 'Juros, inflação, moeda, concentração, liquidez e cenário externo, cada uma com nível de 1 a 5 e o motivo com números, e um nível geral.'),
                        array('titulo' => 'Inflação real e percebida', 'descricao' => 'IPCA, INPC, Focus e juro real (CDI menos IPCA); itens do IPCA que sobem acima do índice (aluguel, plano de saúde, carro, passagem aérea...), reajustes dos seus gastos recorrentes e o IPCA da sua cesta.'),
                        array('titulo' => 'Dolarização', 'descricao' => 'Mostra quanto do patrimônio está em dólar e um sinal explicado (fatores a favor e contra) sobre comprar dólar ou investir no exterior. Em Investimentos há o novo campo Exposição cambial.'),
                        array('titulo' => 'Notícias do dia e histórico', 'descricao' => 'Todo dia o sistema coleta manchetes de juros, inflação, fiscal, política, câmbio, bolsa, imóveis e exterior, e uma IA resume e classifica o risco, sem receber nenhum dado seu. Cada mês fecha com o que aconteceu e o que se esperava, para comparar passado, presente e futuro.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.15.0', 'build' => '20261103.8', 'data' => '03/11/2026', 'hora' => '14:08',
                'titulo' => 'Projeção: risco do patrimônio frente à Selic (fase 1)',
                'destaque' => 'A Projeção mostra quanto o patrimônio ao fim do horizonte muda se a Selic cair ou subir 2 e 4 pontos percentuais, e como cada investimento reage.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-star', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Cenários de Selic', 'descricao' => 'Cinco cenários (Selic -4, -2, base, +2 e +4 p.p.) rodam a mesma projeção com o CDI deslocado e mostram o patrimônio ao fim, a diferença em R$ e em %, o rendimento no período e quanto cada 1 p.p. de Selic vale para o seu patrimônio.'),
                        array('titulo' => 'Exposição da carteira', 'descricao' => 'Mostra quanto do investido é pós-fixado, pré-fixado, poupança ou manual e como cada tipo reage à Selic, e a concentração por instituição com o uso do limite de R$ 250 mil do FGC.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.14.6', 'build' => '20261103.7', 'data' => '03/11/2026', 'hora' => '13:56',
                'titulo' => 'Projeção: rendimento esperado das aplicações, mês a mês, em R$',
                'destaque' => 'O detalhe mês a mês ganhou a coluna Rendimento, com quanto as aplicações devem render em cada mês, em reais.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Coluna Rendimento', 'descricao' => 'Mostra o rendimento bruto esperado no mês: os investimentos de hoje rendem pelo CDI e pelo % de cada um, e a sobra investida rende pelo % do CDI escolhido. Aplicar e resgatar não contam como rendimento, e o IR e o IOF só são cobrados no resgate. Passando o mouse, aparece a parte que vem dos aportes da sobra.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.14.5', 'build' => '20261103.6', 'data' => '03/11/2026', 'hora' => '13:53',
                'titulo' => 'Projeção: opção da média de gastos avulsos no filtro e explicação de como ela é calculada',
                'destaque' => 'A opção de incluir a média de gastos avulsos ganhou um campo no mesmo formato dos demais filtros, e a tela mostra o valor da média e como ela é calculada.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Opção da média alinhada ao filtro', 'descricao' => 'O checkbox saiu solto na linha e virou o campo "Média de gastos avulsos", com rótulo e caixa na mesma altura dos outros filtros.'),
                        array('titulo' => 'Como a média é calculada', 'descricao' => 'Abaixo do filtro, uma faixa mostra a média mensal de despesas e receitas avulsas e, ao abrir, explica os 3 meses considerados, o que entra, o que fica de fora e como a média é somada em cada mês. O cálculo não mudou.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.14.4', 'build' => '20261103.5', 'data' => '03/11/2026', 'hora' => '13:48',
                'titulo' => 'Projeção: o resultado do mês não conta mais o que você aplica em investimentos',
                'destaque' => 'Resultado = receitas − despesas − faturas. Aplicar ou resgatar investimento só muda o dinheiro de lugar, então deixou de aparecer como prejuízo.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Resultado do mês olha conta e investimentos juntos', 'descricao' => 'Antes, aplicar R$ 25 mil em um CDB deixava o resultado do mês negativo. Agora o resultado mostra só o que entrou e saiu de verdade; o dinheiro aplicado continua visível em Saldo em contas e Investido, e passando o mouse no resultado aparece quanto foi aplicado ou resgatado.'),
                        array('titulo' => 'Coluna Aplic. / resgates removida', 'descricao' => 'A coluna da versão anterior saiu: o valor agora aparece só ao passar o mouse sobre o resultado. O saldo em contas, o alerta de conta negativa e o investimento da sobra não mudaram.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.14.3', 'build' => '20261103.4', 'data' => '03/11/2026', 'hora' => '13:42',
                'titulo' => 'Projeção: coluna de aplicações e resgates no detalhe mês a mês',
                'destaque' => 'O resultado do mês já descontava o que você aplica em investimentos, mas isso não aparecia. Agora a linha fecha: receitas − despesas − faturas ± aplicações/resgates.',
                'categorias' => array(
                    array('nome' => 'Melhorias', 'icone' => 'fa-magic', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Coluna Aplic. / resgates', 'descricao' => 'Mostra, por mês, os resgates (+) menos as aplicações (−) em investimentos, já feitos e agendados; no mês atual, passe o mouse para ver o que já foi realizado. O cálculo do resultado e do saldo não mudou.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.14.2', 'build' => '20261103.3', 'data' => '03/11/2026', 'hora' => '11:13',
                'titulo' => 'Investimentos: fim do recarregamento infinito depois de salvar',
                'destaque' => 'Depois de aplicar, resgatar ou reajustar, a tela de Investimentos volta uma vez só e reabre o painel do investimento, sem entrar em loop.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-bug', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Loop de atualização ao salvar um investimento', 'descricao' => 'A página reabria o painel simulando um clique no link do investimento, antes de o menu da tela estar pronto, e o navegador seguia o link e recarregava sem parar. Agora o painel abre direto.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.14.1', 'build' => '20261103.2', 'data' => '03/11/2026', 'hora' => '09:20',
                'titulo' => 'Projeção: totais do mês atual e média sem ajuste de saldo',
                'destaque' => 'No detalhe mês a mês, as receitas, despesas e faturas do mês atual agora somam o que já foi recebido ou pago e o que ainda falta.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-bug', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Média de despesas sem o ajuste de saldo', 'descricao' => 'O reajuste de saldo de conta (como o saldo inicial zerado da carga) deixou de entrar na média de despesas e receitas avulsas da projeção, que vinha somando cerca de R$ 1.900 por mês a mais de despesa.'),
                        array('titulo' => 'Receita do mês atual não some mais', 'descricao' => 'O salário já recebido deixava a receita do mês zerada e o resultado negativo. Agora o mês mostra o total (com o valor já realizado ao passar o mouse); o saldo continua partindo do saldo de hoje.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.14.0', 'build' => '20261103.1', 'data' => '03/11/2026', 'hora' => '08:55',
                'titulo' => 'Fatura importada passa a mandar nas faturas seguintes',
                'destaque' => 'Ao importar a fatura do banco, os reajustes manuais dos meses seguintes saem e as faturas futuras mostram as parcelas que o banco informa.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-refresh', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Reajustes manuais saem sozinhos', 'descricao' => 'Ao confirmar a importação de uma fatura, o Reajuste de fatura das faturas seguintes ainda não pagas é removido, pois o que vale agora é o que o banco informou.'),
                        array('titulo' => 'Parcelas futuras espelham o banco', 'descricao' => 'As parcelas que faltam das compras parceladas da fatura passam a constar nas faturas seguintes, e as parcelas projetadas de compras que o banco não traz mais (estorno, cancelamento) são removidas.'),
                    )),
                    array('nome' => 'Melhorias', 'icone' => 'fa-wrench', 'cor' => '#d97706', 'itens' => array(
                        array('titulo' => 'Aviso do que foi limpo', 'descricao' => 'A mensagem depois da importação informa quantas parcelas e quantos reajustes (e o valor deles) foram removidos.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.8', 'build' => '20261101.1', 'data' => '01/11/2026', 'hora' => '11:23',
                'titulo' => 'Notificações identificadas por aplicativo',
                'destaque' => 'Os avisos mostram o nome do aplicativo e abrem seu endereço com a porta correta.',
                'categorias' => array(array('nome' => 'Aplicativo e notificações', 'icone' => 'fa-mobile', 'cor' => '#2563eb', 'itens' => array(
                    array('titulo' => 'Avisos separados', 'descricao' => 'Nome, símbolo e destino pertencem a este aplicativo. No Android, desative Abrir links compatíveis para evitar que um PWA capture páginas de outros serviços do mesmo domínio.'),
                ))),
            ),
            array(
                'versao' => '1.13.7', 'build' => '20261031.5', 'data' => '31/10/2026', 'hora' => '16:39',
                'titulo' => 'Lotes e movimentações dentro do painel do investimento',
                'destaque' => 'Os lotes, a projeção de 12 meses e o histórico de movimentações agora abrem no próprio painel do investimento, sem sair da lista.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-list', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Duas visões no mesmo painel', 'descricao' => 'O botão "Lotes e movimentações" troca o resumo (KPIs e gráficos) pelos lotes com IR e IOF, pela projeção e pelas movimentações, e "Voltar ao resumo" volta.'),
                        array('titulo' => 'Excluir e registrar sem sair', 'descricao' => 'Excluir uma movimentação ou registrar um rendimento reabre o painel do mesmo investimento na aba de movimentações.'),
                    )),
                    array('nome' => 'Melhorias', 'icone' => 'fa-wrench', 'cor' => '#d97706', 'itens' => array(
                        array('titulo' => 'Tela mais limpa', 'descricao' => 'A seção de detalhe que aparecia abaixo da tabela de Investimentos foi removida; tudo está no painel.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.6', 'build' => '20261031.4', 'data' => '31/10/2026', 'hora' => '16:35',
                'titulo' => 'Títulos dos indicadores sem corte',
                'destaque' => 'Os títulos longos dos indicadores (KPIs) agora quebram em mais de uma linha em vez de terminar em reticências.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#d97706', 'itens' => array(
                        array('titulo' => 'Texto completo nos indicadores', 'descricao' => 'Vale para todas as telas, como "Rendimento líquido do ano" em Investimentos, principalmente no celular.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.5', 'build' => '20261031.3', 'data' => '31/10/2026', 'hora' => '16:26',
                'titulo' => 'Painel de KPIs e gráficos por investimento',
                'destaque' => 'Clique no nome do investimento ou no novo botão de gráfico na coluna Ações para ver os indicadores e os gráficos só daquele investimento.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-pie-chart', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'KPIs do investimento', 'descricao' => 'Saldo bruto e líquido, rendimento acumulado, do mês e do ano, bruto e líquido de imposto.'),
                        array('titulo' => 'Três gráficos', 'descricao' => 'Evolução do saldo (bruto, líquido e valor aplicado), rendimento por mês e de onde vem o saldo (aplicado, rendimento e imposto estimado). Tudo até hoje, sem projeção.'),
                        array('titulo' => 'Mais claro de navegar', 'descricao' => 'O nome do investimento agora abre este painel; os lotes e o histórico de movimentações ficam no botão "Lotes e movimentações" dentro dele.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.4', 'build' => '20261031.2', 'data' => '31/10/2026', 'hora' => '16:19',
                'titulo' => 'Rendimento do mês e do ano em Investimentos',
                'destaque' => 'Quatro novos indicadores mostram quanto seus investimentos renderam no mês e no ano, bruto e líquido de imposto, sempre até hoje e sem projeção.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-line-chart', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Bruto e líquido, mês e ano', 'descricao' => 'Aplicar e resgatar não conta como rendimento: só o que o saldo ganhou além do dinheiro que entrou e saiu. O líquido desconta o IR e o IOF pagos nos resgates e o estimado sobre o que segue aplicado.'),
                        array('titulo' => 'Só o que já aconteceu', 'descricao' => 'Aplicações e resgates agendados para depois de hoje e dias futuros não entram no cálculo.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.3', 'build' => '20261031.1', 'data' => '31/10/2026', 'hora' => '15:56',
                'titulo' => 'Resgate com a conta de destino obrigatória',
                'destaque' => 'No resgate de investimento você agora precisa escolher a conta que recebe o valor, para o resgate sempre aparecer nos lançamentos.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#d97706', 'itens' => array(
                        array('titulo' => 'Resgate que não aparecia nos lançamentos', 'descricao' => 'A conta de destino vinha como "sem crédito em conta" e o resgate ficava só no investimento. Agora o campo começa vazio e é obrigatório; "sem crédito em conta" continua disponível, mas como escolha explícita.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.2', 'build' => '20261029.4', 'data' => '29/10/2026', 'hora' => '14:33',
                'titulo' => 'Histórico importado fora da média da projeção',
                'destaque' => 'Importações marcadas como histórico (planilhas antigas) continuam em lançamentos, faturas e relatórios, mas não entram mais na média de gastos e receitas da Projeção.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#d97706', 'itens' => array(
                        array('titulo' => 'Média da projeção sem dupla contagem', 'descricao' => 'O histórico importado não traz a marca de série (salário, faturas) e fazia a média contar em dobro o que a projeção já agenda. Agora ele fica de fora da média.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.1', 'build' => '20261029.3', 'data' => '29/10/2026', 'hora' => '11:47',
                'titulo' => 'Manter conectado no login',
                'destaque' => 'A tela de entrada ganhou a opção "Manter conectado": a sessão não expira e dura para sempre no aparelho, até você clicar em Sair.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-lock', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Sessão que não expira', 'descricao' => 'Marcada por padrão no login. Sem marcar, a sessão continua expirando após 8 horas de inatividade. Só o botão Sair encerra uma sessão mantida. Evite usar em computador compartilhado.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.13.0', 'build' => '20261029.2', 'data' => '29/10/2026', 'hora' => '10:44',
                'titulo' => 'Notificações push no celular e no navegador',
                'destaque' => 'Os avisos do dia (contas a pagar e a receber, atrasos e fatura fechada) chegam ao celular e ao navegador mesmo com o aplicativo fechado.',
                'categorias' => array(
                    array('nome' => 'Novidades', 'icone' => 'fa-bell', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Aviso com o aplicativo fechado', 'descricao' => 'Em Meu perfil, ative as notificações em cada aparelho. Todo dia às 8h o sistema envia os avisos novos; você também pode enviar um teste e desativar o aparelho quando quiser.'),
                        array('titulo' => 'Independente do ERP', 'descricao' => 'O Financeiro tem as próprias chaves e a própria lista de aparelhos, e o título dos avisos começa com "Financeiro". Nada se mistura com as notificações do ERP.'),
                        array('titulo' => 'Compatível com iPhone', 'descricao' => 'Usa o formato atual de Web Push, aceito pelo Safari. No iPhone e no iPad é preciso instalar o aplicativo na tela inicial (iOS 16.4 ou mais novo).'),
                    )),
                ),
            ),
            array(
                'versao' => '1.12.1', 'build' => '20261029.1', 'data' => '29/10/2026', 'hora' => '10:30',
                'titulo' => 'Importação reconhece o que já foi lançado, com ajuda da IA',
                'destaque' => 'Na fatura e no extrato, o item só é tido como já lançado se valor, parcelas (n/total) e nome conferirem; quando o nome difere, a IA decide.',
                'categorias' => array(
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#d97706', 'itens' => array(
                        array('titulo' => 'Parcela já importada detectada', 'descricao' => 'A comparação ignora o "•••• 1234" no início da descrição, então itens como Pag*Tibia 2/2 aparecem como "Já existe".'),
                        array('titulo' => 'Nome parecido e IA como desempate', 'descricao' => 'Fatura: mesmo cartão, parcela n/total e valor, com nome semelhante. Extrato: mesma conta, valor e data próxima. Se só o nome diferir, uma consulta única à IA decide; sem IA, o item vira "possível duplicado".'),
                    )),
                ),
            ),
            array(
                'versao' => '1.12.0', 'build' => '20261027.1', 'data' => '27/10/2026', 'hora' => '15:38',
                'titulo' => 'Revisão geral: totais corretos, mais segurança e acessibilidade',
                'destaque' => 'Pagamento parcial de fatura não duplica mais a despesa, os totais de Lançamentos batem com o Dashboard e "1.500" é lido como mil e quinhentos.',
                'categorias' => array(
                    array('nome' => 'Cálculos', 'icone' => 'fa-calculator', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Saldo restante não vira despesa nova', 'descricao' => 'Ao pagar só parte da fatura, o que sobra vai para a fatura seguinte mas não conta de novo em despesas, categorias e médias da projeção.'),
                        array('titulo' => 'Mesmos totais em Lançamentos e no Dashboard', 'descricao' => 'Sem filtro de conta, o pagamento da fatura não entra nas despesas (as compras do cartão já contam). Filtrando pela conta, o pagamento aparece, pois saiu dela.'),
                        array('titulo' => 'Valores digitados sem vírgula', 'descricao' => '"1.500" agora vale R$ 1.500,00 (antes virava R$ 1,50). Taxas e percentuais continuam aceitando o ponto como decimal.'),
                        array('titulo' => 'Projeção sem contar duas vezes', 'descricao' => 'O que já foi pago ou comprado no cartão neste mês sai da média do mês, em vez de ser somado de novo.'),
                        array('titulo' => 'Resgate pelo valor líquido', 'descricao' => 'O cálculo do bruto necessário também fecha em lotes recentes com IOF alto, e ficou muito mais rápido.'),
                    )),
                    array('nome' => 'Correções', 'icone' => 'fa-wrench', 'cor' => '#d97706', 'itens' => array(
                        array('titulo' => 'Editar investimento não troca mais o imposto', 'descricao' => 'Abrir um investimento para editar mantinha o produto, mas podia trocar o indexador e a tributação já salvos. Agora só muda quando você escolhe outro produto.'),
                        array('titulo' => 'Excluir o fim de uma série fixa em lote', 'descricao' => 'As ocorrências removidas não voltam mais sozinhas: a série termina onde você cortou.'),
                        array('titulo' => 'Categoria do tipo certo', 'descricao' => 'Despesa só aceita categoria de despesa e receita só de receita, também nas ações em lote.'),
                        array('titulo' => 'Meses inválidos na barra de endereço', 'descricao' => 'Um mês como 2026-13 não derruba mais as telas.'),
                        array('titulo' => 'Pagamento parcial visível', 'descricao' => 'A fatura mostra quanto foi pago e que o restante foi para a fatura seguinte.'),
                        array('titulo' => 'Usuários', 'descricao' => 'Não dá mais para inativar o próprio usuário editando, e a regra de "sempre um administrador" vale por espaço de dados.'),
                    )),
                    array('nome' => 'Segurança', 'icone' => 'fa-shield', 'cor' => '#dc2626', 'itens' => array(
                        array('titulo' => 'Bloqueio de tentativas de login', 'descricao' => 'Depois de 5 senhas erradas, o acesso daquele e-mail e aparelho fica bloqueado por 15 minutos. O tempo de resposta não revela se o e-mail existe.'),
                        array('titulo' => 'Sessão', 'descricao' => 'Cookie com SameSite e, atrás do HTTPS, Secure; a sessão dura 8 horas de inatividade (antes ~24 min).'),
                        array('titulo' => 'Servidor', 'descricao' => 'Erros não aparecem mais na tela; documentação e código de apoio não são mais servidos; cabeçalhos de segurança. Vale após reconstruir o contêiner.'),
                        array('titulo' => 'Leitura de arquivos', 'descricao' => 'A chave da IA vai no cabeçalho (não na URL) e planilhas gigantes são recusadas.'),
                    )),
                    array('nome' => 'Desempenho', 'icone' => 'fa-tachometer', 'cor' => '#0284c7', 'itens' => array(
                        array('titulo' => 'Dashboard e projeção', 'descricao' => 'Os investimentos são simulados uma vez por carga (antes, 6 vezes), e a verificação das séries fixas roda no máximo 1 vez por hora por sessão, sem duplicar quando duas abas abrem juntas.'),
                        array('titulo' => 'Banco Central fora do ar', 'descricao' => 'A atualização automática do CDI tenta uma vez, por poucos segundos, e a tela não fica mais presa.'),
                        array('titulo' => 'Importar extrato', 'descricao' => 'Consultas por linha viraram uma por montagem e o pareamento de transferências é muito mais rápido em extratos grandes.'),
                    )),
                    array('nome' => 'Acessibilidade e visual', 'icone' => 'fa-universal-access', 'cor' => '#7c3aed', 'itens' => array(
                        array('titulo' => 'Janelas e botões', 'descricao' => 'Janelas anunciadas como diálogos, foco preso dentro delas e devolvido ao fechar; botões só com ícone ganham nome; gráficos têm descrição; foco visível no teclado.'),
                        array('titulo' => 'Contraste', 'descricao' => 'Botões verdes, vermelhos e laranja e textos de aviso ficaram escuros o bastante para leitura (mínimo 4,5:1).'),
                        array('titulo' => 'Rótulos', 'descricao' => 'Dica nos cartões "Despesas do mês" e "Cartão de crédito" do Dashboard; "Rendimento bruto não resgatado" em Investimentos; fim do link do Copilot do ERP nos avisos.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.11.5', 'build' => '20261026.27', 'data' => '26/10/2026', 'hora' => '21:02',
                'titulo' => 'Situação padronizada nos lançamentos',
                'destaque' => 'Todas as linhas usam as mesmas palavras e o mesmo visual: Pendente, Paga, Recebida ou Realizada.',
                'categorias' => array(
                    array('nome' => 'Lançamentos', 'icone' => 'fa-exchange', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Mesma linguagem', 'descricao' => 'O pagamento de fatura e as compras de cartão agora mostram "Paga" (ou "Pendente" enquanto a fatura não foi paga), igual aos demais lançamentos; sumiram "Fatura paga" e "No cartão".'),
                    )),
                ),
            ),
            array(
                'versao' => '1.11.4', 'build' => '20261026.26', 'data' => '26/10/2026', 'hora' => '20:52',
                'titulo' => 'Todas as faturas em modal e contas em cards',
                'destaque' => 'Cada cartão mostra a última fatura paga e as abertas; o histórico completo abre num modal. A tela de contas também virou cards.',
                'categorias' => array(
                    array('nome' => 'Cartões', 'icone' => 'fa-credit-card', 'cor' => '#f472b6', 'itens' => array(
                        array('titulo' => 'Lista enxuta', 'descricao' => 'No card aparece só a última fatura paga e as faturas abertas (até 5 linhas).'),
                        array('titulo' => 'Todas as faturas no modal', 'descricao' => '"Ver todas as faturas" abre uma janela com a listagem completa, inclusive as pagas antigas, com as mesmas ações.'),
                    )),
                    array('nome' => 'Contas', 'icone' => 'fa-university', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Contas em cards', 'descricao' => 'Cada conta é um card (saldo atual, previsto e inicial, com as ações), em grade de duas colunas; as inativas ficam embaixo.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.11.3', 'build' => '20261026.25', 'data' => '26/10/2026', 'hora' => '20:48',
                'titulo' => 'Cards de cartões do mesmo tamanho',
                'destaque' => 'Os cartões lado a lado têm a mesma altura e mostram as 5 faturas mais relevantes, com as demais atrás de um clique.',
                'categorias' => array(
                    array('nome' => 'Cartões', 'icone' => 'fa-credit-card', 'cor' => '#f472b6', 'itens' => array(
                        array('titulo' => 'Altura uniforme', 'descricao' => 'Os cards de uma mesma linha ficam com a mesma altura; o rodapé "Mostrar todas as faturas" fica sempre embaixo.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.11.2', 'build' => '20261026.24', 'data' => '26/10/2026', 'hora' => '20:43',
                'titulo' => 'Dashboard projetado por mês e gráfico de patrimônio',
                'destaque' => 'Ao navegar para um mês futuro, saldo em contas e investimentos mostram o valor projetado no fim dele. O gráfico agora mostra o patrimônio.',
                'categorias' => array(
                    array('nome' => 'Dashboard', 'icone' => 'fa-dashboard', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Mês futuro projetado', 'descricao' => 'Saldo em contas e investimentos do mês escolhido vêm da projeção (a sobra de cada mês é investida).'),
                        array('titulo' => 'Gráfico de patrimônio', 'descricao' => 'Em vez do saldo em contas, que fica perto de zero, o gráfico mostra o patrimônio (contas + investimentos), bruto e líquido, e o saldo em contas.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.11.1', 'build' => '20261026.23', 'data' => '26/10/2026', 'hora' => '20:40',
                'titulo' => 'Saldo e investimentos lado a lado no dashboard',
                'destaque' => 'Os indicadores de saldo em contas e de investimentos ficam juntos no início do dashboard.',
                'categorias' => array(
                    array('nome' => 'Dashboard', 'icone' => 'fa-dashboard', 'cor' => '#2563eb', 'itens' => array(
                        array('titulo' => 'Indicadores agrupados', 'descricao' => 'Saldo em contas e Investimentos aparecem lado a lado, antes de receitas, despesas, resultado e cartão.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.11.0', 'build' => '20261026.22', 'data' => '26/10/2026', 'hora' => '20:25',
                'titulo' => 'Usuários e permissões, meu perfil, notificações, aplicativo e celular',
                'destaque' => 'Gestão de usuários com papéis e permissões por tela, Meu perfil, sino de avisos do dia, instalação como aplicativo e layout para celular e tablet.',
                'categorias' => array(
                    array('nome' => 'Acesso', 'icone' => 'fa-users', 'cor' => '#7c3aed', 'itens' => array(
                        array('titulo' => 'Usuários e permissões', 'descricao' => 'Administradores criam usuários (administrador, editor, leitor ou personalizado) que enxergam os mesmos dados, com acesso por tela: sem acesso, só ver ou ver e editar.'),
                        array('titulo' => 'Meu perfil', 'descricao' => 'Cada pessoa altera nome, e-mail e senha, vê as próprias permissões e ativa as notificações.'),
                        array('titulo' => 'Somente leitura', 'descricao' => 'Quem só pode ver não vê os botões de alterar, e o servidor também bloqueia qualquer gravação.'),
                    )),
                    array('nome' => 'Avisos', 'icone' => 'fa-bell', 'cor' => '#f59e0b', 'itens' => array(
                        array('titulo' => 'Sino de notificações', 'descricao' => 'Avisa as contas a pagar e a receber do dia, os lançamentos atrasados e, no dia seguinte ao fechamento, que a fatura do cartão fechou e pode ser importada.'),
                        array('titulo' => 'Notificação do navegador', 'descricao' => 'Opcional, ativada em Meu perfil; aparece quando você abre o aplicativo.'),
                    )),
                    array('nome' => 'Aplicativo e telas', 'icone' => 'fa-mobile', 'cor' => '#0d9488', 'itens' => array(
                        array('titulo' => 'Instalável (PWA)', 'descricao' => 'Dá para instalar no celular e no computador, com ícone próprio, e uma página avisa quando estiver sem conexão. Fica restrito a esta pasta e não interfere em outros serviços.'),
                        array('titulo' => 'Celular e tablet', 'descricao' => 'Indicadores em duas colunas, filtros que quebram linha, listas mais compactas e botões maiores ao toque.'),
                        array('titulo' => 'Dashboard por mês', 'descricao' => 'Setas e seletor para ver meses anteriores e futuros.'),
                        array('titulo' => 'Projeção com patrimônio', 'descricao' => 'Os indicadores mostram patrimônio (contas + investimentos), investimentos e conta corrente separadamente.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.10.0', 'build' => '20261026.21', 'data' => '26/10/2026', 'hora' => '20:16',
                'titulo' => 'Confirmação com modal, cartões em grade e pagamento parcial',
                'destaque' => 'Situação no início da linha, botão de confirmar com confirmação, cartões/contas/investimentos com inativos embaixo e pagamento parcial de fatura.',
                'categorias' => array(
                    array('nome' => 'Lançamentos', 'icone' => 'fa-exchange', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Situação no início', 'descricao' => 'A situação (pendente, paga, recebida) é a primeira coluna e deixou de ser clicável.'),
                        array('titulo' => 'Confirmar e reverter com modal', 'descricao' => 'Um botão ao lado de editar e excluir confirma (ou reverte) o recebimento/pagamento, sempre pedindo confirmação.'),
                    )),
                    array('nome' => 'Cartões e faturas', 'icone' => 'fa-credit-card', 'cor' => '#f472b6', 'itens' => array(
                        array('titulo' => 'Cards em duas colunas', 'descricao' => 'Cartões em grade (2 por linha quando a tela comporta); inativos numa área recolhida embaixo, assim como contas e investimentos.'),
                        array('titulo' => 'Faturas em ordem crescente', 'descricao' => 'A lista começa na fatura paga mais recente antes da primeira em aberto.'),
                        array('titulo' => 'Excluir só sem histórico', 'descricao' => 'Cartão com compras ou faturas pagas no passado só pode ser inativado. Inativar exclui os itens ainda a vencer e pede confirmação.'),
                        array('titulo' => 'Pagamento parcial', 'descricao' => 'Ao pagar a fatura dá para informar um valor menor; o que sobrar vai para a próxima fatura como "Saldo restante".'),
                    )),
                    array('nome' => 'Layout', 'icone' => 'fa-bars', 'cor' => '#64748b', 'itens' => array(
                        array('titulo' => 'Menu recolhido', 'descricao' => 'O menu lateral recolhido agora mostra só os ícones, como no ERP, sem quebrar.'),
                        array('titulo' => 'Confirmações', 'descricao' => 'Inativar contas, cartões e investimentos pede confirmação.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.9.3', 'build' => '20261026.20', 'data' => '26/10/2026', 'hora' => '19:19',
                'titulo' => 'Tela de lançamentos mais limpa',
                'destaque' => 'Colunas com largura adequada (uma linha por lançamento) e as ações da lista reunidas no cabeçalho.',
                'categorias' => array(
                    array('nome' => 'Lançamentos', 'icone' => 'fa-exchange', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Lista legível', 'descricao' => 'A descrição ganhou espaço e deixou de quebrar em várias linhas; conta e valor ficam alinhados.'),
                        array('titulo' => 'Ações no cabeçalho', 'descricao' => 'Visualização, Importar extrato e Novo lançamento ficam juntos no topo da lista; sumiu a faixa vazia entre os filtros e a lista.'),
                        array('titulo' => 'Saldo do dia à direita', 'descricao' => 'A linha de saldo previsto fica alinhada à direita, junto dos valores.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.9.2', 'build' => '20261026.19', 'data' => '26/10/2026', 'hora' => '19:16',
                'titulo' => 'Tela de cartões redesenhada',
                'destaque' => 'Um único botão Importar fatura no topo, resumo geral das faturas e limites, e cada cartão num cartão compacto.',
                'categorias' => array(
                    array('nome' => 'Cartões', 'icone' => 'fa-credit-card', 'cor' => '#f472b6', 'itens' => array(
                        array('titulo' => 'Resumo no topo', 'descricao' => 'Faturas em aberto, próximo vencimento, limite utilizado e disponível de todos os cartões ativos.'),
                        array('titulo' => 'Um botão de importar', 'descricao' => 'Importar fatura fica só no topo, ao lado de Novo cartão; o cartão é escolhido na importação.'),
                        array('titulo' => 'Cartão compacto', 'descricao' => 'Fatura atual, limite e ações em ícones; a lista mostra as 6 faturas mais recentes e abre as demais com um clique.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.9.1', 'build' => '20261026.18', 'data' => '26/10/2026', 'hora' => '19:09',
                'titulo' => 'Importações dentro das telas e fim da planilha',
                'destaque' => 'A importação de planilha foi retirada. Importar fatura e importar extrato saíram do menu e viraram botões nas telas de Cartões e Lançamentos.',
                'categorias' => array(
                    array('nome' => 'Importação', 'icone' => 'fa-upload', 'cor' => '#0d9488', 'itens' => array(
                        array('titulo' => 'Importar fatura', 'descricao' => 'Botão no topo da tela Cartões e faturas (e em cada cartão).'),
                        array('titulo' => 'Importar extrato', 'descricao' => 'Botão na tela Lançamentos, ao lado de Novo lançamento.'),
                        array('titulo' => 'Planilha retirada', 'descricao' => 'A tela de importar planilha do Mobills não existe mais.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.9.0', 'build' => '20261026.17', 'data' => '26/10/2026', 'hora' => '19:00',
                'titulo' => 'Agrupar lançamentos do cartão',
                'destaque' => 'Nova opção de visualização mostra uma linha por fatura (Fatura do cartão X) com a soma dos itens. O bloco de faturas do período saiu da tela.',
                'categorias' => array(
                    array('nome' => 'Lançamentos', 'icone' => 'fa-exchange', 'cor' => '#16a34a', 'itens' => array(
                        array('titulo' => 'Agrupar lançamentos do cartão', 'descricao' => 'Em Opções de visualização: cada fatura vira uma linha, com a soma dos itens do período filtrado, mesmo com vários meses no filtro.'),
                        array('titulo' => 'Sem bloco de faturas', 'descricao' => 'A caixa "Faturas de cartão com vencimento no período" foi removida: os itens de cartão já aparecem na lista.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.8.1', 'build' => '20261026.16', 'data' => '26/10/2026', 'hora' => '18:57',
                'titulo' => 'Cartões inativos em área própria',
                'destaque' => 'Na tela de cartões, os cartões inativos ficam numa área separada, recolhida, abaixo dos ativos.',
                'categorias' => array(
                    array('nome' => 'Cartões', 'icone' => 'fa-credit-card', 'cor' => '#f472b6', 'itens' => array(
                        array('titulo' => 'Área de inativos', 'descricao' => 'Cartões inativos saem da lista principal e aparecem em "Cartões inativos", que abre com um clique. Dá para reativar por lá.'),
                    )),
                ),
            ),
            array(
                'versao' => '1.8.0', 'build' => '20261026.15', 'data' => '26/10/2026', 'hora' => '18:55',
                'titulo' => 'Receita e despesa fixa sem fim; exclusão de séries',
                'destaque' => 'Fixa não pede mais quantidade: repete até você excluir. Ao excluir lançamentos de uma série, você escolhe o que apagar.',
                'categorias' => array(
                    array(
                        'nome' => 'Lançamentos',
                        'icone' => 'fa-exchange',
                        'cor' => '#16a34a',
                        'itens' => array(
                            array('titulo' => 'Fixa sem quantidade', 'descricao' => 'Receita ou despesa fixa não tem fim: o sistema mantém as próximas ocorrências (24 meses à frente) e gera mais com o passar do tempo.'),
                            array('titulo' => 'Escolha ao excluir', 'descricao' => 'Para lançamentos fixos, parcelados ou repetidos: só este, este e os próximos ainda não confirmados, ou todos da série, inclusive os confirmados.'),
                            array('titulo' => 'Fim da série', 'descricao' => 'Excluir "este e os próximos" encerra uma série fixa: ela não volta a ser gerada.'),
                        ),
                    ),
                    array(
                        'nome' => 'Faturas',
                        'icone' => 'fa-credit-card',
                        'cor' => '#f472b6',
                        'itens' => array(
                            array('titulo' => 'Faturas pagas de outubro (Itaú)', 'descricao' => 'As faturas pagas do Black e da LUIZA voltam a aparecer na listagem do cartão.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.7.0', 'build' => '20261026.14', 'data' => '26/10/2026', 'hora' => '18:49',
                'titulo' => 'Tudo é considerado e fatura Bradesco',
                'destaque' => 'A função Ignorar foi retirada: toda transação conta nos saldos e totais. Faturas do Bradesco/Bradescard são lidas pela IA.',
                'categorias' => array(
                    array(
                        'nome' => 'Simplificação',
                        'icone' => 'fa-scissors',
                        'cor' => '#64748b',
                        'itens' => array(
                            array('titulo' => 'Sem transações ignoradas', 'descricao' => 'Retirados o campo Ignorar, as ações em lote Ignorar/Considerar e a etiqueta "ignorada". Tudo entra em saldos, faturas e totais.'),
                        ),
                    ),
                    array(
                        'nome' => 'Importação de fatura',
                        'icone' => 'fa-file-pdf-o',
                        'cor' => '#f87171',
                        'itens' => array(
                            array('titulo' => 'Fatura Bradesco / Bradescard', 'descricao' => 'A IA lê a tabela de lançamentos, os créditos com sinal e as parcelas, e deixa de fora o "pagamento recebido" da fatura anterior.'),
                            array('titulo' => 'Cartão pelo nome impresso', 'descricao' => 'O cartão é sugerido pelo nome que está na fatura (ex.: Amazon Mastercard).'),
                            array('titulo' => 'Parcelas restantes corretas', 'descricao' => 'Se a fatura já traz várias parcelas da mesma compra, só as que vêm depois da última presente são lançadas nos meses seguintes.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.6.3', 'build' => '20261026.13', 'data' => '26/10/2026', 'hora' => '18:36',
                'titulo' => 'Resgate pelo valor líquido, com impostos editáveis',
                'destaque' => 'Você informa quanto deve cair na conta; o imposto sai do próprio investimento e pode ser corrigido à mão.',
                'categorias' => array(
                    array(
                        'nome' => 'Investimentos',
                        'icone' => 'fa-bar-chart',
                        'cor' => '#d97706',
                        'itens' => array(
                            array('titulo' => 'Valor líquido na conta', 'descricao' => 'Resgatar R$ 30 credita exatamente R$ 30 na conta; o investimento é debitado de R$ 30 mais IR e IOF.'),
                            array('titulo' => 'IR e IOF editáveis', 'descricao' => 'Se o banco cobrar impostos diferentes do calculado, corrija os campos e o valor debitado do investimento é refeito.'),
                            array('titulo' => 'Resgate total', 'descricao' => 'Também aceita IR e IOF informados por você.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.6.2', 'build' => '20261026.12', 'data' => '26/10/2026', 'hora' => '18:28',
                'titulo' => 'Saldo previsto do dia inclui os investimentos',
                'destaque' => 'Em Lançamentos, o saldo previsto final do dia mostra as contas, os investimentos (bruto e líquido de impostos) e o total.',
                'categorias' => array(
                    array(
                        'nome' => 'Lançamentos',
                        'icone' => 'fa-exchange',
                        'cor' => '#16a34a',
                        'itens' => array(
                            array('titulo' => 'Investimentos no saldo do dia', 'descricao' => 'Cada dia mostra: contas, investimentos (e o líquido depois de IR e IOF) e o total, com o líquido de impostos.'),
                            array('titulo' => 'Rendimento até a data', 'descricao' => 'Para dias futuros, os investimentos rendem pelo CDI e consideram aplicações e resgates já agendados.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.6.1', 'build' => '20261026.11', 'data' => '26/10/2026', 'hora' => '18:20',
                'titulo' => 'Projeção investe a sobra de cada mês',
                'destaque' => 'Tudo que sobra no mês vai para investimento a 100% do CDI e rende nos meses seguintes. O aviso de conta negativa só aparece no dia exato.',
                'categorias' => array(
                    array(
                        'nome' => 'Projeção',
                        'icone' => 'fa-line-chart',
                        'cor' => '#16a34a',
                        'itens' => array(
                            array('titulo' => 'Sobra do mês vira investimento', 'descricao' => 'Receitas − despesas − faturas de cada mês são investidas no fim do mês, a 100% do CDI (você pode mudar o percentual), e os aportes passam a render.'),
                            array('titulo' => 'Aviso no dia exato', 'descricao' => 'O alerta de conta negativa mostra a data em que o saldo das contas fica abaixo de zero, e quanto há em investimentos para cobrir com um resgate. Sem dia negativo, sem aviso.'),
                            array('titulo' => 'Faturas no dia do vencimento', 'descricao' => 'A simulação diária considera cada fatura e cada lançamento na sua data.'),
                            array('titulo' => 'Tabela com a sobra investida', 'descricao' => 'Nova coluna mostra quanto foi investido em cada mês.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.6.0', 'build' => '20261026.10', 'data' => '26/10/2026', 'hora' => '17:58',
                'titulo' => 'Saldo bruto ou líquido no reajuste e extratos de investimento',
                'destaque' => 'No reajuste do investimento você escolhe se informa o saldo bruto (como o banco mostra) ou o líquido. Extratos de custódia e data de corte na importação.',
                'categorias' => array(
                    array(
                        'nome' => 'Investimentos',
                        'icone' => 'fa-bar-chart',
                        'cor' => '#d97706',
                        'itens' => array(
                            array('titulo' => 'Reajuste: bruto ou líquido', 'descricao' => 'Informe o saldo bruto, como BV e Nubank mostram (o imposto só sai no resgate), ou o líquido; neste caso o sistema calcula o bruto equivalente. O ajuste é sempre lançado sobre o saldo bruto.'),
                            array('titulo' => 'Aplicação e resgate só com contas bancárias', 'descricao' => 'As contas do tipo investimento não aparecem mais como origem da aplicação nem destino do resgate.'),
                            array('titulo' => 'Posição inicial de investimento existente', 'descricao' => 'Ao cadastrar o que você já tinha, o saldo bruto fica exatamente o informado e o imposto estimado fica próximo ao do banco.'),
                        ),
                    ),
                    array(
                        'nome' => 'Importação de extratos',
                        'icone' => 'fa-file-text-o',
                        'cor' => '#0d9488',
                        'itens' => array(
                            array('titulo' => 'Extrato de custódia', 'descricao' => 'O extrato que mostra só o saldo de cada caixinha ou produto é lido como posição: reajusta o investimento existente ou cria um novo.'),
                            array('titulo' => 'Data de corte', 'descricao' => 'Movimentações anteriores à data escolhida são descartadas.'),
                            array('titulo' => 'Pareamento mais seguro', 'descricao' => 'Resgate de investimento não é mais pareado por engano com uma despesa de outra conta de mesmo valor, e a mesma transferência não é lançada duas vezes.'),
                            array('titulo' => 'Investimento certo pelo nome', 'descricao' => 'Linhas como "Resgate CDB 110 CDI" apontam para o CDB de 110% do mesmo banco.'),
                        ),
                    ),
                    array(
                        'nome' => 'Simplificação',
                        'icone' => 'fa-scissors',
                        'cor' => '#64748b',
                        'itens' => array(
                            array('titulo' => 'Filtros salvos removidos', 'descricao' => 'Retirados da tela de lançamentos por não agregarem.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.5.0', 'build' => '20261026.9', 'data' => '26/10/2026', 'hora' => '17:20',
                'titulo' => 'Importação de extratos com IA',
                'destaque' => 'Envie extratos de conta corrente ou de investimento; a IA entende para onde foi o dinheiro e você aprova item por item.',
                'categorias' => array(
                    array(
                        'nome' => 'Importação',
                        'icone' => 'fa-file-text-o',
                        'cor' => '#0d9488',
                        'itens' => array(
                            array('titulo' => 'Vários extratos de uma vez', 'descricao' => 'PDF (inclusive com senha), OFX, CSV ou Excel, de contas e de investimentos.'),
                            array('titulo' => 'Entende cada movimentação', 'descricao' => 'Receita, despesa, transferência, aplicação, resgate, rendimento, tarifa e pagamento de fatura.'),
                            array('titulo' => 'Transferências pareadas', 'descricao' => 'Se saiu R$ 51,20 do CDB do BV e entrou no Itaú, vira uma única transferência, mesmo vindo de dois extratos.'),
                            array('titulo' => 'Resgate com imposto', 'descricao' => 'O extrato da conta mostra o líquido; o sistema calcula o bruto, o IR e o IOF e credita na conta exatamente o valor do banco.'),
                            array('titulo' => 'Sem duplicar', 'descricao' => 'Cada linha é comparada com o que já existe e você aprova item por item, ou todos os novos.'),
                        ),
                    ),
                    array(
                        'nome' => 'Correção',
                        'icone' => 'fa-wrench',
                        'cor' => '#64748b',
                        'itens' => array(
                            array('titulo' => 'Aplicação sem conta de origem', 'descricao' => 'Registrar uma aplicação antiga, sem débito em conta, podia dar erro depois de gravar. Corrigido.'),
                            array('titulo' => 'Banco Central instável', 'descricao' => 'A consulta do CDI agora tenta de novo sozinha quando o Banco Central responde errado.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.4.0', 'build' => '20261026.8', 'data' => '26/10/2026', 'hora' => '17:05',
                'titulo' => 'Investimentos em CDI, transferências, aplicação e resgate',
                'destaque' => 'O CDI é consultado sozinho no Banco Central e o sistema calcula o rendimento, o imposto e a projeção dos seus investimentos.',
                'categorias' => array(
                    array(
                        'nome' => 'Investimentos',
                        'icone' => 'fa-bar-chart',
                        'cor' => '#d97706',
                        'itens' => array(
                            array('titulo' => 'CDI automático', 'descricao' => 'O CDI e a Selic vêm do Banco Central e são atualizados sozinhos. Há também o botão Atualizar CDI.'),
                            array('titulo' => 'Rendimento por % do CDI', 'descricao' => 'Cadastre CDB, RDB, cofrinho, LCI/LCA, poupança, Tesouro e outros, por exemplo 110% ou 130% do CDI. O saldo aparece bruto, como no app do banco.'),
                            array('titulo' => 'Aplicar e resgatar', 'descricao' => 'Aplicação tira dinheiro da conta corrente e põe no investimento; resgate faz o caminho inverso, já descontando IR e IOF.'),
                            array('titulo' => 'Reajuste de saldo', 'descricao' => 'Informe o saldo que o banco mostra e o sistema registra a diferença como rendimento.'),
                            array('titulo' => 'Projeção com e sem imposto', 'descricao' => 'A tela de projeção mostra o investimento mês a mês, bruto e líquido, com cenário de CDI à sua escolha.'),
                        ),
                    ),
                    array(
                        'nome' => 'Contas',
                        'icone' => 'fa-exchange',
                        'cor' => '#16a34a',
                        'itens' => array(
                            array('titulo' => 'Transferência entre contas', 'descricao' => 'Move saldo de uma conta para outra sem contar como receita ou despesa.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.3.3', 'build' => '20261026.7', 'data' => '26/10/2026', 'hora' => '16:38',
                'titulo' => 'Visual alinhado ao Sistema ERP',
                'destaque' => 'Cabeçalho, indicadores, tabelas, botões, modais e avisos agora seguem o mesmo padrão do ERP.',
                'categorias' => array(
                    array(
                        'nome' => 'Aparência',
                        'icone' => 'fa-paint-brush',
                        'cor' => '#2563eb',
                        'itens' => array(
                            array('titulo' => 'Cabeçalho e indicadores', 'descricao' => 'Título com subtítulo e caminho de navegação à direita; indicadores compactos com ícone circular.'),
                            array('titulo' => 'Listas em cards', 'descricao' => 'Tabelas listradas, botões de ação coloridos e o botão de criar no cabeçalho de cada lista.'),
                            array('titulo' => 'Paginação', 'descricao' => 'Resumo, páginas e seletor de itens por página (10, 20, 25, 50, 100 ou todos).'),
                            array('titulo' => 'Janelas e avisos', 'descricao' => 'Janelas no padrão do ERP, confirmações em diálogo próprio e avisos flutuantes no canto da tela.'),
                            array('titulo' => 'Campos', 'descricao' => 'O símbolo R$ e % agora fica dentro do campo.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.3.2', 'build' => '20261026.6', 'data' => '26/10/2026', 'hora' => '16:13',
                'titulo' => 'Perfis PF e PJ removidos da interface',
                'destaque' => 'O sistema agora é só pessoal: sem seletor de perfil no topo e sem a tela Perfis PF / PJ.',
                'categorias' => array(
                    array(
                        'nome' => 'Simplificação',
                        'icone' => 'fa-user',
                        'cor' => '#64748b',
                        'itens' => array(
                            array('titulo' => 'Sem PF/PJ', 'descricao' => 'Foram retirados o seletor de perfil, o item de menu e a tela de perfis. Seus dados continuam todos no mesmo lugar.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.3.1', 'build' => '20261026.5', 'data' => '26/10/2026', 'hora' => '15:26',
                'titulo' => 'Compras parceladas da fatura lançam as parcelas dos meses seguintes',
                'destaque' => 'Ao importar uma fatura, as parcelas que faltam podem ser lançadas de uma vez nas próximas faturas.',
                'categorias' => array(
                    array(
                        'nome' => 'Importação de faturas',
                        'icone' => 'fa-file-pdf-o',
                        'cor' => '#dc2626',
                        'itens' => array(
                            array('titulo' => 'Parcelas restantes em lote', 'descricao' => 'Na aprovação, itens parcelados (ex.: 09/21) mostram quantas parcelas faltam; marque por item ou para todos e elas entram nas faturas seguintes.'),
                            array('titulo' => 'Sem duplicar', 'descricao' => 'Ao ler a fatura do mês seguinte, a parcela já lançada aparece como "já existe".'),
                            array('titulo' => 'Total da fatura preservado', 'descricao' => 'Se a fatura futura já tinha um Reajuste de fatura, o total é mantido e o reajuste encolhe conforme as parcelas reais entram.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.3.0', 'build' => '20261026.4', 'data' => '26/10/2026', 'hora' => '13:46',
                'titulo' => 'Lançamentos mais completos: lote, filtros salvos, saldo do dia, anexos e mais',
                'destaque' => 'A tela de lançamentos agora tem ações em lote, filtros salvos, saldo previsto do dia e faturas agrupadas.',
                'categorias' => array(
                    array(
                        'nome' => 'Lançamentos',
                        'icone' => 'fa-exchange',
                        'cor' => '#16a34a',
                        'itens' => array(
                            array('titulo' => 'Ações em lote', 'descricao' => 'Marque vários lançamentos e efetive, ignore, mude categoria ou conta, ou exclua de uma vez.'),
                            array('titulo' => 'Filtros salvos', 'descricao' => 'Guarde combinações de filtros com um nome e aplique com um clique.'),
                            array('titulo' => 'Saldo previsto do dia', 'descricao' => 'A lista mostra o saldo previsto ao final de cada dia, considerando pendências e faturas.'),
                            array('titulo' => 'Faturas agrupadas', 'descricao' => 'As faturas do cartão com vencimento no período aparecem como uma linha, ligada à fatura.'),
                            array('titulo' => 'Ignorar transação', 'descricao' => 'A transação fica registrada, mas não entra em saldos, totais nem na projeção.'),
                            array('titulo' => 'Observação e anexos', 'descricao' => 'Escreva uma observação e anexe comprovantes (PDF, imagem, planilha).'),
                            array('titulo' => 'Repetição por dias, semanas, meses ou anos', 'descricao' => 'Lançamentos fixos e parcelados agora aceitam qualquer periodicidade.'),
                            array('titulo' => 'Salvar e criar nova', 'descricao' => 'Salve e já abra um novo lançamento em branco.'),
                            array('titulo' => 'Opções de visualização', 'descricao' => 'Escolha quais colunas aparecer na lista.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.2.0', 'build' => '20261026.3', 'data' => '26/10/2026', 'hora' => '13:36',
                'titulo' => 'Importar fatura do cartão por PDF, CSV ou Excel, com aprovação item a item',
                'destaque' => 'O PDF da fatura é lido por IA e você aprova cada item antes de gravar, vendo o que já existe no sistema.',
                'categorias' => array(
                    array(
                        'nome' => 'Importação de faturas',
                        'icone' => 'fa-file-pdf-o',
                        'cor' => '#dc2626',
                        'itens' => array(
                            array('titulo' => 'Fatura em PDF lida por IA', 'descricao' => 'Envie o PDF (com senha, se tiver): o sistema extrai as compras, encargos e créditos e sugere o cartão e a categoria.'),
                            array('titulo' => 'CSV e Excel', 'descricao' => 'Faturas em planilha seguem o mesmo fluxo de revisão.'),
                            array('titulo' => 'Itens que já existem', 'descricao' => 'Cada item é comparado com o banco e marcado como novo, possível duplicado ou já existente.'),
                            array('titulo' => 'Você aprova', 'descricao' => 'Marque item por item, ou importe todos os novos de uma vez; a fatura pode ser ajustada ao total do PDF.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.1.0', 'build' => '20261026.2', 'data' => '26/10/2026', 'hora' => '13:05',
                'titulo' => 'Reajuste de saldo e de fatura, saldo previsto e itens de cartão da planilha',
                'destaque' => 'Agora dá para informar só o saldo real da conta e o valor total da fatura, como no Mobills.',
                'categorias' => array(
                    array(
                        'nome' => 'Contas e cartões',
                        'icone' => 'fa-sliders',
                        'cor' => '#2563eb',
                        'itens' => array(
                            array('titulo' => 'Reajuste de saldo', 'descricao' => 'Informe o saldo real da conta: o sistema cria uma transação de ajuste (ou altera o saldo inicial, se preferir).'),
                            array('titulo' => 'Ajustar fatura', 'descricao' => 'Informe o valor total da fatura e o sistema cria um único item de reajuste com a diferença, sem lançar compra a compra.'),
                            array('titulo' => 'Saldo previsto', 'descricao' => 'Cada conta mostra o saldo atual e o previsto até o fim do mês, já considerando pendências e faturas.'),
                            array('titulo' => 'Página da fatura', 'descricao' => 'Veja a fatura de cada mês com status (aberta, fechada, vencida ou paga), fechamento, vencimento e itens.'),
                            array('titulo' => 'Escolha da fatura', 'descricao' => 'Ao lançar uma compra no cartão, é possível escolher em qual fatura ela entra.'),
                        ),
                    ),
                    array(
                        'nome' => 'Importação',
                        'icone' => 'fa-upload',
                        'cor' => '#d97706',
                        'itens' => array(
                            array('titulo' => 'Cartões na planilha do Mobills', 'descricao' => 'Itens de fatura exportados com o nome da conta pagadora são ligados ao cartão correto, pelo vencimento.'),
                            array('titulo' => 'Importar a partir de uma data', 'descricao' => 'Ignore lançamentos antigos e comece do zero a partir de hoje.'),
                        ),
                    ),
                ),
            ),
            array(
                'versao' => '1.0.0', 'build' => '20261026.1', 'data' => '26/10/2026', 'hora' => '00:00',
                'titulo' => 'Primeira versão do Sistema Financeiro',
                'destaque' => 'Contas, lançamentos, cartões, investimentos, importação de planilhas e projeção em um só lugar.',
                'categorias' => array(
                    array(
                        'nome' => 'Controle financeiro',
                        'icone' => 'fa-line-chart',
                        'cor' => '#16a34a',
                        'itens' => array(
                            array('titulo' => 'Contas, receitas e despesas', 'descricao' => 'Cadastre contas e lance receitas, despesas e transferências, com repetição fixa ou parcelada.'),
                            array('titulo' => 'Cartões e faturas', 'descricao' => 'Compras entram na fatura pelo fechamento do cartão; pagar a fatura debita a conta escolhida.'),
                            array('titulo' => 'Importação de planilhas', 'descricao' => 'Importe .xlsx/.csv vinculando contas e categorias já cadastradas, sem duplicar lançamentos.'),
                            array('titulo' => 'Projeção', 'descricao' => 'Veja o saldo e o patrimônio dos próximos meses com base no que já está agendado.'),
                        ),
                    ),
                ),
            ),
        );
    }
}
