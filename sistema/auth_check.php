<?php
declare(strict_types=1);

/*
 * Guarda de autenticacao (mesmo papel do auth_check.php do ERP). Inclua no topo de toda pagina:
 *   require_once __DIR__ . '/auth_check.php';
 * Antes do include: $PAGINA_PUBLICA = true (login/logout) ou $API_JSON = true (endpoints api_*.php, responde 401 em JSON).
 */

require_once __DIR__ . '/bootstrap.php';

if (empty($PAGINA_PUBLICA)) {
    if (!usuario_id()) {
        if (!empty($API_JSON)) {
            json_out(['erro' => 'Sessão expirada.'], 401);
        }
        redirect('login.php');
    }
    // permissoes por tela (usuario inativo, nao aprovado ou com senha alterada perde o acesso na hora)
    $uAuth = q_one('SELECT ativo, aprovacao, senha_hash FROM usuarios WHERE id = ?', [(int) usuario_id()]);
    $sigAtual = $uAuth ? sessao_assinatura_senha((string) $uAuth['senha_hash']) : '';
    $sigSess = (string) ($_SESSION['senha_sig'] ?? '');
    $sessaoValida = $uAuth
        && (int) $uAuth['ativo'] === 1
        && (string) ($uAuth['aprovacao'] ?? 'aprovado') === 'aprovado'
        && $sigSess !== ''
        && hash_equals($sigAtual, $sigSess);
    if (!$sessaoValida) {
        $_SESSION = [];
        if (PHP_SAPI !== 'cli') {
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_destroy();
            }
            $cookieOpt = ['expires' => time() - 3600, 'path' => '/', 'secure' => requisicao_https(), 'httponly' => true, 'samesite' => 'Lax'];
            setcookie('FINMANTER', '', $cookieOpt);
            if (session_name() !== '') {
                setcookie(session_name(), '', $cookieOpt);
            }
        }
        if (!empty($API_JSON)) {
            json_out(['erro' => 'Sessão expirada.'], 401);
        }
        redirect('login.php');
    }
    garantir_perfil();
    permissao_exigir_pagina(!empty($API_JSON));
}

// receitas/despesas fixas sao sem fim: mantem as proximas ocorrencias geradas (no maximo uma checagem por hora por sessao;
// criar uma serie ja gera ate o horizonte e a projecao estende por conta propria)
if (empty($PAGINA_PUBLICA) && empty($API_JSON) && (time() - (int) ($_SESSION['rec_checado_em'] ?? 0)) > 3600) {
    try {
        recorrencias_estender();
        $_SESSION['rec_checado_em'] = time();
    } catch (Throwable $e) {
        // nunca impede o uso do sistema
    }
}
