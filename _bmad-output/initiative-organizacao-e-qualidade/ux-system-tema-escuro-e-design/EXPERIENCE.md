---
name: Sistema Financeiro — Experiência compartilhada do tema
status: final
updated: "2026-12-11"
---

# Experiência compartilhada: tema claro, escuro e automático

Contrato de comportamento do tema. Os valores visuais ficam em [DESIGN.md](DESIGN.md); em caso de conflito, `DESIGN.md` e este arquivo vencem qualquer mockup.

## Tone of voice

Português do Brasil, direto e curto. Rótulos: **Tema**, **Automático**, **Claro**, **Escuro**. Sem humor nem metáforas ("modo noturno" não é usado). Confirmação por toast discreto: "Tema escuro ativado." Erro: "Não foi possível salvar o tema. Ele vale só neste navegador."

## Information architecture

- **Seletor de tema** na navbar, à direita, ao lado do menu do usuário: botão com ícone (sol, lua ou meia-lua para automático) que abre um menu de três opções (`Automático`, `Claro`, `Escuro`) com a opção ativa marcada.
- Telas públicas (`login.php`, `cadastro.php`) seguem o tema do sistema operacional e ganham o mesmo seletor compacto no canto superior.
- Nenhuma tela nova. O tema é uma camada transversal sobre todas as telas autenticadas, modais, gráficos, PDFs impressos e o PWA.
- Breakpoints existentes não mudam. No mobile o seletor fica dentro do menu do usuário para não competir com o botão do menu lateral.

## Component patterns

- **Seletor de tema:** três opções mutuamente exclusivas (`role="menuitemradio"`), valor padrão `Automático`. Selecionar aplica na hora, sem recarregar a página, e fecha o menu.
- **Troca ao vivo:** cores, `color-scheme`, `meta theme-color` (`#0f172a` no escuro e claro, pois a barra do navegador acompanha a navbar) e gráficos atualizam juntos. Gráficos são destruídos e recriados com os tokens do novo tema.
- **Precedência:** escolha explícita do usuário > tema do sistema operacional > claro.
- **Impressão e exportação:** sempre tema claro (`@media print`), independentemente da escolha.
- **Mídia e logotipos:** imagens e ícones SVG com cor fixa precisam de variante ou usar `currentColor`. Nenhum `filter: invert()`.

## State patterns

- **Persistência:** a preferência fica na conta do usuário (banco) e vale em todos os dispositivos; o servidor já entrega a página com o tema certo.

- **Carregamento da página:** o tema correto é aplicado antes da primeira pintura (script mínimo no `<head>`), para não piscar em branco no escuro.
- **Vazio** (`.erp-empty-state`), **loading** (`ERP.btnLoading`, esqueletos) e **erro** (`ERP.toast.*`, alertas): precisam de par de cores nos dois temas; ícone e texto nunca dependem só da cor.
- **Somente leitura** (`.modo-leitura`) e **desabilitado** (`:disabled`): continuam distinguíveis no escuro (opacidade reduzida mais cursor, nunca cinza que se confunda com o fundo).
- **Falha ao salvar preferência:** o tema vale neste navegador (cópia local), o toast avisa "Não foi possível salvar o tema na sua conta." e não há bloqueio.
- **Sem JavaScript:** o sistema usa o tema do sistema operacional via CSS (`prefers-color-scheme`) e permanece legível.
- **Offline (PWA):** o tema escolhido vem do armazenamento local e funciona sem rede.

## Accessibility floor

Meta formal adotada: **WCAG 2.x AA**.

- Texto normal 4,5:1; texto grande e componentes de interface (bordas de campo, ícones informativos, anel de foco) 3:1. Os pares de [DESIGN.md#contraste-verificado-wcag-2x-calculado](DESIGN.md) são a referência e devem ser reverificados a cada token novo.
- **Foco visível** em todos os controles, com `{colors.focus-ring}` e `{colors.focus-ring-dark}` e contorno de 2px; nunca `outline: none` sem substituto.
- **Movimento reduzido:** a troca de tema não anima cores quando `prefers-reduced-motion: reduce`; caso contrário, transição de até 150ms só em fundo e cor.
- **Contraste forçado** (`forced-colors: active`): não sobrescrever cores do usuário em bordas e foco.
- Seletor operável por teclado (Enter/Espaço abre, setas navegam, Esc fecha) e com nome acessível "Tema: Escuro" (estado atual no rótulo).
- Cor nunca é o único sinal de status: badges têm texto e KPIs têm ícone.

## Key flows

### Fluxo 1: Marina troca para o escuro à noite

1. Marina abre o dashboard às 22h, e o sistema operacional já está no escuro; o sistema abre no escuro porque o padrão é `Automático`.
2. Ela abre o seletor de tema e escolhe `Claro` para ver um gráfico no relatório.
3. A tela troca na hora; um toast confirma "Tema claro ativado."
4. **Clímax:** ao recarregar, o tema escolhido permanece, sem piscar.
5. **Falha:** se o salvamento falhar, o toast avisa que a escolha vale só neste navegador.

### Fluxo 2: Rafael confere lançamentos no celular

1. Rafael abre o PWA no celular, em modo escuro do sistema.
2. Abre a listagem de lançamentos; tabela, badges e paginação estão legíveis.
3. Abre o modal de novo lançamento; campos, prefixo `R$` e botão primário respeitam o contraste.
4. **Clímax:** o valor digitado e o erro de validação aparecem com contraste suficiente (vermelho claro com texto de erro, não só cor).
5. **Falha:** sem rede, o PWA mantém o tema e mostra o estado offline no padrão do sistema.

### Fluxo 3: Ana imprime o relatório

1. Ana usa o tema escuro e escolhe Imprimir/PDF.
2. **Clímax:** a saída sai em tema claro, sem fundo preto gasto em tinta.
