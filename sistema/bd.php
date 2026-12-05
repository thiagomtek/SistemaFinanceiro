<?php
declare(strict_types=1);

/* Conexao PDO e atalhos de consulta (q, q_all, q_one, q_val, q_insert). MariaDB 10.5 em producao; SQLite so em testes locais. */

function db_mysql_opcoes(): array
{
    return [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
}

function db_mysql_dsn(): string
{
    $host = getenv('DB_HOST') ?: 'db';
    $porta = getenv('DB_PORT');
    $portaLimpa = $porta !== false ? trim($porta) : '';
    $banco = getenv('DB_NAME') ?: 'financeiro';
    return sprintf(
        'mysql:host=%s;%sdbname=%s;charset=utf8mb4',
        $host,
        ($portaLimpa !== '' && ctype_digit($portaLimpa)) ? 'port=' . $portaLimpa . ';' : '',
        $banco
    );
}

function db_responder_indisponivel(): void
{
    if (!headers_sent()) {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code(503);
        header('Cache-Control: no-store');
    } else {
        exit;
    }
    if (!empty($GLOBALS['API_JSON'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['erro' => 'Serviço temporariamente indisponível.'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Serviço temporariamente indisponível</title>'
        . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}'
        . '.box{max-width:460px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;box-shadow:0 4px 16px rgba(15,23,42,.06)}'
        . 'h1{font-size:1.25rem;margin:0 0 10px}p{margin:0;color:#475569;line-height:1.5}</style></head>'
        . '<body><main class="box"><h1>Serviço temporariamente indisponível</h1>'
        . '<p>Não foi possível conectar ao banco de dados no momento. Aguarde alguns instantes e tente novamente.</p></main></body></html>';
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $driver = getenv('DB_DRIVER') ?: 'mysql';
    try {
        if ($driver === 'sqlite') {
            $pdo = new PDO('sqlite:' . (getenv('DB_SQLITE') ?: APP_ROOT . '/financeiro.sqlite'));
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        }

        $pdo = new PDO(
            db_mysql_dsn(),
            getenv('DB_USER') ?: 'financeiro',
            getenv('DB_PASS') ?: '',
            db_mysql_opcoes()
        );
        $pdo->exec("SET time_zone = '-03:00'");
    } catch (PDOException $e) {
        $pdo = null;
        error_log('[bd] Falha ao conectar ao banco de dados: ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        db_responder_indisponivel();
    }

    return $pdo;
}

function db_driver(): string
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME);
}

/** Expressao SQL "YYYY-MM" para uma coluna de data, portavel entre MySQL e SQLite (testes). */
function sql_mes(string $coluna): string
{
    return db_driver() === 'sqlite' ? "strftime('%Y-%m', $coluna)" : "DATE_FORMAT($coluna, '%Y-%m')";
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function q_val(string $sql, array $params = [])
{
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}

function q_insert(string $sql, array $params = []): int
{
    q($sql, $params);
    return (int) db()->lastInsertId();
}
