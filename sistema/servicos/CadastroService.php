<?php
declare(strict_types=1);

/* CadastroService: Contas, cartoes, categorias do perfil e saldos por conta. */

function contas_do_perfil(bool $so_ativas = false): array
{
    return q_all('SELECT * FROM contas WHERE perfil_id = ?' . ($so_ativas ? ' AND ativa = 1' : '') . ' ORDER BY nome', [perfil_id()]);
}

function cartoes_do_perfil(bool $so_ativos = false): array
{
    return q_all('SELECT * FROM cartoes WHERE perfil_id = ?' . ($so_ativos ? ' AND ativo = 1' : '') . ' ORDER BY nome', [perfil_id()]);
}

function categorias_do_perfil(?string $tipo = null): array
{
    $sql = 'SELECT c.*, p.nome AS pai_nome FROM categorias c LEFT JOIN categorias p ON p.id = c.pai_id WHERE c.perfil_id = ?';
    $par = [perfil_id()];
    if ($tipo) {
        $sql .= ' AND c.tipo = ?';
        $par[] = $tipo;
    }
    return q_all($sql . ' ORDER BY c.tipo, COALESCE(p.nome, c.nome), c.pai_id IS NOT NULL, c.nome', $par);
}

/** Teto de itens por perfil (evita que um usuario esgote disco e CPU criando registros sem fim). */
const CADASTRO_LIMITES = ['contas' => 50, 'cartoes' => 40, 'categorias' => 300, 'investimentos' => 60];

/** @throws InvalidArgumentException quando o perfil ja tem o maximo de itens da tabela */
function limite_entidade_exigir(string $tabela, string $rotulo): void
{
    if (!array_key_exists($tabela, CADASTRO_LIMITES)) {
        throw new InvalidArgumentException('Entidade inválida.');
    }
    $max = CADASTRO_LIMITES[$tabela];
    if ($max > 0 && (int) q_val("SELECT COUNT(*) FROM $tabela WHERE perfil_id = ?", [perfil_id()]) >= $max) {
        throw new InvalidArgumentException('Limite de ' . $max . ' ' . $rotulo . ' atingido. Exclua ou inative algum antes de criar outro.');
    }
}

function pertence_ao_perfil(string $tabela, ?int $id): bool
{
    if (!$id) {
        return false;
    }
    if (!in_array($tabela, ['contas', 'cartoes', 'categorias', 'investimentos'], true)) {
        return false;
    }
    return (bool) q_val("SELECT id FROM $tabela WHERE id = ? AND perfil_id = ?", [$id, perfil_id()]);
}

/**
 * Efeito de um grupo de lancamentos (colunas tipo, conta_id, conta_destino_id, sentido_invest e total) nas contas: [conta_id => +/-].
 * Fonte unica da regra de sinal: receita e resgate de investimento creditam a conta; despesa, aplicacao e a origem da
 * transferencia debitam; o destino da transferencia credita.
 * @return array<int,float>
 */
function lancamento_efeito_contas(array $r): array
{
    $v = (float) $r['total'];
    $c = (int) $r['conta_id'];
    if ($r['tipo'] === 'receita' || ($r['sentido_invest'] ?? '') === 'resgate') {
        return [$c => $v];
    }
    if ($r['tipo'] === 'despesa') {
        return [$c => -$v];
    }
    $ef = [$c => -$v];
    if (!empty($r['conta_destino_id'])) {
        $d = (int) $r['conta_destino_id'];
        $ef[$d] = ($ef[$d] ?? 0.0) + $v;
    }
    return $ef;
}

/** Soma o efeito de lancamentos agrupados em $saldos (conta_id => saldo). */
function aplicar_efeito_contas(array &$saldos, array $linhas): void
{
    foreach ($linhas as $l) {
        foreach (lancamento_efeito_contas($l) as $conta => $delta) {
            $saldos[$conta] = ($saldos[$conta] ?? 0.0) + $delta;
        }
    }
}

/** Arredonda valor monetario em 2 casas e normaliza -0.0 para 0.0. */
function arredondar_moeda(float $v): float
{
    $r = round($v, 2);
    return $r == 0.0 ? 0.0 : $r;
}

/** Saldo atual (so efetivados) por conta: [conta_id => saldo]. */
function saldos_por_conta(): array
{
    $pid = perfil_id();
    $saldos = [];
    foreach (q_all('SELECT id, saldo_inicial FROM contas WHERE perfil_id = ?', [$pid]) as $c) {
        $saldos[(int) $c['id']] = (float) $c['saldo_inicial'];
    }
    aplicar_efeito_contas($saldos, q_all(
        'SELECT tipo, conta_id, conta_destino_id, sentido_invest, SUM(valor) AS total FROM lancamentos
         WHERE perfil_id = ? AND efetivado = 1 AND cartao_id IS NULL AND conta_id IS NOT NULL GROUP BY tipo, conta_id, conta_destino_id, sentido_invest',
        [$pid]
    ));
    foreach ($saldos as $id => $s) {
        $saldos[$id] = arredondar_moeda($s);
    }
    return $saldos;
}

function saldo_total_contas(): float
{
    $ativas = array_column(contas_do_perfil(true), 'id');
    $total = 0.0;
    foreach (saldos_por_conta() as $id => $s) {
        if (in_array($id, array_map('intval', $ativas), true)) {
            $total += $s;
        }
    }
    return arredondar_moeda($total);
}

/**
 * Saldo previsto por conta (RN-02): saldo inicial + lancamentos (efetivados e pendentes) ate $ate + faturas de cartao
 * em aberto com valor positivo (debitadas da conta pagadora) com vencimento ate $ate (padrao: ultimo dia do mes corrente).
 * Alinhado a saldo_previsto_por_dia() para garantir consistencia com efetivados futuros.
 * @return array<int,float> conta_id => saldo previsto
 */
function saldos_previstos_por_conta(?string $ate = null): array
{
    $ate = $ate ?: date('Y-m-t');
    $pid = perfil_id();
    $prev = [];
    foreach (q_all('SELECT id, saldo_inicial FROM contas WHERE perfil_id = ?', [$pid]) as $c) {
        $prev[(int) $c['id']] = (float) $c['saldo_inicial'];
    }
    aplicar_efeito_contas($prev, q_all(
        'SELECT tipo, conta_id, conta_destino_id, sentido_invest, SUM(valor) AS total FROM lancamentos
         WHERE perfil_id = ? AND cartao_id IS NULL AND conta_id IS NOT NULL AND data <= ?
         GROUP BY tipo, conta_id, conta_destino_id, sentido_invest',
        [$pid, $ate]
    ));
    foreach (cartoes_do_perfil() as $cartao) {
        if (!$cartao['conta_pagamento_id']) {
            continue;
        }
        foreach (faturas_do_cartao($cartao) as $f) {
            if (!$f['paga'] && $f['total'] > 0.004 && $f['vencimento'] <= $ate) {
                $c = (int) $cartao['conta_pagamento_id'];
                $prev[$c] = ($prev[$c] ?? 0.0) - $f['total'];
            }
        }
    }
    foreach ($prev as $id => $s) {
        $prev[$id] = arredondar_moeda($s);
    }
    return $prev;
}

function saldo_total_previsto(?string $ate = null): float
{
    $ativas = array_map('intval', array_column(contas_do_perfil(true), 'id'));
    $total = 0.0;
    foreach (saldos_previstos_por_conta($ate) as $id => $s) {
        if (in_array($id, $ativas, true)) {
            $total += $s;
        }
    }
    return arredondar_moeda($total);
}

// ------------------------------------------------------ categorias de sistema

const CATEGORIAS_SISTEMA = [
    ['Reajuste', 'receita', '#0ea5e9'],
    ['Reajuste', 'despesa', '#0ea5e9'],
    ['Reajuste de fatura', 'despesa', '#f59e0b'],
];

/** Garante as categorias de sistema do perfil (nao editaveis). Usadas pelos reajustes de saldo e de fatura. */
function garantir_categorias_sistema(int $pid): void
{
    $existentes = [];
    foreach (q_all(
        "SELECT id, nome, tipo, sistema FROM categorias WHERE perfil_id = ? AND pai_id IS NULL AND nome IN ('Reajuste', 'Reajuste de fatura')",
        [$pid]
    ) as $row) {
        $existentes[$row['tipo'] . '|' . $row['nome']] = $row;
    }
    foreach (CATEGORIAS_SISTEMA as list($nome, $tipo, $cor)) {
        $chave = $tipo . '|' . $nome;
        if (isset($existentes[$chave])) {
            if ((int) $existentes[$chave]['sistema'] === 0) {
                q('UPDATE categorias SET sistema = 1 WHERE id = ? AND sistema = 0', [(int) $existentes[$chave]['id']]);
            }
            continue;
        }
        try {
            q_insert('INSERT INTO categorias (perfil_id, nome, tipo, cor, sistema) VALUES (?,?,?,?,1)', [$pid, $nome, $tipo, $cor]);
        } catch (PDOException $ex) {
            if ((string) $ex->getCode() !== '23000') {
                throw $ex;
            }
        }
    }
}

function categoria_sistema_id(string $nome, string $tipo): int
{
    garantir_categorias_sistema(perfil_id());
    return (int) q_val('SELECT id FROM categorias WHERE perfil_id = ? AND tipo = ? AND nome = ? AND pai_id IS NULL', [perfil_id(), $tipo, $nome]);
}

// ------------------------------------------------------ estilo de contas e favoritos de descricao

const CONTA_COR_PADRAO = '#2563eb';
const CONTA_ICONE_PADRAO = 'fa-university';
const CONTA_CORES = [
    '#2563eb' => 'Azul',
    '#0ea5e9' => 'Ciano',
    '#16a34a' => 'Verde',
    '#0d9488' => 'Turquesa',
    '#7c3aed' => 'Roxo',
    '#db2777' => 'Rosa',
    '#ea580c' => 'Laranja',
    '#dc2626' => 'Vermelho',
    '#ca8a04' => 'Âmbar',
    '#475569' => 'Cinza',
];
const CONTA_ICONES = [
    'fa-university' => 'Banco',
    'fa-money' => 'Dinheiro',
    'fa-credit-card' => 'Cartão / Digital',
    'fa-briefcase' => 'Trabalho / Empresa',
    'fa-line-chart' => 'Investimentos',
    'fa-building' => 'Instituição',
    'fa-shield' => 'Reserva',
    'fa-usd' => 'Câmbio',
    'fa-star' => 'Principal',
    'fa-wallet' => 'Carteira',
];

/** Normaliza cor hexadecimal (#RRGGBB) e icone contra a whitelist da conta. */
function conta_normalizar_estilo(?string $cor, ?string $icone): array
{
    $c = trim((string) $cor);
    $corNorm = preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : CONTA_COR_PADRAO;
    $ic = trim((string) $icone);
    $iconeNorm = array_key_exists($ic, CONTA_ICONES) ? $ic : CONTA_ICONE_PADRAO;
    return ['cor' => $corNorm, 'icone' => $iconeNorm];
}

/** Lista descricoes favoritas do perfil atual, opcionalmente filtradas por tipo. */
function favoritos_do_perfil(?string $tipo = null): array
{
    $sql = 'SELECT f.id, f.tipo, f.descricao, f.categoria_id, f.conta_id, f.valor,
                   cat.nome AS cat_nome, c.nome AS conta_nome
            FROM descricoes_favoritas f
            LEFT JOIN categorias cat ON cat.id = f.categoria_id AND cat.perfil_id = f.perfil_id
            LEFT JOIN contas c ON c.id = f.conta_id AND c.perfil_id = f.perfil_id
            WHERE f.perfil_id = ?';
    $par = [perfil_id()];
    if ($tipo !== null && in_array($tipo, ['receita', 'despesa', 'transferencia'], true)) {
        $sql .= ' AND f.tipo = ?';
        $par[] = $tipo;
    }
    return q_all($sql . ' ORDER BY f.descricao ASC', $par);
}

/** Salva ou atualiza um favorito de descricao escopado por perfil_id(). */
function favorito_salvar(array $d): int
{
    $pid = perfil_id();
    $tipo = in_array($d['tipo'] ?? '', ['receita', 'despesa', 'transferencia'], true) ? (string) $d['tipo'] : 'despesa';
    $descricao = trim((string) ($d['descricao'] ?? ''));
    if ($descricao === '') {
        throw new InvalidArgumentException('Informe a descrição para salvar nos favoritos.');
    }
    if (mb_strlen($descricao) > 160) {
        $descricao = mb_substr($descricao, 0, 160);
    }

    $categoriaId = !empty($d['categoria_id']) ? (int) $d['categoria_id'] : null;
    if ($tipo === 'transferencia') {
        $categoriaId = null;
    } elseif ($categoriaId !== null && !pertence_ao_perfil('categorias', $categoriaId)) {
        throw new InvalidArgumentException('Categoria inválida para este perfil.');
    }

    $contaId = !empty($d['conta_id']) ? (int) $d['conta_id'] : null;
    if ($contaId !== null && !pertence_ao_perfil('contas', $contaId)) {
        throw new InvalidArgumentException('Conta inválida para este perfil.');
    }

    $valor = null;
    if (isset($d['valor']) && $d['valor'] !== '' && $d['valor'] !== null) {
        $v = parse_valor($d['valor']);
        if ($v > 0) {
            $valor = arredondar_moeda($v);
        }
    }

    $existente = q_val('SELECT id FROM descricoes_favoritas WHERE perfil_id = ? AND tipo = ? AND descricao = ?', [$pid, $tipo, $descricao]);
    if ($existente) {
        q(
            'UPDATE descricoes_favoritas SET categoria_id = ?, conta_id = ?, valor = ? WHERE id = ? AND perfil_id = ?',
            [$categoriaId, $contaId, $valor, (int) $existente, $pid]
        );
        return (int) $existente;
    }

    return q_insert(
        'INSERT INTO descricoes_favoritas (perfil_id, tipo, descricao, categoria_id, conta_id, valor) VALUES (?,?,?,?,?,?)',
        [$pid, $tipo, $descricao, $categoriaId, $contaId, $valor]
    );
}

/** Exclui um favorito de descricao do perfil atual. */
function favorito_excluir(int $id): bool
{
    if ($id <= 0) {
        throw new InvalidArgumentException('Favorito inválido.');
    }
    $pid = perfil_id();
    if (!q_val('SELECT id FROM descricoes_favoritas WHERE id = ? AND perfil_id = ?', [$id, $pid])) {
        throw new InvalidArgumentException('Favorito não encontrado.');
    }
    q('DELETE FROM descricoes_favoritas WHERE id = ? AND perfil_id = ?', [$id, $pid]);
    return true;
}
