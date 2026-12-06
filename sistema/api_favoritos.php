<?php
$API_JSON = true;
require_once __DIR__ . '/auth_check.php';

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET', 'POST', 'DELETE'], true)) {
    header('Allow: GET, POST, DELETE');
    json_out(['erro' => 'Método não permitido.'], 405);
}

if ($metodo === 'GET') {
    $tipo = isset($_GET['tipo']) && in_array($_GET['tipo'], ['receita', 'despesa', 'transferencia'], true)
        ? (string) $_GET['tipo']
        : null;
    json_out(['ok' => true, 'itens' => favoritos_do_perfil($tipo)]);
}

csrf_exigir();

$raw = file_get_contents('php://input');
$dados = [];
if (is_string($raw) && trim($raw) !== '' && stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== false) {
    $dec = json_decode($raw, true);
    if (is_array($dec)) {
        $dados = $dec;
    }
} else {
    $dados = $_POST;
}

try {
    if ($metodo === 'DELETE' || ($dados['acao'] ?? '') === 'excluir') {
        $id = (int) ($dados['id'] ?? $_GET['id'] ?? 0);
        favorito_excluir($id);
        json_out(['ok' => true, 'itens' => favoritos_do_perfil()]);
    }

    $id = favorito_salvar($dados);
    json_out(['ok' => true, 'id' => $id, 'itens' => favoritos_do_perfil()]);
} catch (InvalidArgumentException $e) {
    json_out(['erro' => $e->getMessage()], 422);
}
