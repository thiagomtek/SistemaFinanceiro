# Retrospectiva BMAD — Epic 6 (Onda 4: Validação Módulo a Módulo no `fin_app_dev` + `fin_db_dev`)

**Data:** 05/12/2026  
**Branch de integração:** `feat/revisao-ponta-a-ponta` (`v1.18.16`)  
**Decisão de aceite:** **ACEITO** (Portão de saída da Onda 4 cumprido)

---

## 1. Cobertura Executada ao Vivo (`http://127.0.0.1:8098` + MariaDB 10.5)

- **Rotas públicas e proteção anônima:** `login.php`, `cadastro.php`, `manifest.php`, `sw.php` (200 sem erros PHP); `index.php` (302 → `login.php`); `api_*.php` (401 JSON); `POST logout.php` anônimo/expirado (302 → `login.php` sem 419).
- **Telas autenticadas (editor `qa.revisao@teste.local`):** `index.php`, `lancamentos.php`, `contas.php`, `cartoes.php`, `categorias.php`, `investimentos.php`, `projecao.php`, `cenario.php`, `perfil.php`, `fatura.php`, `importar_fatura.php`, `importar_extrato.php`, `modelo.php` (todas 200 sem warnings/notices); `anexo.php?id=999999` (404); `usuarios.php` (302 RBAC).
- **Endpoints `api_*.php` (9/9):** GET retornando JSON válido, métodos não permitidos retornando `405` + header `Allow:`, POST sem CSRF bloqueado (`419`), e `api_cenario_atualizar.php` bloqueado (`403`) para não-admin.
- **Fluxos financeiros no MariaDB 10.5 (`fin_db_dev`):** criação de conta, cartão e investimento RF, consulta a `api_investimento_painel.php` e `api_resgate_previa.php`, bloqueio de escrita do perfil `leitor` (`qa.leitor@teste.local`), logout seguro (`GET` não encerra sessão; `POST+CSRF` encerra e expira cookies `FINMANTER` e `FINSESSID`), e isolamento 100% confirmado do perfil 1 (`1051` lançamentos intactos).
- **Rotina CLI:** `cron_notificacoes.php` executado dentro de `fin_app_dev` com saída limpa (sem VAPID).

---

## 2. Bug Real Capturado pela Onda 4 e Corrigido via História BMAD

- **Story 6.1 (`v1.18.16`, alto):** Os logs do Apache em `fin_app_dev` capturaram `PHP Warning: Use of undefined constant SESSAO_COOKIE_MANTER` em `sistema/logout.php:22`, impedindo a expiração do cookie `FINMANTER`. Corrigido para `'FINMANTER'` + adicionado header `Allow: POST` em `api_cenario_perfil.php`, validado com teste em `testes_seguranca.php`, revalidação ao vivo (0 warnings no log Apache) e revisão independente aprovada.

---

## 3. Portão de Saída da Onda 4

- [x] `COBERTURA.md` atualizado com honestidade (distinguindo `testado` vs `lido` para dependências externas não configuradas no dev).
- [x] Bug encontrado na validação ao vivo corrigido estritamente via Story BMAD (`Story 6.1`) com teste e revisão independente.
- [x] Logs do `fin_app_dev` zerados de warnings/notices/fatals PHP após a Story 6.1.
- [x] Próxima onda (**Onda 5 — Revisão Total Final Independente**) pronta para iniciar.
