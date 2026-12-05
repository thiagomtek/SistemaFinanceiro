# Mapa de Cobertura — Revisão Ponta a Ponta (`sistemaFinanceiro`)

Legenda de situação:
- `nao_visto`: ainda não inspecionado nesta revisão.
- `lido`: código inspecionado com revisão de lógica/segurança/regras.
- `testado`: validado por teste automatizado e/ou execução reproduzida no ambiente dev isolado (`fin_app_dev` / `fin_db_dev`).

---

## 1. Núcleo, Autenticação e Infraestrutura

| Arquivo | Tipo | Situação | Observações / Achados |
|---|---|---|---|
| `sistema/auth_check.php` | Núcleo | `nao_visto` | |
| `sistema/bd.php` | Núcleo | `nao_visto` | |
| `sistema/bootstrap.php` | Núcleo | `nao_visto` | |
| `sistema/header.php` | Layout | `nao_visto` | |
| `sistema/footer.php` | Layout | `nao_visto` | |
| `sistema/config_versao.php` | Config | `nao_visto` | |
| `sistema/config_novidades.php` | Config | `nao_visto` | |
| `docker/apache-financeiro.conf` | Infra | `nao_visto` | |
| `docker/php.ini` | Infra | `nao_visto` | |
| `Dockerfile` | Infra | `nao_visto` | |
| `docker-compose.yml` | Infra | `lido` | Arquitetura produção `fin_app` + `fin_db` conferida |

---

## 2. Telas e Ativos PWA (`sistema/*.php`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sistema/index.php` | `nao_visto` | Dashboard |
| `sistema/login.php` | `nao_visto` | Login e primeiro acesso |
| `sistema/logout.php` | `nao_visto` | Logout |
| `sistema/cadastro.php` | `nao_visto` | Cadastro público |
| `sistema/perfil.php` | `nao_visto` | Meu perfil + Push |
| `sistema/usuarios.php` | `nao_visto` | Gestão de usuários/permissões |
| `sistema/contas.php` | `nao_visto` | Contas e reajuste de saldo |
| `sistema/categorias.php` | `nao_visto` | Categorias e subcategorias |
| `sistema/lancamentos.php` | `nao_visto` | Lançamentos, filtros, lote |
| `sistema/cartoes.php` | `nao_visto` | Cartões de crédito |
| `sistema/fatura.php` | `nao_visto` | Fatura do cartão |
| `sistema/fatura_modais.php` | `nao_visto` | Modais de fatura |
| `sistema/importar_fatura.php` | `nao_visto` | Importação de fatura PDF/CSV/XLSX |
| `sistema/importar_extrato.php` | `nao_visto` | Importação de extratos PDF/OFX/CSV/XLSX |
| `sistema/investimentos.php` | `nao_visto` | Investimentos / Renda Fixa / CDI |
| `sistema/projecao.php` | `nao_visto` | Projeção de saldo e patrimônio |
| `sistema/cenario.php` | `nao_visto` | Cenário econômico, inflação, risco e alocação |
| `sistema/anexo.php` | `nao_visto` | Download/exibição de anexos |
| `sistema/modelo.php` | `nao_visto` | Download de planilha modelo |
| `sistema/manifest.php` | `nao_visto` | PWA manifest |
| `sistema/sw.php` | `nao_visto` | Service Worker + Push |
| `sistema/offline.html` | `nao_visto` | Fallback offline PWA |

---

## 3. Endpoints API (`sistema/api_*.php`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sistema/api_cenario.php` | `nao_visto` | |
| `sistema/api_cenario_atualizar.php` | `nao_visto` | |
| `sistema/api_cenario_perfil.php` | `nao_visto` | |
| `sistema/api_investimento_painel.php` | `nao_visto` | |
| `sistema/api_notificacoes.php` | `nao_visto` | |
| `sistema/api_projecao.php` | `nao_visto` | |
| `sistema/api_projecao_risco.php` | `nao_visto` | |
| `sistema/api_push.php` | `nao_visto` | |
| `sistema/api_resgate_previa.php` | `nao_visto` | |

---

## 4. Serviços (`sistema/servicos/*Service.php`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sistema/servicos/AjusteService.php` | `nao_visto` | |
| `sistema/servicos/AlocacaoService.php` | `nao_visto` | |
| `sistema/servicos/AnexoService.php` | `nao_visto` | |
| `sistema/servicos/CadastroPublicoService.php` | `nao_visto` | |
| `sistema/servicos/CadastroService.php` | `nao_visto` | |
| `sistema/servicos/CartaoService.php` | `nao_visto` | |
| `sistema/servicos/CenarioFiltroService.php` | `nao_visto` | |
| `sistema/servicos/CenarioService.php` | `nao_visto` | |
| `sistema/servicos/DashboardService.php` | `nao_visto` | |
| `sistema/servicos/ExtratoService.php` | `nao_visto` | |
| `sistema/servicos/FaturaImportService.php` | `nao_visto` | |
| `sistema/servicos/FaturaPdfService.php` | `nao_visto` | |
| `sistema/servicos/FormatoService.php` | `nao_visto` | |
| `sistema/servicos/ImportacaoService.php` | `nao_visto` | |
| `sistema/servicos/IndiceService.php` | `nao_visto` | |
| `sistema/servicos/InflacaoService.php` | `nao_visto` | |
| `sistema/servicos/InvestimentoService.php` | `nao_visto` | |
| `sistema/servicos/LancamentoService.php` | `nao_visto` | |
| `sistema/servicos/LayoutService.php` | `nao_visto` | |
| `sistema/servicos/LimiteService.php` | `nao_visto` | |
| `sistema/servicos/LoteService.php` | `nao_visto` | |
| `sistema/servicos/NotificacaoService.php` | `nao_visto` | |
| `sistema/servicos/PerfilService.php` | `nao_visto` | |
| `sistema/servicos/PermissaoService.php` | `nao_visto` | |
| `sistema/servicos/ProjecaoService.php` | `nao_visto` | |
| `sistema/servicos/PushService.php` | `nao_visto` | |
| `sistema/servicos/RendaFixaService.php` | `nao_visto` | |
| `sistema/servicos/RiscoService.php` | `nao_visto` | |
| `sistema/servicos/XlsxReaderService.php` | `nao_visto` | |

---

## 5. Rotinas CLI / Cron e Scripts JS

| Arquivo | Tipo | Situação | Observações / Achados |
|---|---|---|---|
| `sistema/cron_cenario.php` | Cron | `nao_visto` | |
| `sistema/cron_notificacoes.php` | Cron | `nao_visto` | |
| `sistema/assets/js/app.js` | JS | `nao_visto` | |
| `sistema/assets/js/cenario.js` | JS | `nao_visto` | |
| `sistema/assets/js/dashboard.js` | JS | `nao_visto` | |
| `sistema/assets/js/erp_dialogs.js` | JS | `nao_visto` | |
| `sistema/assets/js/inv_painel.js` | JS | `nao_visto` | |
| `sistema/assets/js/lancamentos.js` | JS | `nao_visto` | |
| `sistema/assets/js/projecao.js` | JS | `nao_visto` | |

---

## 6. Banco de Dados (`sql/`)

| Arquivo | Situação | Observações / Achados |
|---|---|---|
| `sql/schema.sql` | `nao_visto` | |
| `sql/alteracoes/20261026_ajustes_e_categorias_de_sistema.sql` | `nao_visto` | |
| `sql/alteracoes/20261026_ignorar_observacao_anexos_filtros.sql` | `nao_visto` | |
| `sql/alteracoes/20261026_investimentos_cdi_transferencias.sql` | `nao_visto` | |
| `sql/alteracoes/20261026_recorrencia_fixa.sql` | `nao_visto` | |
| `sql/alteracoes/20261026_usuarios_permissoes.sql` | `nao_visto` | |
| `sql/alteracoes/20261027_indices_lancamentos.sql` | `nao_visto` | |
| `sql/alteracoes/20261029_push_assinaturas.sql` | `nao_visto` | |
| `sql/alteracoes/20261103_cadastro_publico.sql` | `nao_visto` | |
| `sql/alteracoes/20261103_cenario_risco.sql` | `nao_visto` | |
