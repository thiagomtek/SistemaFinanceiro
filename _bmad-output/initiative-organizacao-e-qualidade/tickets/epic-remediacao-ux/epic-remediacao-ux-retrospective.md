---
epic: epic-remediacao-ux
date: 2026-12-06
verdict: accepted-with-open-items
criteria: declared
headless: false
---

# Retrospectiva — Remediação de UX, Responsividade e Consistência Visual (`epic-remediacao-ux`)

## Epic summary

- **Épico:** [epic-remediacao-ux.md](./epic-remediacao-ux.md) (*Remediação de UX, Responsividade e Consistência Visual*)
- **Branch de execução:** `feat/epic-remediacao-ux` (commits locais a partir de `5b03b5a`, sem push)
- **Histórias concluídas (`status: built`, `pending_tickets: []`):**
  - `6.1` (`built`, em revisão/aceite) — *Responsividade mobile e sobreposição de `.fin-field-suffix`* | Range: `5b03b5a..76ade9d` | Plano: [story-responsividade-mobile-e-sufixos-plan.md](./tickets/story-responsividade-mobile-e-sufixos-plan.md)
  - `6.2` (`built`, em revisão/aceite) — *Fluxo de Categorias, permissões em `.modo-leitura` e microcopy de Cenário* | Range: `76ade9d..ffc3224` | Plano: [story-fluxo-categorias-modo-leitura-e-cenario-plan.md](./tickets/story-fluxo-categorias-modo-leitura-e-cenario-plan.md)
  - `6.3` (`built`, em revisão/aceite) — *Estados vazios canônicos (`.erp-empty-state`), loading e tratamento de erro* | Range: `ffc3224..90e8820` | Plano: [story-estados-vazios-loading-e-erros-plan.md](./tickets/story-estados-vazios-loading-e-erros-plan.md)
  - `6.4` (`built`, em revisão/aceite) — *Padronização de tokens (`38px`, KPIs, `.erp-switch`, `.erp-badge`, modais e paginação)* | Range: `90e8820..56420d0` | Plano: [story-padronizacao-tokens-kpis-badges-e-modais-plan.md](./tickets/story-padronizacao-tokens-kpis-badges-e-modais-plan.md)
- **Rastreabilidade (`tickets.py trace epic-remediacao-ux`):** `clean: true` — todos os 11 requisitos (`E06-REQ-01` a `E06-REQ-11`), 4 invariantes (`INV-1` a `INV-4`) e `OKR-6` cobertos pelas stories e planos, sem `uncovered_ids`, `unmapped_okrs` ou `missing_context`.
- **Inventário de evidências:**
  - *Disponíveis:* `epic-remediacao-ux.md`, 4 story files, 4 plan files (`<intent-contract>` e revisões `quick`), diff completo `5b03b5a..56420d0` (4 commits não-merge, 25 arquivos em `sistema/`), `ux-audit-sistema-financeiro.md`, `PADROES_INTERFACE.md` e execução CLI de `validar_php.sh`, `validar_js_embutido.sh` e `testes_dominio.php`.
  - *Ausentes (escopo reduzido declarado):* logs de sessão detalhados dos workers individuais não foram minerados; verificação visual/interativa em navegador headless ou desktop não foi executada no ambiente CLI.

## Findings

### Aggregate views — Architecture delta & God-class / size growth
- **Sem violações arquiteturais ou crescimento anômalo (`checked and clean`):**
  - `git diff 5b03b5a..HEAD --stat -- sistema/assets/css/admin_layout.css sistema/assets/css/erp_design_system.css` retornou vazio, preservando o tema base conforme fronteira do épico.
  - Nenhum arquivo de serviço (`sistema/servicos/*Service.php`) foi alterado; o maior crescimento líquido em código executável foi em [categorias.php](../../../../sistema/categorias.php) (`+47` linhas) e [dashboard.js](../../../../sistema/assets/js/dashboard.js) (`+43` linhas), enquanto [cartoes.php](../../../../sistema/cartoes.php) reduziu `-44` linhas ao remover código morto e tabela clonada.

### Aggregate views — Duplication map & Pattern divergence
1. **`emptyStateHtml` duplicado com contrato divergente de escape XSS (`defer`):**
   - *Fonte:* [cenario.js](../../../../sistema/assets/js/cenario.js) (`emptyStateHtml` sem `escapeHtml(desc)`, usado com `<strong>`), [projecao.js](../../../../sistema/assets/js/projecao.js) (`emptyStateHtml` com `escapeHtml(desc)`), [dashboard.js](../../../../sistema/assets/js/dashboard.js) (`mostrarVazioGrafico` replicando o mesmo HTML `.erp-empty-state`).
   - *Risco:* Atualmente apenas literais estáticas são passadas, mas funções homônimas com contratos opostos de sanitização criam risco de manutenção entre módulos.
   - *Disposição:* `defer` | *Prevenção:* centralizar `ERP.emptyStateHtml(...)` em `app.js` ou `erp_dialogs.js` quando houver próxima refatoração JS.
2. **Regra `height: 36px` redundante em CSS e estilo inline residual (`defer`):**
   - *Fonte:* [financeiro.css](../../../../sistema/assets/css/financeiro.css#L56) mantém `.filtros .form-control, .filtros select { height: 36px; ... }` sobrescrita apenas pela regra `38px` na linha 140; [index.php](../../../../sistema/index.php#L65) mantém `style="height:38px;padding:6px 10px;width:auto"` inline no `<input type="month">`.
   - *Disposição:* `defer` | *Prevenção:* remover regras legadas ao adicionar sobrescritas no mesmo arquivo CSS.
3. **Script anti-duplo envio duplicado em telas públicas (`accept`):**
   - *Fonte:* [login.php](../../../../sistema/login.php) e [cadastro.php](../../../../sistema/cadastro.php) replicam o IIFE inline de trava de submit + restauração `pageshow`.
   - *Disposição:* `accept` (justificado porque telas públicas não carregam `app.js` / `erp_dialogs.js`).

### Diff-scope review — Edge cases nas fronteiras entre stories
4. **`.erp-checkbox` e `.erp-switch` sem feedback visual de `disabled` (`fix now`):**
   - *Fonte:* [importar_extrato.php](../../../../sistema/importar_extrato.php) e [importar_fatura.php](../../../../sistema/importar_fatura.php) combinam `disabled` (introduzido na 6.2 para leitores e linhas sem destino) com `.erp-checkbox` / `.erp-switch` (migrados na 6.4). Como [erp_design_system.css](../../../../sistema/assets/css/erp_design_system.css#L699-L802) oculta o `<input>` nativo (`opacity: 0`) e [financeiro.css](../../../../sistema/assets/css/financeiro.css) não define estilo para `input:disabled + .erp-checkbox-box` / `input:disabled + .erp-switch-slider`, o controle desabilitado mantém aparência clicável.
   - *Disposição:* `fix now` | *Prevenção:* ao migrar controles para wrappers customizados, sempre testar estado `:disabled` em conjunto com regras de permissão.
5. **`.kpi-grid-5` em viewports `1200px–1360px` com sidebar aberta (`defer`):**
   - *Fonte:* [financeiro.css](../../../../sistema/assets/css/financeiro.css#L101-L104) fixa `repeat(5, minmax(0, 1fr))` acima de `1199px`, reduzindo cada card de [fatura.php](../../../../sistema/fatura.php) e [cenario.php](../../../../sistema/cenario.php) para ~170–190px quando a sidebar está aberta.
   - *Disposição:* `defer` (verificar no teste visual em navegador antes de ajustar breakpoint para `1360px` ou `1400px`).

### Diff-scope review — Verification gaps
6. **`VALIDACOES_FUNCIONALIDADES.md` marcou `validada` apenas com linters CLI e inspeção estática (`fix now` — verificação em navegador):**
   - *Fonte:* [VALIDACOES_FUNCIONALIDADES.md](../../../../sistema/documentacao/VALIDACOES_FUNCIONALIDADES.md) (registros de `6.1` a `6.4`) e seções *Verification* das 4 stories.
   - *Evidência:* `validar_php.sh`, `validar_js_embutido.sh`, `testes_dominio.php` e `validar_repositorio.sh` passaram em CLI, mas renderização `375x812`, fluxo com usuário leitor em navegador, simulação de HTTP `500` em `api_favoritos.php` / `api_projecao_risco.php` e sobreposição de `ERP.confirm` sobre `.fin-modal` não foram exercitados em runtime.
   - *Disposição:* `fix now` (executar checklist visual rápido em navegador antes do merge `feat/epic-remediacao-ux` -> `develop`).

## Behavior verification

- **Exercitado em CLI após o commit final `56420d0`:**
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli bash tools/ci/validar_php.sh` → `Sintaxe PHP OK.` (exit `0`)
  - `bash tools/ci/validar_js_embutido.sh` → `JS embutido OK (15 bloco(s) em 11 arquivo(s); assets JS validados).` (exit `0`)
  - `docker run --rm -v "$PWD:/app" -w /app php:7.4-cli php tools/ci/testes_dominio.php` → `TODOS OS TESTES PASSARAM` (exit `0`)
- **Não exercitado em runtime:** interação em navegador ao vivo (desktop e `375x812`), sessão com perfil `leitor` e simulação de erros HTTP `500` nas APIs de projeção e favoritos.

## Previous-retro follow-through

- Não há arquivo de retrospectiva anterior em [epic-correcao-bugs-revisao](../epic-correcao-bugs-revisao/) (`epic-correcao-bugs-revisao-retrospective.md` ausente); nada a acompanhar de épico prévio.

## Action items

1. **[Remediação — Dev]** Adicionar estilos de estado `:disabled` (`opacity`, `cursor: not-allowed`) em [financeiro.css](../../../../sistema/assets/css/financeiro.css) para `input:disabled + .erp-checkbox-box` e `input:disabled + .erp-switch-slider` usados em `importar_extrato.php` e `importar_fatura.php`.
2. **[Validação — Usuário / QA]** Executar verificação rápida em navegador (`375x812`, usuário `leitor` nas telas e importações, erro simulado em `api_favoritos.php` / `api_projecao_risco.php`, `.kpi-grid-5` entre `1200px–1360px` e `ERP.confirm` sobre `.fin-modal`) antes de concluir o aceite e fazer merge em `develop`.
3. **[Melhoria futura — Dev (opcional/defer)]** Unificar `emptyStateHtml` / `mostrarVazioGrafico` em um helper compartilhado com sanitização consistente e remover a regra morta `height: 36px` de `financeiro.css:56` e o inline de `index.php:65`.

## Decision records

- Nenhuma decisão arquitetural nova passou no teste de ADR: todas as alterações seguiram decisões e tokens já documentados em [PADROES_INTERFACE.md](../../../../sistema/documentacao/PADROES_INTERFACE.md) e nas fronteiras de [epic-remediacao-ux.md](./epic-remediacao-ux.md).

## Acceptance verdict

- **Veredito:** `accepted-with-open-items` (`criteria: declared`)
- **Justificativa baseada em evidências:**
  - Todas as 4 stories (`6.1`–`6.4`) estão com status `built`, `pending_tickets` está vazio e `tickets.py trace` confirmou 100% de cobertura (`E06-REQ-01`..`E06-REQ-11`, `INV-1`..`INV-4`, `OKR-6`).
  - Os temas base (`admin_layout.css` e `erp_design_system.css`) permaneceram intactos e os portões `validar_php.sh`, `validar_js_embutido.sh` e `testes_dominio.php` passaram com saída `0` após o último commit (`56420d0`).
  - O veredito é `accepted-with-open-items` (e não `accepted` pleno) devido à ausência de verificação visual/runtime em navegador e ao achado de estado `:disabled` sem feedback visual em `.erp-checkbox`/`.erp-switch`.

## Open questions

- Deseja aplicar agora a correção pontual de `:disabled` para `.erp-checkbox`/`.erp-switch` em `financeiro.css` antes da validação em navegador e do fechamento do épico pela Sofia (`bmad-agent-po`)?
