<?php
$API_JSON = true;
require_once __DIR__ . '/auth_check.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_out(['erro' => 'Método não permitido.'], 405);
}
limite_exigir_api('resgate_previa', 60, 60); // calculo pesado: limite por usuario (RN-52)

// Previa de resgate pelo valor LIQUIDO na conta (vazio = total): bruto, IR, IOF (editaveis) e liquido.
try {
    foreach (['inv', 'valor', 'data', 'ir', 'iof'] as $campo) {
        if (isset($_GET[$campo]) && !is_scalar($_GET[$campo])) {
            throw new InvalidArgumentException('Parâmetros inválidos.');
        }
    }
    $valor = isset($_GET['valor']) && $_GET['valor'] !== '' ? (string) $_GET['valor'] : null;
    $data = isset($_GET['data']) && $_GET['data'] !== '' ? (string) $_GET['data'] : date('Y-m-d');
    $ir = isset($_GET['ir']) && $_GET['ir'] !== '' ? $_GET['ir'] : null;
    $iof = isset($_GET['iof']) && $_GET['iof'] !== '' ? $_GET['iof'] : null;
    json_out(rf_previa_resgate_liquido((int) ($_GET['inv'] ?? 0), $valor, $data, $ir, $iof));
} catch (InvalidArgumentException $e) {
    json_out(['erro' => $e->getMessage()], 422);
}
