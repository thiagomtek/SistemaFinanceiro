<?php
$API_JSON = true;
require_once __DIR__ . '/auth_check.php';
admin_sistema_exigir(true); // gasta rede e cota de IA do servidor: exclusivo do administrador do sistema (RN-52)

// "Atualizar agora" (so o administrador do sistema): roda a mesma rotina diaria (indicadores, leitura do dia, fechamento mensal, foto do risco). No maximo 1x a cada 30 minutos.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    json_out(['erro' => 'Use POST.'], 405);
}
csrf_exigir();

$agora = time();
$pdo = db();
$iniciou = !$pdo->inTransaction();
if ($iniciou) {
    $pdo->beginTransaction();
}
try {
    $sqlForUpd = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $ult = (int) (q_val('SELECT valor FROM parametros WHERE chave = ?' . $sqlForUpd, ['cenario_manual_em']) ?? 0);
    $lockEm = (int) (q_val('SELECT valor FROM parametros WHERE chave = ?' . $sqlForUpd, ['cenario_manual_lock']) ?? 0);
    if ($agora - $ult < 1800) {
        if ($iniciou) {
            $pdo->commit();
        }
        header('Retry-After: ' . max(1, 1800 - ($agora - $ult)));
        json_out(['erro' => 'A atualização foi feita há menos de 30 minutos. Aguarde um pouco.'], 429);
    }
    if ($lockEm > 0 && $agora - $lockEm < 300) {
        if ($iniciou) {
            $pdo->commit();
        }
        header('Retry-After: 60');
        json_out(['erro' => 'Atualização já em andamento. Aguarde um pouco.'], 429);
    }
    parametro_set('cenario_manual_lock', (string) $agora);
    if ($iniciou) {
        $pdo->commit();
    }
} catch (Throwable $t) {
    if ($iniciou && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $t;
}

@set_time_limit(180);
sessao_liberar(); // rotina longa que nao grava na sessao: nao pode travar as outras abas
try {
    $res = cenario_atualizar_tudo(true);
    parametro_set('cenario_manual_em', (string) time());
} finally {
    parametro_set('cenario_manual_lock', '0');
}
json_out($res + ['ok' => true]);
