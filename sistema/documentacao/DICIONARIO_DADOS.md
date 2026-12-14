# Dicionário de Dados (`sql/schema.sql`)

Referência completa das **21 tabelas** do banco `financeiro` (**MariaDB 10.5**, `ENGINE=InnoDB`, `DEFAULT CHARSET=utf8mb4`), derivada diretamente de [sql/schema.sql](../../sql/schema.sql).

> **Fonte única de verdade:** qualquer alteração estrutural deve seguir o fluxo de [ALTERACOES_DE_BANCO.md](ALTERACOES_DE_BANCO.md) (backup prévio, SQL idempotente em `sql/alteracoes/`, espelhamento em `sql/schema.sql` e atualização deste dicionário).

> **Legenda da coluna "Comentário / Observação":** texto entre crases (ex.: `agrupa repeticoes/parcelas`) é o `COMMENT` literal de `sql/schema.sql`; texto sem crases é descrição editorial deste dicionário, derivada do uso da coluna no código.

---

## Visão Geral e Escopo por `perfil_id`

No `sistemaFinanceiro`, todo dado de negócio pertence a um perfil interno único por usuário (`perfis.id`) e deve ser filtrado por `perfil_id()` nas consultas (conforme [PADROES_ARQUITETURA_E_CODIGO.md](PADROES_ARQUITETURA_E_CODIGO.md)). As 21 tabelas classificam-se em cinco categorias de escopo:

| Categoria de escopo | Quantidade | Tabelas | Regra de isolamento |
|---|---:|---|---|
| **Autenticação e usuário (`usuario_id`)** | 4 | `usuarios`, `notificacoes`, `usuario_permissoes`, `push_assinaturas` | Identidade global (`usuarios`) ou escopo direto por `usuario_id` (sem `perfil_id`). |
| **Raiz de perfil** | 1 | `perfis` | Liga `usuario_id` ao `perfil_id` (`perfis.id`) usado como chave de isolamento nas tabelas de negócio. |
| **Escopo direto por `perfil_id`** | 9 | `contas`, `categorias`, `cartoes`, `importacoes`, `lancamentos`, `investimentos`, `anexos`, `filtros_salvos`, `risco_snapshots` | Possuem coluna `perfil_id NOT NULL` com FK para `perfis(id) ON DELETE CASCADE`. Toda consulta deve filtrar por `perfil_id`. |
| **Escopo indireto via FK** | 2 | `faturas`, `investimento_movs` | Não possuem `perfil_id` diretamente; herdam o isolamento via FK obrigatória para tabela escopada por `perfil_id` (`cartoes`/`contas` e `investimentos`). |
| **Global do sistema / cenário econômico** | 5 | `indices`, `parametros`, `cenario_noticias`, `cenario_diario`, `cenario_mensal` | Dados compartilhados entre todos os perfis (índices BCB/SGS, parâmetros/limites e leituras públicas de cenário econômico). |

---

## 1. Autenticação, Usuários e Notificações

### 1.1 `usuarios`

- **Papel de escopo:** Tabela de autenticação/usuário (raiz de identidade; sem `perfil_id`). A coluna `dono_id` vincula subusuários ao usuário dono dos dados compartilhados.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `nome` | `VARCHAR(120)` | `NOT NULL` | — | Nome completo ou de exibição |
| `email` | `VARCHAR(160)` | `NOT NULL` | — | E-mail de login (`UNIQUE`) |
| `senha_hash` | `VARCHAR(255)` | `NOT NULL` | — | Hash de senha (`password_hash`) |
| `papel` | `VARCHAR(14)` | `NOT NULL` | `'admin'` | `admin \| editor \| leitor \| personalizado` |
| `ativo` | `TINYINT(1)` | `NOT NULL` | `1` | `1` = ativo, `0` = inativo |
| `dono_id` | `INT UNSIGNED` | `NULL` | `NULL` | `usuario dono dos dados compartilhados` — referência lógica a `usuarios.id` (sem FK formal) |
| `sistema_admin` | `TINYINT(1)` | `NOT NULL` | `0` | `unico administrador do sistema (1 = sim)` |
| `cadastro` | `VARCHAR(10)` | `NOT NULL` | `'admin'` | `admin \| publico` |
| `aprovacao` | `VARCHAR(10)` | `NOT NULL` | `'aprovado'` | `aprovado \| pendente \| recusado` |
| `aprovado_em` | `DATETIME` | `NULL` | `NULL` | Data/hora da aprovação do cadastro |
| `tema` | `VARCHAR(6)` | `NOT NULL` | `'auto'` | Preferência de tema da interface: `auto \| claro \| escuro` |
| `ultimo_acesso` | `DATETIME` | `NULL` | `NULL` | Data/hora do último acesso |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE (email)`
- **Chaves estrangeiras:** nenhuma.

---

### 1.2 `notificacoes`

- **Papel de escopo:** Tabela de usuário (escopo por `usuario_id`, sem `perfil_id`).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `usuario_id` | `INT UNSIGNED` | `NOT NULL` | — | Usuário destinatário |
| `chave` | `VARCHAR(80)` | `NOT NULL` | — | Chave de deduplicação por usuário |
| `titulo` | `VARCHAR(120)` | `NOT NULL` | — | Título do aviso |
| `mensagem` | `VARCHAR(255)` | `NOT NULL` | — | Texto do aviso |
| `url` | `VARCHAR(160)` | `NULL` | `NULL` | Destino opcional ao clicar |
| `criada_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |
| `lida_em` | `DATETIME` | `NULL` | `NULL` | Data/hora em que foi marcada como lida |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_notif (usuario_id, chave)`
- **Chaves estrangeiras:**
  - `fk_notif_usuario`: `(usuario_id)` → `usuarios(id)` `ON DELETE CASCADE`

---

### 1.3 `usuario_permissoes`

- **Papel de escopo:** Tabela de autenticação/autorização por usuário (escopo por `usuario_id`, sem `perfil_id`).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `usuario_id` | `INT UNSIGNED` | `NOT NULL` | — | Usuário associado |
| `modulo` | `VARCHAR(20)` | `NOT NULL` | — | Identificador do módulo |
| `nivel` | `VARCHAR(6)` | `NOT NULL` | — | `ver \| editar` |

- **Chaves e índices:**
  - `PRIMARY KEY (usuario_id, modulo)`
- **Chaves estrangeiras:**
  - `fk_perm_usuario`: `(usuario_id)` → `usuarios(id)` `ON DELETE CASCADE`

---

### 1.4 `push_assinaturas`

- **Papel de escopo:** Tabela de usuário para Web Push (escopo por `usuario_id`, sem `perfil_id`). Armazena um registro por aparelho/navegador (endpoint) do usuário.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `usuario_id` | `INT UNSIGNED` | `NOT NULL` | — | Usuário dono da assinatura |
| `endpoint` | `TEXT` | `NOT NULL` | — | URL do serviço de push do navegador |
| `endpoint_hash` | `CHAR(64)` | `NOT NULL` | — | Hash único do endpoint (garante 1 registro por aparelho) |
| `p256dh` | `VARCHAR(255)` | `NOT NULL` | — | Chave pública P-256 do navegador |
| `auth` | `VARCHAR(255)` | `NOT NULL` | — | Segredo de autenticação Web Push |
| `user_agent` | `VARCHAR(255)` | `NULL` | `NULL` | Identificação do navegador/dispositivo |
| `criada_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |
| `atualizada_em` | `DATETIME` | `NULL` | `NULL` | Data/hora da última renovação |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_push_endpoint (endpoint_hash)`
  - `KEY ix_push_usuario (usuario_id)`
- **Chaves estrangeiras:**
  - `fk_push_usuario`: `(usuario_id)` → `usuarios(id)` `ON DELETE CASCADE`

---

## 2. Perfis e Cadastros Financeiros Base

### 2.1 `perfis`

- **Papel de escopo:** Raiz de escopo por perfil (`perfis.id` é o `perfil_id` referenciado por todas as tabelas de negócio). Um perfil interno por usuário (sem seleção PF/PJ na interface).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária (`perfil_id`) |
| `usuario_id` | `INT UNSIGNED` | `NOT NULL` | — | Usuário proprietário do perfil |
| `nome` | `VARCHAR(120)` | `NOT NULL` | — | Nome do perfil |
| `tipo` | `ENUM('PF','PJ')` | `NOT NULL` | `'PF'` | Tipo estrutural do perfil |
| `documento` | `VARCHAR(20)` | `NULL` | `NULL` | CPF/CNPJ opcional |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
- **Chaves estrangeiras:**
  - `fk_perfis_usuario`: `(usuario_id)` → `usuarios(id)` `ON DELETE CASCADE`

---

### 2.2 `contas`

- **Papel de escopo:** Escopo direto por `perfil_id`.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `nome` | `VARCHAR(80)` | `NOT NULL` | — | Nome único da conta no perfil |
| `tipo` | `ENUM('corrente','poupanca','carteira','investimento','outro')` | `NOT NULL` | `'corrente'` | Classificação da conta |
| `saldo_inicial` | `DECIMAL(14,2)` | `NOT NULL` | `0` | Saldo de abertura |
| `ativa` | `TINYINT(1)` | `NOT NULL` | `1` | `1` = ativa, `0` = arquivada/inativa |
| `cor` | `CHAR(7)` | `NOT NULL` | `'#2563eb'` | Cor hexadecimal (`#RRGGBB`) do card/ícone da conta |
| `icone` | `VARCHAR(40)` | `NOT NULL` | `'fa-university'` | Classe Font Awesome do ícone da conta |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_conta_nome (perfil_id, nome)`
- **Chaves estrangeiras:**
  - `fk_contas_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`

---

### 2.3 `categorias`

- **Papel de escopo:** Escopo direto por `perfil_id`. Suporta hierarquia de subcategorias via auto-relacionamento `pai_id`.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `pai_id` | `INT UNSIGNED` | `NULL` | `NULL` | Categoria pai (nulo para categoria raiz) |
| `nome` | `VARCHAR(80)` | `NOT NULL` | — | Nome da categoria |
| `tipo` | `ENUM('receita','despesa')` | `NOT NULL` | — | Natureza da categoria |
| `cor` | `CHAR(7)` | `NOT NULL` | `'#64748b'` | Cor hexadecimal (`#RRGGBB`) |
| `sistema` | `TINYINT(1)` | `NOT NULL` | `0` | `categoria de sistema (Reajuste...), nao editavel` |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_categoria (perfil_id, tipo, pai_id, nome)`
- **Chaves estrangeiras:**
  - `fk_cat_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`
  - `fk_cat_pai`: `(pai_id)` → `categorias(id)` `ON DELETE SET NULL`

---

### 2.4 `cartoes`

- **Papel de escopo:** Escopo direto por `perfil_id`.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `nome` | `VARCHAR(80)` | `NOT NULL` | — | Nome único do cartão no perfil |
| `conta_pagamento_id` | `INT UNSIGNED` | `NULL` | `NULL` | Conta padrão para pagamento da fatura |
| `limite` | `DECIMAL(14,2)` | `NOT NULL` | `0` | Limite total do cartão |
| `dia_fechamento` | `TINYINT UNSIGNED` | `NOT NULL` | `1` | Dia do mês de fechamento da fatura |
| `dia_vencimento` | `TINYINT UNSIGNED` | `NOT NULL` | `10` | Dia do mês de vencimento da fatura |
| `ativo` | `TINYINT(1)` | `NOT NULL` | `1` | `1` = ativo, `0` = inativo |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_cartao_nome (perfil_id, nome)`
- **Chaves estrangeiras:**
  - `fk_cartoes_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`
  - `fk_cartoes_conta`: `(conta_pagamento_id)` → `contas(id)` `ON DELETE SET NULL`

---

## 3. Movimentação Financeira, Faturas e Importação

### 3.1 `faturas`

- **Papel de escopo:** Escopo indireto via FK (`cartao_id` → `cartoes.id` e `conta_id` → `contas.id`, ambas com `perfil_id`). Registra faturas pagas; o pagamento gera uma despesa na conta referenciada por `lancamentos.fatura_id`.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `cartao_id` | `INT UNSIGNED` | `NOT NULL` | — | Cartão da fatura |
| `mes` | `CHAR(7)` | `NOT NULL` | — | `YYYY-MM do vencimento` |
| `valor_pago` | `DECIMAL(14,2)` | `NOT NULL` | — | Valor efetivamente pago |
| `data_pagamento` | `DATE` | `NOT NULL` | — | Data do pagamento |
| `conta_id` | `INT UNSIGNED` | `NOT NULL` | — | Conta debitada no pagamento |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_fatura (cartao_id, mes)`
- **Chaves estrangeiras:**
  - `fk_fat_cartao`: `(cartao_id)` → `cartoes(id)` `ON DELETE CASCADE`
  - `fk_fat_conta`: `(conta_id)` → `contas(id)`

---

### 3.2 `importacoes`

- **Papel de escopo:** Escopo direto por `perfil_id`. Registra o histórico de lotes importados (planilhas, extratos, faturas).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `arquivo` | `VARCHAR(200)` | `NOT NULL` | — | Nome do arquivo importado |
| `tipo` | `VARCHAR(30)` | `NOT NULL` | `'planilha'` | Origem/tipo da importação |
| `qtd_importados` | `INT` | `NOT NULL` | `0` | Quantidade de registros importados |
| `qtd_duplicados` | `INT` | `NOT NULL` | `0` | Quantidade de registros ignorados por duplicidade |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora da importação |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
- **Chaves estrangeiras:**
  - `fk_imp_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`

---

### 3.3 `lancamentos`

- **Papel de escopo:** Escopo direto por `perfil_id`. Tabela central de receitas, despesas e transferências; `valor` é normalmente positivo (o sentido vem de `tipo`), admitindo valores negativos em despesas de cartão para créditos/estornos importados de fatura e reajustes negativos de fatura (`ajuste = 'fatura'`, RN-12 / DEC-002). Compras no cartão usam `cartao_id` e mantêm `conta_id` nulo.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `tipo` | `ENUM('receita','despesa','transferencia')` | `NOT NULL` | — | Sentido da movimentação |
| `descricao` | `VARCHAR(160)` | `NOT NULL` | — | Descrição do lançamento |
| `valor` | `DECIMAL(14,2)` | `NOT NULL` | — | Valor normalmente positivo (pode ser negativo em despesas de cartão para créditos/estornos de fatura e reajustes negativos de fatura) |
| `data` | `DATE` | `NOT NULL` | — | Data do lançamento |
| `efetivado` | `TINYINT(1)` | `NOT NULL` | `0` | `1` = efetivado/pago, `0` = pendente |
| `conta_id` | `INT UNSIGNED` | `NULL` | `NULL` | Conta afetada (origem na transferência; nulo em compra no cartão) |
| `conta_destino_id` | `INT UNSIGNED` | `NULL` | `NULL` | Conta de destino em transferências |
| `cartao_id` | `INT UNSIGNED` | `NULL` | `NULL` | Cartão utilizado em compras no crédito |
| `fatura_mes` | `CHAR(7)` | `NULL` | `NULL` | `YYYY-MM do vencimento da fatura (compras no cartao)` |
| `fatura_id` | `INT UNSIGNED` | `NULL` | `NULL` | `preenchido no lancamento que paga a fatura` — referência lógica a `faturas.id` (sem FK formal) |
| `ajuste` | `VARCHAR(10)` | `NULL` | `NULL` | `saldo = reajuste de conta; fatura = reajuste de fatura` |
| `investimento_id` | `INT UNSIGNED` | `NULL` | `NULL` | `transferencia de/para investimento (aplicacao ou resgate)` — referência lógica a `investimentos.id` (sem FK formal) |
| `sentido_invest` | `VARCHAR(10)` | `NULL` | `NULL` | `aplicacao = debita a conta; resgate = credita a conta` |
| `ignorar` | `TINYINT(1)` | `NOT NULL` | `0` | `sem uso: a funcao Ignorar foi retirada (coluna mantida para nao mexer na estrutura em producao)` |
| `categoria_id` | `INT UNSIGNED` | `NULL` | `NULL` | Categoria associada |
| `tags` | `VARCHAR(200)` | `NULL` | `NULL` | Marcadores livres |
| `observacao` | `VARCHAR(255)` | `NULL` | `NULL` | Observações adicionais |
| `grupo_id` | `VARCHAR(40)` | `NULL` | `NULL` | `agrupa repeticoes/parcelas` |
| `parcela_num` | `SMALLINT` | `NULL` | `NULL` | Número da parcela atual |
| `parcela_total` | `SMALLINT` | `NULL` | `NULL` | Total de parcelas da série |
| `recorrencia` | `VARCHAR(10)` | `NULL` | `NULL` | `fixa = sem fim, ate ser excluida` |
| `periodo` | `VARCHAR(6)` | `NULL` | `NULL` | `dia \| semana \| mes \| ano (series fixas)` |
| `importacao_id` | `INT UNSIGNED` | `NULL` | `NULL` | Referência lógica ao lote em `importacoes` (sem FK formal) |
| `hash_unico` | `CHAR(40)` | `NULL` | `NULL` | Hash SHA-1 para deduplicação em importações |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_lanc_hash (perfil_id, hash_unico)`
  - `KEY ix_lanc_data (perfil_id, data)`
  - `KEY ix_lanc_fatura (cartao_id, fatura_mes)`
  - `KEY ix_lanc_grupo (perfil_id, grupo_id)`
  - `KEY ix_lanc_efet (perfil_id, efetivado, data)`
- **Chaves estrangeiras:**
  - `fk_lanc_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`
  - `fk_lanc_conta`: `(conta_id)` → `contas(id)`
  - `fk_lanc_destino`: `(conta_destino_id)` → `contas(id)`
  - `fk_lanc_cartao`: `(cartao_id)` → `cartoes(id)`
  - `fk_lanc_cat`: `(categoria_id)` → `categorias(id)` `ON DELETE SET NULL`

---

### 3.4 `anexos`

- **Papel de escopo:** Escopo direto por `perfil_id` (além da FK obrigatória para `lancamentos`).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `lancamento_id` | `INT UNSIGNED` | `NOT NULL` | — | Lançamento ao qual o anexo pertence |
| `nome` | `VARCHAR(160)` | `NOT NULL` | — | Nome original do arquivo |
| `arquivo` | `VARCHAR(80)` | `NOT NULL` | — | Nome físico salvo em disco |
| `mime` | `VARCHAR(80)` | `NOT NULL` | — | Tipo MIME do arquivo |
| `tamanho` | `INT UNSIGNED` | `NOT NULL` | — | Tamanho em bytes |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de upload |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `KEY ix_anexo_lanc (lancamento_id)`
- **Chaves estrangeiras:**
  - `fk_anexo_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`
  - `fk_anexo_lanc`: `(lancamento_id)` → `lancamentos(id)` `ON DELETE CASCADE`

---

### 3.5 `filtros_salvos`

- **Papel de escopo:** Escopo direto por `perfil_id`.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `nome` | `VARCHAR(60)` | `NOT NULL` | — | Nome único do filtro no perfil |
| `consulta` | `VARCHAR(600)` | `NOT NULL` | — | Query string / parâmetros serializados do filtro |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_filtro_nome (perfil_id, nome)`
- **Chaves estrangeiras:**
  - `fk_filtro_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`

---

## 4. Investimentos e Risco do Patrimônio

### 4.1 `investimentos`

- **Papel de escopo:** Escopo direto por `perfil_id`.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `nome` | `VARCHAR(120)` | `NOT NULL` | — | Nome do ativo/produto |
| `tipo` | `ENUM('renda_fixa','acoes','fii','fundos','cripto','previdencia','outro')` | `NOT NULL` | `'renda_fixa'` | Classe do investimento |
| `instituicao` | `VARCHAR(80)` | `NULL` | `NULL` | Banco ou corretora |
| `taxa_anual` | `DECIMAL(6,2)` | `NOT NULL` | `0` | `rentabilidade estimada a.a. (%) usada na projecao` |
| `indexador` | `VARCHAR(10)` | `NOT NULL` | `'manual'` | `manual \| cdi \| pre \| poupanca` |
| `percentual_cdi` | `DECIMAL(7,2)` | `NOT NULL` | `100` | `% do CDI quando indexador = cdi` |
| `tributacao` | `VARCHAR(14)` | `NOT NULL` | `'nenhuma'` | `ir_regressivo \| isento \| nenhuma` |
| `data_vencimento` | `DATE` | `NULL` | `NULL` | Data de vencimento do título (quando aplicável) |
| `liquidez` | `VARCHAR(12)` | `NOT NULL` | `'diaria'` | `diaria \| vencimento` |
| `moeda` | `CHAR(3)` | `NOT NULL` | `'BRL'` | `BRL \| USD (exposicao ao dolar: exterior ou atrelado ao dolar)` |
| `ativo` | `TINYINT(1)` | `NOT NULL` | `1` | `1` = ativo, `0` = encerrado/inativo |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
- **Chaves estrangeiras:**
  - `fk_inv_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`

---

### 4.2 `investimento_movs`

- **Papel de escopo:** Escopo indireto via FK (`investimento_id` → `investimentos.id` e opcionalmente `lancamento_id` → `lancamentos.id`, ambos escopados por `perfil_id`).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `investimento_id` | `INT UNSIGNED` | `NOT NULL` | — | Investimento movimentado |
| `data` | `DATE` | `NOT NULL` | — | Data da movimentação |
| `tipo` | `ENUM('aporte','resgate','rendimento','reajuste')` | `NOT NULL` | — | Tipo de movimento |
| `valor` | `DECIMAL(14,2)` | `NOT NULL` | — | `resgate = valor bruto; reajuste pode ser negativo` |
| `ir` | `DECIMAL(14,2)` | `NOT NULL` | `0` | Imposto de renda retido |
| `iof` | `DECIMAL(14,2)` | `NOT NULL` | `0` | IOF retido |
| `lancamento_id` | `INT UNSIGNED` | `NULL` | `NULL` | Lançamento de transferência vinculado na conta |
| `obs` | `VARCHAR(160)` | `NULL` | `NULL` | Observação do movimento |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `KEY ix_mov_inv (investimento_id, data)`
- **Chaves estrangeiras:**
  - `fk_mov_inv`: `(investimento_id)` → `investimentos(id)` `ON DELETE CASCADE`
  - `fk_mov_lanc`: `(lancamento_id)` → `lancamentos(id)` `ON DELETE CASCADE`

---

### 4.3 `risco_snapshots`

- **Papel de escopo:** Escopo direto por `perfil_id`. Armazena a fotografia diária do risco patrimonial do perfil.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `data` | `DATE` | `NOT NULL` | — | Data da fotografia |
| `nivel_geral` | `TINYINT` | `NOT NULL` | — | Nível agregado de risco no dia |
| `dimensoes_json` | `MEDIUMTEXT` | `NOT NULL` | — | Dimensões detalhadas de risco em JSON |
| `indicadores_json` | `TEXT` | `NOT NULL` | — | Indicadores macroeconômicos utilizados em JSON |
| `exposicao_json` | `TEXT` | `NOT NULL` | — | JSON com `exposicao` (patrimônio, total investido, por indexador, % em USD), `dolarizacao`, `sensibilidade_pp` e `sugestoes` (gravado por `risco_snapshot_salvar()` em `RiscoService.php`) |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de geração |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_risco_dia (perfil_id, data)`
- **Chaves estrangeiras:**
  - `fk_risco_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`

---

## 5. Dados Globais do Sistema, Índices e Cenário Econômico

### 5.1 `indices`

- **Papel de escopo:** Tabela global do sistema (sem `perfil_id`). Armazena séries econômicas oficiais (Banco Central / SGS): `12` = CDI diário (% ao dia), `4389` = CDI anualizado base 252 (% a.a.), `432` = Selic meta (% a.a.).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `serie` | `VARCHAR(10)` | `NOT NULL` | — | Código da série SGS/BCB |
| `data` | `DATE` | `NOT NULL` | — | Data de referência da cotação/taxa |
| `valor` | `DECIMAL(14,8)` | `NOT NULL` | — | Valor da série na data |

- **Chaves e índices:**
  - `PRIMARY KEY (serie, data)`
- **Chaves estrangeiras:** nenhuma.

---

### 5.2 `parametros`

- **Papel de escopo:** Tabela global do sistema (sem `perfil_id`). Armazena pares chave-valor globais (ex.: controle de atualização de índices, bloqueios de login `lf:*` e limites de requisição `rl:*`).
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `chave` | `VARCHAR(60)` | `NOT NULL` | — | Chave única do parâmetro |
| `valor` | `VARCHAR(255)` | `NOT NULL` | — | Valor serializado |

- **Chaves e índices:**
  - `PRIMARY KEY (chave)`
- **Chaves estrangeiras:** nenhuma.

---

### 5.3 `cenario_noticias`

- **Papel de escopo:** Tabela global de cenário econômico (sem `perfil_id`). Manchetes diárias filtradas por tema, compartilhadas entre todos os perfis.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `data` | `DATE` | `NOT NULL` | — | Data de coleta/referência |
| `tema` | `VARCHAR(20)` | `NOT NULL` | — | Tema econômico da manchete |
| `titulo` | `VARCHAR(300)` | `NOT NULL` | — | Título da notícia |
| `fonte` | `VARCHAR(120)` | `NULL` | `NULL` | Nome do veículo/fonte |
| `url` | `VARCHAR(700)` | `NOT NULL` | — | Endereço completo da notícia |
| `url_hash` | `CHAR(40)` | `NOT NULL` | — | Hash SHA-1 da URL para deduplicação |
| `publicada_em` | `DATETIME` | `NULL` | `NULL` | Data/hora de publicação original |
| `destaque` | `TINYINT(1)` | `NOT NULL` | `0` | `1` = destaque, `0` = comum |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_cenario_noticia (data, tema, url_hash)`
  - `KEY ix_cenario_noticia_data (data, tema)`
- **Chaves estrangeiras:** nenhuma.

---

### 5.4 `cenario_diario`

- **Papel de escopo:** Tabela global de cenário econômico (sem `perfil_id`). Consolidação diária das manchetes e indicadores públicos.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `data` | `DATE` | `NOT NULL` | — | Data da leitura (chave primária) |
| `resumo` | `TEXT` | `NOT NULL` | — | Síntese textual do cenário no dia |
| `temas_json` | `MEDIUMTEXT` | `NOT NULL` | — | Agrupamento por temas em JSON |
| `indicadores_json` | `TEXT` | `NOT NULL` | — | Indicadores públicos do dia em JSON |
| `origem` | `VARCHAR(10)` | `NOT NULL` | `'ia'` | Origem da síntese (ex.: `ia`) |
| `modelo` | `VARCHAR(60)` | `NULL` | `NULL` | Modelo de IA utilizado |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |

- **Chaves e índices:**
  - `PRIMARY KEY (data)`
- **Chaves estrangeiras:** nenhuma.

---

### 5.5 `cenario_mensal`

- **Papel de escopo:** Tabela global de cenário econômico (sem `perfil_id`). Fechamento e perspectiva mensal compartilhados entre todos os perfis.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `mes` | `CHAR(7)` | `NOT NULL` | — | Mês de referência no formato `YYYY-MM` (chave primária) |
| `resumo` | `TEXT` | `NOT NULL` | — | Síntese do fechamento mensal |
| `perspectiva` | `TEXT` | `NOT NULL` | — | Perspectiva econômica para os próximos meses |
| `indicadores_json` | `TEXT` | `NOT NULL` | — | Indicadores consolidados do mês em JSON |
| `origem` | `VARCHAR(10)` | `NOT NULL` | `'ia'` | Origem da síntese (ex.: `ia`) |
| `modelo` | `VARCHAR(60)` | `NULL` | `NULL` | Modelo de IA utilizado |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |

- **Chaves e índices:**
  - `PRIMARY KEY (mes)`
- **Chaves estrangeiras:** nenhuma.

---

### 2.5 `descricoes_favoritas`

- **Papel de escopo:** Escopo direto por `perfil_id`. Armazena favoritos de descrição reutilizáveis no modal de lançamentos.
- **Engine / Charset:** `InnoDB` / `utf8mb4`

| Coluna | Tipo | Nulo | Default | Comentário / Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | `NOT NULL` | `AUTO_INCREMENT` | Chave primária |
| `perfil_id` | `INT UNSIGNED` | `NOT NULL` | — | Perfil proprietário |
| `tipo` | `ENUM('receita','despesa','transferencia')` | `NOT NULL` | `'despesa'` | Tipo do lançamento |
| `descricao` | `VARCHAR(160)` | `NOT NULL` | — | Descrição favorita (única por `perfil_id` e `tipo`) |
| `categoria_id` | `INT UNSIGNED` | `NULL` | `NULL` | Categoria sugerida (opcional) |
| `conta_id` | `INT UNSIGNED` | `NULL` | `NULL` | Conta sugerida (opcional) |
| `valor` | `DECIMAL(14,2)` | `NULL` | `NULL` | Valor sugerido (opcional) |
| `criado_em` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Data/hora de criação |

- **Chaves e índices:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_fav_desc (perfil_id, tipo, descricao)`
- **Chaves estrangeiras:**
  - `fk_fav_perfil`: `(perfil_id)` → `perfis(id)` `ON DELETE CASCADE`
  - `fk_fav_cat`: `(categoria_id)` → `categorias(id)` `ON DELETE SET NULL`
  - `fk_fav_conta`: `(conta_id)` → `contas(id)` `ON DELETE SET NULL`
