---
name: Sistema Financeiro — Tema claro e escuro
description: Tokens semânticos de cor, tipografia, forma e componentes do sistemaFinanceiro, com tema claro (atual) e escuro ardósia azulado.
status: final
updated: "2026-12-11"
colors:
  # Tema claro: valores atuais do CSS, promovidos a tokens semânticos
  bg-app: '#f1f5f9'
  surface: '#ffffff'
  surface-sunken: '#f8fafc'
  surface-inverse: '#0f172a'
  border: '#e2e8f0'
  border-control: '#94a3b8'
  text: '#334155'
  text-strong: '#0f172a'
  text-muted: '#64748b'
  primary: '#0284c7'
  primary-text-on: '#ffffff'
  link: '#2563eb'
  success: '#15803d'
  danger: '#dc2626'
  warning: '#b45309'
  info: '#0369a1'
  card: '#9333ea'
  success-bg: '#dcfce7'
  danger-bg: '#fee2e2'
  warning-bg: '#fef3c7'
  info-bg: '#e0f2fe'
  neutral-bg: '#f1f5f9'
  focus-ring: '#2563eb'
  # Tema escuro: ardósia azulada, contraste calculado (WCAG 2.x)
  bg-app-dark: '#0b1220'
  surface-dark: '#111a2c'
  surface-raised-dark: '#1a2438'
  surface-sunken-dark: '#0f172a'
  surface-inverse-dark: '#0b1220'
  border-dark: '#334155'
  border-control-dark: '#64748b'
  text-dark: '#e2e8f0'
  text-strong-dark: '#f8fafc'
  text-muted-dark: '#94a3b8'
  primary-dark: '#38bdf8'
  primary-text-on-dark: '#0b1220'
  link-dark: '#60a5fa'
  success-dark: '#34d399'
  danger-dark: '#f87171'
  warning-dark: '#fbbf24'
  info-dark: '#7dd3fc'
  card-dark: '#c084fc'
  success-bg-dark: '#0f3d2e'
  danger-bg-dark: '#4a1d24'
  warning-bg-dark: '#4a3410'
  info-bg-dark: '#0c3a57'
  neutral-bg-dark: '#273449'
  success-text-dark: '#6ee7b7'
  danger-text-dark: '#fca5a5'
  warning-text-dark: '#fcd34d'
  neutral-text-dark: '#cbd5e1'
  focus-ring-dark: '#7dd3fc'
typography:
  body:
    fontFamily: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif
    fontSize: 14px
    fontWeight: 400
    lineHeight: 1.5
  table:
    fontSize: 13px
  kpi-value:
    fontSize: 20px
    fontWeight: 800
  kpi-label:
    fontSize: 11px
    fontWeight: 700
    letterSpacing: 0.04em
rounded:
  card: 10px
  control: 6px
  full: 9999px
spacing:
  control-height: 38px
  kpi-accent: 4px
  kpi-icon: 42px
components:
  card:
    backgroundColor: '{colors.surface}'
    textColor: '{colors.text}'
    rounded: '{rounded.card}'
  card-dark:
    backgroundColor: '{colors.surface-dark}'
    textColor: '{colors.text-dark}'
    rounded: '{rounded.card}'
  button-primary:
    backgroundColor: '{colors.primary}'
    textColor: '{colors.primary-text-on}'
    height: '{spacing.control-height}'
  button-primary-dark:
    backgroundColor: '{colors.primary-dark}'
    textColor: '{colors.primary-text-on-dark}'
    height: '{spacing.control-height}'
  input:
    backgroundColor: '{colors.surface}'
    textColor: '{colors.text-strong}'
    borderColor: '{colors.border-control}'
    height: '{spacing.control-height}'
  input-dark:
    backgroundColor: '{colors.surface-sunken-dark}'
    textColor: '{colors.text-strong-dark}'
    borderColor: '{colors.border-control-dark}'
    height: '{spacing.control-height}'
  badge-success-dark:
    backgroundColor: '{colors.success-bg-dark}'
    textColor: '{colors.success-text-dark}'
  badge-danger-dark:
    backgroundColor: '{colors.danger-bg-dark}'
    textColor: '{colors.danger-text-dark}'
  badge-warning-dark:
    backgroundColor: '{colors.warning-bg-dark}'
    textColor: '{colors.warning-text-dark}'
  badge-neutral-dark:
    backgroundColor: '{colors.neutral-bg-dark}'
    textColor: '{colors.neutral-text-dark}'
  modal-header:
    backgroundColor: '{colors.surface-inverse}'
    textColor: '{colors.primary-text-on}'
  modal-header-dark:
    backgroundColor: '{colors.surface-inverse-dark}'
    textColor: '{colors.text-strong-dark}'
---

# Sistema Financeiro — Tema claro e escuro

## Brand & Style

Interface de ERP pessoal, densa, sóbria e numérica. O tema escuro **continua a identidade ardósia azulada** que o sistema já usa na sidebar e nos cabeçalhos de modal (`#0f172a`): não é uma inversão do claro, e sim um segundo conjunto de valores para os mesmos papéis semânticos. A tipografia, o espaçamento, os raios e a altura de `38px` dos campos não mudam entre temas.

## Colors

- **Três camadas.** Valor bruto (hex) → token semântico (`bg-app`, `surface`, `text`, `danger`...) → token de componente. O CSS deve referenciar apenas tokens semânticos, nunca hex. Hoje há **zero** `var(--...)` e cerca de 560 hex em `admin_layout.css`, `erp_design_system.css` e `financeiro.css`, mais 28 cores em JavaScript (gráficos) e 8 estilos inline em PHP.
- **Claro:** os valores são os atuais. Três ajustes de contraste (ver tabela abaixo) já valem para o tema claro.
- **Escuro:** profundidade vem da tonalidade, não de sombra. `{colors.bg-app-dark}` < `{colors.surface-dark}` < `{colors.surface-raised-dark}`; sombras ficam quase invisíveis, então cartões usam borda `{colors.border-dark}`.
- **Semânticas de status** (receita/despesa/atenção/informação/cartão) mantêm o significado nos dois temas e ganham versão mais clara no escuro. Cor nunca é o único sinal: badges levam texto e KPIs levam ícone.
- **Texto sobre cor de destaque:** botão primário no escuro usa texto `{colors.primary-text-on-dark}` sobre `{colors.primary-dark}`, não branco.

### Contraste verificado (WCAG 2.x, calculado)

| Par | Razão | Meta | Resultado |
|---|---|---|---|
| texto `#e2e8f0` sobre superfície escura | 14,1 | 4,5 | passa |
| texto atenuado `#94a3b8` sobre superfície elevada | 6,1 | 4,5 | passa |
| primário `#38bdf8` sobre superfície | 8,1 | 4,5 | passa |
| link `#60a5fa` sobre superfície elevada | 6,1 | 4,5 | passa |
| sucesso / alerta / perigo / cartão (escuro) sobre superfície elevada | 8,1 / 9,3 / 5,6 / 5,9 | 4,5 | passa |
| badges escuros (texto sobre fundo) | 7,2 a 8,5 | 4,5 | passa |
| botão primário escuro (`#0b1220` sobre `#38bdf8`) | 8,7 | 4,5 | passa |
| borda de campo escuro `#64748b` sobre superfície | 3,7 | 3,0 | passa |
| anel de foco `#7dd3fc` sobre superfície | 10,4 | 3,0 | passa |
| **Claro:** `#94a3b8` sobre branco (texto atenuado atual) | 2,6 | 4,5 | **falha** → usar `#64748b` (4,8) |
| **Claro:** `#0284c7` sobre branco (texto/link primário) | 4,1 | 4,5 | **falha** em texto pequeno → usar `#0369a1` ou reservar para fundo |
| **Claro:** `#16a34a` e `#d97706` como texto sobre branco | 3,3 / 3,2 | 4,5 | **falha** → usar `{colors.success}` `#15803d` e `{colors.warning}` `#b45309` |
| **Claro:** borda `#cbd5e1` de campo sobre branco | 1,5 | 3,0 | **falha** → `{colors.border-control}` para campos |

## Typography

Pilha de sistema, sem fonte web. Corpo `14px`, tabelas `13px`, valores de KPI `20px`/800, rótulos de KPI em caixa alta `11px`. Números tabulares alinhados à direita. No escuro, não reduzir o peso nem o tamanho; texto claro sobre fundo escuro parece mais fino, então evitar peso menor que 400.

## Layout & Spacing

Sem mudança entre temas. Campos com `{spacing.control-height}`, KPIs com faixa lateral `{spacing.kpi-accent}` e ícone `{spacing.kpi-icon}`. O tema nunca altera medidas, apenas cor, borda e sombra.

## Elevation & Depth

Claro: sombra suave mais borda `{colors.border}`. Escuro: sem sombra decorativa; separar camadas por tom (`app` → `surface` → `surface-raised`) e por borda `{colors.border-dark}`. Modais ganham um véu `rgba(2, 6, 23, 0.7)` sobre o conteúdo.

## Shapes

Raio `{rounded.card}` em cartões, KPIs e modais; `{rounded.control}` em campos e botões; `{rounded.full}` em badges e switches. Iguais nos dois temas.

## Components

- **Cartão e KPI** (`.erp-kpi-card`, `.kpi`): fundo `{colors.surface}`, borda `{colors.border}`, faixa lateral semântica. No escuro usa `card-dark`; a faixa e o ícone usam as cores `-dark` do status.
- **Campos** (`.fin-field-prefix/suffix`, inputs, selects): fundo `{colors.surface-sunken-dark}` no escuro, para parecerem rebaixados; borda `{colors.border-control-dark}`.
- **Tabelas:** cabeçalho em `{colors.surface-sunken}`/`{colors.surface-sunken-dark}`; listras com tom sutil derivado da superfície; hover um passo mais claro.
- **Badges** (`.erp-badge`): pares de fundo/texto por status (ver `badge-*-dark`).
- **Modais** (`fin-modal`): cabeçalho já escuro nos dois temas; corpo e rodapé seguem a superfície do tema.
- **Gráficos (Chart.js):** cores de série, grade, eixos e tooltip lidos dos tokens em tempo de renderização; ao trocar de tema, destruir e recriar a instância (regra já existente em `PADROES_INTERFACE.md`).
- **Sidebar e navbar:** a sidebar já é escura; no tema escuro a navbar (hoje branca) passa a `{colors.surface-dark}` e a sidebar usa `{colors.surface-inverse-dark}` para continuar distinguível.

### Cores de categoria (definidas pelo usuário)

O valor em `categorias.cor` nunca muda. No tema escuro, a cor exibida é derivada: se a razão de contraste com `{colors.surface-dark}` for menor que 3:1, a luminosidade (HSL) sobe em passos até atingir 3:1, mantendo matiz e saturação. Vale para bolinhas, fatias de gráfico e qualquer marcador de categoria. O tema claro usa o valor guardado.

## Do's and Don'ts

- **Faça:** use sempre token semântico; declare `color-scheme: dark` no tema escuro (barras de rolagem, campos nativos e autofill); verifique contraste ao criar qualquer par novo.
- **Faça:** manter impressão e PDFs sempre em tema claro.
- **Não faça:** hex solto em CSS, JS ou `style=""` inline; branco puro (`#ffffff`) como texto no escuro (usar `{colors.text-strong-dark}`); preto puro como fundo.
- **Não faça:** indicar status só por cor; inverter automaticamente com `filter: invert()`.

## Tokens implementados (promovidos em 13/12/2026)

Decisão da mesa: o CSS (`sistema/assets/css/admin_layout.css`) é a fonte dos tokens derivados na implementação; a tabela abaixo é o retrato atual. Em caso de divergência com as seções anteriores, vale o que está implementado e validado por `validar_tema_escuro.py`.

| Token | Claro | Escuro |
|---|---|---|
| `--amber-200` | `#fde68a` | `#6b5214` |
| `--amber-50` | `#fffbeb` | `#2e2410` |
| `--amber-500` | `#f59e0b` | `#fbbf24` |
| `--amber-500-text` | `#f59e0b` | `#fbbf24` |
| `--amber-600` | `#d97706` | `#f5b014` |
| `--amber-800-text` | `#92400e` | `#fcd34d` |
| `--bg-app` | `#f1f5f9` | `#0b1220` |
| `--blue-100` | `#dbeafe` | `#12304f` |
| `--blue-200` | `#bfdbfe` | `#1e4a7a` |
| `--blue-300` | `#93c5fd` | `#2b5d94` |
| `--blue-400-text` | `#60a5fa` | `#60a5fa` |
| `--blue-50` | `#eff6ff` | `#0e2238` |
| `--blue-500` | `#3b82f6` | `#60a5fa` |
| `--blue-600` | `#2563eb` | `#38bdf8` |
| `--blue-700` | `#1d4ed8` | `#0ea5e9` |
| `--blue-700-text` | `#1d4ed8` | `#7dd3fc` |
| `--blue-800-text` | `#1e40af` | `#93c5fd` |
| `--border` | `#e2e8f0` | `#334155` |
| `--border-control` | `#8596ae` | `#64748b` |
| `--border-strong` | `#cbd5e1` | `#475569` |
| `--btn-sec-bg` | `var(--slate-500)` | `var(--border)` |
| `--btn-sec-bg-hover` | `var(--slate-600)` | `var(--border-strong)` |
| `--btn-sec-texto` | `var(--text-on-accent)` | `var(--text)` |
| `--btn-sec-borda` | `var(--slate-500)` | `var(--slate-500)` |
| `--modal-borda` | `transparent` | `var(--border)` |
| `--card` | `#9333ea` | `#c084fc` |
| `--danger` | `#dc2626` | `#f87171` |
| `--danger-bg` | `#fee2e2` | `#4a1d24` |
| `--disabled-opacity` | `1` | `0.6` |
| `--emerald-100` | `#d1fae5` | `#0f3d2e` |
| `--emerald-200` | `#a7f3d0` | `#166a4e` |
| `--emerald-50` | `#ecfdf5` | `#0d2b22` |
| `--emerald-500` | `#10b981` | `#34d399` |
| `--emerald-500-text` | `#10b981` | `#34d399` |
| `--emerald-600` | `#059669` | `#34d399` |
| `--emerald-600-text` | `#059669` | `#34d399` |
| `--emerald-700` | `#047857` | `#10b981` |
| `--emerald-800-text` | `#065f46` | `#6ee7b7` |
| `--field-bg` | `#ffffff` | `#0f172a` |
| `--focus-ring` | `#2563eb` | `#7dd3fc` |
| `--green-200` | `#bbf7d0` | `#166a4e` |
| `--green-50` | `#f0fdf4` | `#0d2b22` |
| `--green-600` | `#16a34a` | `#34d399` |
| `--green-800` | `#166534` | `#6ee7b7` |
| `--info` | `#0369a1` | `#7dd3fc` |
| `--info-bg` | `#e0f2fe` | `#0c3a57` |
| `--line-sky-600-20` | `rgba(2, 132, 199, 0.2)` | `rgba(56, 189, 248, 0.2)` |
| `--line-white-20` | `rgba(255, 255, 255, 0.2)` | `rgba(11, 18, 32, 0.2)` |
| `--line-white-30` | `rgba(255, 255, 255, 0.3)` | `rgba(11, 18, 32, 0.3)` |
| `--link` | `#2563eb` | `#60a5fa` |
| `--neutral-bg` | `#f1f5f9` | `#273449` |
| `--overlay-blue-600-25` | `rgba(37, 99, 235, 0.25)` | `rgba(125, 211, 252, 0.25)` |
| `--overlay-slate-900-52` | `rgba(15, 23, 42, 0.52)` | `rgba(2, 6, 23, 0.62)` |
| `--overlay-slate-900-60` | `rgba(15, 23, 42, 0.6)` | `rgba(2, 6, 23, 0.7)` |
| `--overlay-slate-900-65` | `rgba(15, 23, 42, 0.65)` | `rgba(2, 6, 23, 0.7)` |
| `--primary` | `#0284c7` | `#38bdf8` |
| `--primary-text` | `#0369a1` | `#38bdf8` |
| `--primary-text-on` | `#ffffff` | `#0b1220` |
| `--purple-100` | `#f3e8ff` | `#2a1a45` |
| `--purple-700` | `#7e22ce` | `#a855f7` |
| `--purple-800-text` | `#6b21a8` | `#d8b4fe` |
| `--red-200` | `#fecaca` | `#7f2d35` |
| `--red-300` | `#fca5a5` | `#b4474f` |
| `--red-50` | `#fef2f2` | `#2e1519` |
| `--red-500` | `#ef4444` | `#f87171` |
| `--red-500-text` | `#ef4444` | `#f87171` |
| `--red-700-text` | `#b91c1c` | `#fca5a5` |
| `--red-800-text` | `#991b1b` | `#fca5a5` |
| `--shadow-amber-500-25` | `rgba(245, 158, 11, 0.25)` | `transparent` |
| `--shadow-amber-500-35` | `rgba(245, 158, 11, 0.35)` | `transparent` |
| `--shadow-amber-600-35` | `rgba(217, 119, 6, 0.35)` | `transparent` |
| `--shadow-black-3` | `rgba(0, 0, 0, 0.03)` | `transparent` |
| `--shadow-black-4` | `rgba(0, 0, 0, 0.04)` | `transparent` |
| `--shadow-black-5` | `rgba(0, 0, 0, 0.05)` | `transparent` |
| `--shadow-black-8` | `rgba(0, 0, 0, 0.08)` | `transparent` |
| `--shadow-blue-600-14` | `rgba(37, 99, 235, 0.14)` | `transparent` |
| `--shadow-blue-600-15` | `rgba(37, 99, 235, 0.15)` | `transparent` |
| `--shadow-blue-600-25` | `rgba(37, 99, 235, 0.25)` | `transparent` |
| `--shadow-blue-600-30` | `rgba(37, 99, 235, 0.3)` | `transparent` |
| `--shadow-blue-600-35` | `rgba(37, 99, 235, 0.35)` | `transparent` |
| `--shadow-blue-600-8` | `rgba(37, 99, 235, 0.08)` | `transparent` |
| `--shadow-emerald-500-25` | `rgba(16, 185, 129, 0.25)` | `transparent` |
| `--shadow-emerald-500-35` | `rgba(16, 185, 129, 0.35)` | `transparent` |
| `--shadow-green-600-35` | `rgba(22, 163, 74, 0.35)` | `transparent` |
| `--shadow-purple-600-25` | `rgba(147, 51, 234, 0.25)` | `transparent` |
| `--shadow-red-500-25` | `rgba(239, 68, 68, 0.25)` | `transparent` |
| `--shadow-red-500-35` | `rgba(239, 68, 68, 0.35)` | `transparent` |
| `--shadow-red-600-35` | `rgba(220, 38, 38, 0.35)` | `transparent` |
| `--shadow-sky-600-15` | `rgba(2, 132, 199, 0.15)` | `transparent` |
| `--shadow-sky-600-25` | `rgba(2, 132, 199, 0.25)` | `transparent` |
| `--shadow-sky-600-30` | `rgba(2, 132, 199, 0.3)` | `transparent` |
| `--shadow-sky-600-35` | `rgba(2, 132, 199, 0.35)` | `transparent` |
| `--shadow-slate-500-25` | `rgba(100, 116, 139, 0.25)` | `transparent` |
| `--shadow-slate-700-35` | `rgba(51, 65, 85, 0.35)` | `transparent` |
| `--shadow-slate-900-8` | `rgba(15, 23, 42, 0.08)` | `transparent` |
| `--shadow-teal-600-25` | `rgba(13, 148, 136, 0.25)` | `transparent` |
| `--sky-200` | `#bae6fd` | `#1e4a7a` |
| `--sky-25` | `#f0f7ff` | `#1a2438` |
| `--sky-400-text` | `#38bdf8` | `#38bdf8` |
| `--slate-150` | `#eef2f7` | `#1a2438` |
| `--slate-200` | `#e2e8f0` | `#273449` |
| `--slate-300` | `#cbd5e1` | `#334155` |
| `--slate-300-text` | `#cbd5e1` | `#cbd5e1` |
| `--slate-400` | `#94a3b8` | `#64748b` |
| `--slate-50-text` | `#f8fafc` | `#f8fafc` |
| `--slate-500` | `#64748b` | `#94a3b8` |
| `--slate-600` | `#475569` | `#a3b1c6` |
| `--slate-700` | `#334155` | `#94a3b8` |
| `--slate-800` | `#1e293b` | `#334155` |
| `--slate-800-text` | `#1e293b` | `#e2e8f0` |
| `--slate-950` | `#020617` | `#060a13` |
| `--success` | `#15803d` | `#34d399` |
| `--success-bg` | `#dcfce7` | `#0f3d2e` |
| `--success-text-soft` | `#15803d` | `#6ee7b7` |
| `--surface` | `#ffffff` | `#111a2c` |
| `--surface-inverse` | `#0f172a` | `#0b1220` |
| `--surface-raised` | `#f1f5f9` | `#1a2438` |
| `--surface-sunken` | `#f8fafc` | `#0f172a` |
| `--teal-600` | `#0d9488` | `#2dd4bf` |
| `--teal-700` | `#0f766e` | `#14b8a6` |
| `--teal-700-text` | `#0f766e` | `#5eead4` |
| `--text` | `#334155` | `#e2e8f0` |
| `--text-muted` | `#64748b` | `#94a3b8` |
| `--text-on-accent` | `#ffffff` | `#0b1220` |
| `--text-on-inverse` | `#ffffff` | `#f8fafc` |
| `--text-secondary` | `#475569` | `#cbd5e1` |
| `--text-strong` | `#0f172a` | `#f8fafc` |
| `--text-subtle` | `#94a3b8` | `#94a3b8` |
| `--violet-100` | `#ede9fe` | `#271d4a` |
| `--violet-500` | `#8b5cf6` | `#a78bfa` |
| `--violet-600-text` | `#7c3aed` | `#c4b5fd` |
| `--warning` | `#b45309` | `#fbbf24` |
| `--warning-bg` | `#fef3c7` | `#4a3410` |
| `--warning-text-soft` | `#b45309` | `#fcd34d` |
| `--yellow-100` | `#fef9c3` | `#3b3410` |
| `--yellow-200` | `#fef08a` | `#6b5a14` |
| `--yellow-800-text` | `#854d0e` | `#fde047` |
| `--badge-danger-bg` | `#fee2e2` | `#4a1d24` |
| `--badge-danger-text` | `#b91c1c` | `#fca5a5` |
| `--badge-info-bg` | `#e0f2fe` | `#0c3a57` |
| `--badge-info-text` | `#0369a1` | `#7dd3fc` |
| `--badge-neutral-bg` | `#f1f5f9` | `#273449` |
| `--badge-neutral-text` | `#475569` | `#cbd5e1` |
| `--badge-success-bg` | `#dcfce7` | `#0f3d2e` |
| `--badge-success-text` | `#15803d` | `#6ee7b7` |
| `--badge-warning-bg` | `#fef9c3` | `#4a3410` |
| `--badge-warning-text` | `#854d0e` | `#fcd34d` |
| `--faixa-marca` | `#1e293b` | `#f8fafc` |
| `--grafico-receita` | `#16a34a` | `#34d399` |
| `--grafico-despesa` | `#dc2626` | `#f87171` |
| `--grafico-patrimonio` | `#d97706` | `#fbbf24` |
| `--grafico-saldo` | `#2563eb` | `#60a5fa` |
| `--grafico-cartao` | `#9333ea` | `#c084fc` |
| `--grafico-neutro` | `#64748b` | `#94a3b8` |
| `--grafico-grade` | `#f1f5f9` | `#223049` |
| `--grafico-eixo-linha` | `rgba(0, 0, 0, 0.1)` | `#334155` |
| `--grafico-tooltip-bg` | `rgba(0, 0, 0, 0.8)` | `#1a2438` |
| `--grafico-tooltip-texto` | `#ffffff` | `#f8fafc` |
| `--grafico-tooltip-borda` | `rgba(0, 0, 0, 0.8)` | `#334155` |
