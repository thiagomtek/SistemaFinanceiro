---
tracker_id: ""
type: epic
id: 5
title: "Correção de Bugs e Endurecimento Pós-Revisão"
covers: [CAP-5]
okrs: [OKR-5]
refined: true
status: done
---

# Épico 5: Correção de Bugs e Endurecimento Pós-Revisão

## Description

Consolida e resolve os 62 achados identificados em [revisao-bugs-sistema-financeiro.md](file:///home/thiago/git/sistemaFinanceiro/_bmad-output/initiative-organizacao-e-qualidade/revisao-bugs-sistema-financeiro.md) e aplica as 4 decisões de negócio aprovadas em [duvidas-revisao-codigo.md](file:///home/thiago/git/sistemaFinanceiro/_bmad-output/initiative-organizacao-e-qualidade/duvidas-revisao-codigo.md).

## Requirements

- **E05-REQ-01:** Todas as mutações em `importar_extrato.php`, `importar_fatura.php`, `fatura.php`, `cartoes.php`, `contas.php`, `categorias.php` e `InvestimentoService.php` devem validar posse por `perfil_id()` e rejeitar IDs inválidos/de outro perfil sem criar registros silenciosamente.
- **E05-REQ-02:** `auth_check.php`, `bootstrap.php`, `login.php`, `api_cenario_atualizar.php` e `PermissaoService.php` devem endurecer validação de sessão/cookie, política unificada de senha (`cadastro_senha_valida()`, mínimo 10 caracteres) e rate limit em troca de senha.
- **E05-REQ-03:** `LancamentoService.php` deve corrigir `recorrencias_gerar()` em séries diárias > 5000 dias e bloquear alterações indevidas em `ajuste = 'saldo'` e `ajuste = 'fatura'`.
- **E05-REQ-04:** `CartaoService.php` deve bloquear inativação de cartão enquanto houver qualquer fatura não paga ou `ajuste = 'restante'` pendente.
- **E05-REQ-05:** `RendaFixaService.php` deve revalidar saldo em resgates líquidos retroativos editados, considerar mesma data na checagem posterior e corrigir contabilização de IR quando há falta de saldo.
- **E05-REQ-06:** `DashboardService.php` deve excluir reajustes de saldo e histórico importado, e `AlocacaoService.php` deve classificar `liquidez = 'vencimento'` em `'prazo'` e dividir reserva pelos meses reais com despesa (mínimo 1).
- **E05-REQ-07:** `ExtratoService.php` e `ImportacaoService.php` devem persistir todos os hashes (incluindo pares), envolver criação+posição inicial em transação e alinhar cálculo de hashes entre análise e aplicação.
- **E05-REQ-08:** `PushService.php` e `RiscoService.php` devem tratar `$_SESSION ?? []` em CLI; `manifest.php` deve usar origem dinâmica (DEC-004) e `sw.php` garantir fallback offline válido.
- **E05-REQ-09:** Demais achados médios/baixos em serviços (`AjusteService`, `LoteService`, `NotificacaoService`, `ProjecaoService`, `CenarioService`, `InflacaoService`), telas PHP, `app.js`, `inv_painel.js`, `sql/schema.sql` e `docker/apache-financeiro.conf` devem ser corrigidos.
- **E05-REQ-10:** As lacunas de testes HTTP/comportamentais apontadas em `tools/ci/` devem ser cobertas, mantendo `validar_php.sh`, `validar_js_embutido.sh` e todas as suítes `testes_*.php` verdes.

## Done when

- Todas as 4 histórias (`5.1` a `5.4`) concluídas em branch derivada de `develop`, com `config_versao.php`, `config_novidades.php` e `VALIDACOES_FUNCIONALIDADES.md` atualizados e suítes `tools/ci/` 100% verdes.
