<?php
$API_JSON = true;
require_once __DIR__ . '/auth_check.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_out(['erro' => 'Método não permitido.'], 405);
}
limite_exigir_api('inv_painel', 60, 60); // calculo pesado: limite por usuario (RN-52)

// KPIs e series de um investimento para o modal da tela Investimentos (somente leitura, escopado pelo perfil).
try {
    json_out(investimento_painel((int) ($_GET['id'] ?? 0)));
} catch (InvalidArgumentException $e) {
    json_out(['erro' => $e->getMessage()], 422);
}
