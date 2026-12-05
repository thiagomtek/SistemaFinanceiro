<?php
$API_JSON = true;
require_once __DIR__ . '/auth_check.php';

// Sino de notificacoes: GET = lista (e sincroniza os avisos do dia, no maximo 1x por hora por sessao); POST = marcar como lida.
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    json_out(['erro' => 'Método não permitido.'], 405);
}
if ($metodo === 'POST') {
    csrf_exigir();
    notificacoes_marcar_lida((int) ($_POST['id'] ?? 0));
    json_out(['ok' => true, 'nao_lidas' => notificacoes_nao_lidas()]);
}
$forcar = isset($_GET['forcar']) && limite_consumir('uso:notif_forcar:' . (int) usuario_id(), 10, 60);
if (empty($_SESSION['notif_sync']) || $_SESSION['notif_sync'] < time() - 3600 || $forcar) {
    notificacoes_sincronizar();
    $_SESSION['notif_sync'] = time();
}
json_out(['nao_lidas' => notificacoes_nao_lidas(), 'itens' => notificacoes_listar(15)]);
