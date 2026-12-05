<?php
$PAGINA_PUBLICA = true;
require_once __DIR__ . '/auth_check.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(usuario_id() ? 'index.php' : 'login.php');
}
if (usuario_id()) {
    csrf_exigir();
}
$_SESSION = [];
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}
if (!headers_sent()) {
    $opcoesCookie = [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => requisicao_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    setcookie(SESSAO_COOKIE_MANTER, '', $opcoesCookie);
    setcookie(session_name(), '', $opcoesCookie);
}
redirect('login.php');
