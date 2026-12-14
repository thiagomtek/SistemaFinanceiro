<?php
$API_JSON = true;
require_once __DIR__ . '/auth_check.php';

// Preferencia de tema do usuario logado: GET = le; POST tema=auto|claro|escuro = grava (so a linha do proprio usuario).
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    json_out(['erro' => 'Método não permitido.'], 405);
}
if ($metodo === 'GET') {
    json_out(['ok' => true, 'tema' => tema_do_usuario()]);
}

csrf_exigir();

try {
    $tema = tema_salvar((string) ($_POST['tema'] ?? ''));
    json_out(['ok' => true, 'tema' => $tema]);
} catch (InvalidArgumentException $e) {
    json_out(['erro' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    $cod = (int) $e->getCode();
    json_out(['erro' => $e->getMessage()], in_array($cod, [401, 500, 503], true) ? $cod : 503);
}
