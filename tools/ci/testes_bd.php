<?php
declare(strict_types=1);

/**
 * Testes de endurecimento de sistema/bd.php (AD-3 / E01-REQ-08 e E01-REQ-09):
 * - driver sqlite em memoria (PRAGMA foreign_keys = ON, sem SET time_zone)
 * - opcoes de conexao mysql (PDO::ATTR_TIMEOUT => 2, ERRMODE_EXCEPTION, FETCH_ASSOC, DSN com DB_PORT opcional, SET time_zone = '-03:00')
 * - falha de conexao em CLI (registra em error_log e relanca PDOException sem saida HTML/JSON)
 * - falha de conexao em SAPI web via php -S (HTTP 503 JSON quando $API_JSON = true e HTTP 503 HTML na web, com Cache-Control: no-store e sem vazar DSN/credenciais)
 *
 * Uso: php tools/ci/testes_bd.php
 */

putenv('DB_DRIVER=sqlite');
putenv('DB_SQLITE=:memory:');

require __DIR__ . '/../../sistema/bootstrap.php';

$falhas = 0;
function ok(bool $cond, string $msg): void
{
    global $falhas;
    echo ($cond ? '  [ok] ' : '  [FALHA] ') . $msg . "\n";
    if (!$cond) {
        $falhas++;
    }
}

function obter_porta_livre(): int
{
    $sock = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    if (!$sock) {
        throw new RuntimeException('Nao foi possivel alocar porta local: ' . $errstr);
    }
    $nome = stream_socket_get_name($sock, false);
    fclose($sock);
    $partes = explode(':', (string) $nome);
    return (int) end($partes);
}

function cabecalho_valor(array $headers, string $nome): string
{
    $alvo = strtolower($nome) . ':';
    foreach ($headers as $linha) {
        if (stripos($linha, $alvo) === 0) {
            return trim(substr($linha, strlen($alvo)));
        }
    }
    return '';
}

function requisitar_http(string $url): array
{
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);
    $corpo = @file_get_contents($url, false, $ctx);
    $headers = isset($http_response_header) && is_array($http_response_header) ? $http_response_header : [];
    $status = 0;
    if (!empty($headers[0]) && preg_match('/\s(\d{3})\b/', $headers[0], $m)) {
        $status = (int) $m[1];
    }
    return [
        'status' => $status,
        'headers' => $headers,
        'body' => $corpo === false ? '' : $corpo,
    ];
}

echo "== SQLite em memoria (E01-REQ-08)\n";
$pdo = db();
ok($pdo instanceof PDO, 'db() retorna instancia PDO em SQLite');
ok($pdo === db(), 'db() reutiliza a mesma instancia em cache estatico');
ok(db_driver() === 'sqlite', 'db_driver() identifica sqlite');
ok((int) $pdo->query('PRAGMA foreign_keys')->fetchColumn() === 1, 'PRAGMA foreign_keys = ON ativo no SQLite');
ok($pdo->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION, 'ERRMODE_EXCEPTION ativo');
ok($pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE) === PDO::FETCH_ASSOC, 'FETCH_ASSOC ativo');

echo "== Opcoes e DSN MySQL/MariaDB (E01-REQ-08)\n";
$opcoes = db_mysql_opcoes();
ok(($opcoes[PDO::ATTR_TIMEOUT] ?? null) === 2, 'PDO::ATTR_TIMEOUT => 2 configurado nas opcoes de conexao MySQL');
ok(($opcoes[PDO::ATTR_ERRMODE] ?? null) === PDO::ERRMODE_EXCEPTION, 'PDO::ATTR_ERRMODE => ERRMODE_EXCEPTION nas opcoes MySQL');
ok(($opcoes[PDO::ATTR_DEFAULT_FETCH_MODE] ?? null) === PDO::FETCH_ASSOC, 'PDO::ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC nas opcoes MySQL');

putenv('DB_HOST=db-teste');
putenv('DB_NAME=fin_teste');
putenv('DB_PORT=');
ok(db_mysql_dsn() === 'mysql:host=db-teste;dbname=fin_teste;charset=utf8mb4', 'DSN MySQL padrao sem DB_PORT');
putenv('DB_PORT=3307');
ok(db_mysql_dsn() === 'mysql:host=db-teste;port=3307;dbname=fin_teste;charset=utf8mb4', 'DSN MySQL inclui port quando DB_PORT esta definido');
putenv('DB_PORT=invalida');
ok(db_mysql_dsn() === 'mysql:host=db-teste;dbname=fin_teste;charset=utf8mb4', 'DSN MySQL ignora DB_PORT nao numerico');
putenv('DB_PORT=');

$codigoBd = (string) file_get_contents(__DIR__ . '/../../sistema/bd.php');
ok(strpos($codigoBd, 'db_mysql_opcoes()') !== false && strpos($codigoBd, "SET time_zone = '-03:00'") !== false, 'bd.php passa db_mysql_opcoes() ao PDO e executa SET time_zone = \'-03:00\' no ramo MySQL');
$posSqliteReturn = strpos($codigoBd, "if (\$driver === 'sqlite')");
$posSetTz = strpos($codigoBd, "SET time_zone = '-03:00'");
ok($posSqliteReturn !== false && $posSetTz !== false && $posSetTz > $posSqliteReturn, 'SET time_zone fica restrito ao ramo MySQL apos o retorno do ramo SQLite');

echo "== Falha de conexao em CLI (E01-REQ-09)\n";
$tmpDir = sys_get_temp_dir() . '/fin_testes_bd_' . getmypid() . '_' . mt_rand(1000, 9999);
mkdir($tmpDir, 0700, true);
$logCli = $tmpDir . '/cli_error.log';
$scriptCli = $tmpDir . '/cli_falha.php';
$logWeb = $tmpDir . '/web_error.log';
$routerWeb = $tmpDir . '/router_web.php';
$bdPath = realpath(__DIR__ . '/../../sistema/bd.php');
$appRootPath = realpath(__DIR__ . '/../..');
$proc = null;
$pipes = [];

try {
file_put_contents($scriptCli, <<<PHP
<?php
declare(strict_types=1);
define('APP_ROOT', '{$appRootPath}');
putenv('DB_DRIVER=mysql');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=1');
putenv('DB_NAME=banco_segredo_cli');
putenv('DB_USER=usuario_segredo_cli');
putenv('DB_PASS=senha_segredo_cli');
require '{$bdPath}';
try {
    db();
    echo 'SEM_EXCECAO';
    exit(2);
} catch (PDOException \$e) {
    echo 'PDO_EXCEPTION_CAPTURADA';
    exit(0);
}
PHP
);

$cmdCli = sprintf(
    '%s -d display_errors=Off -d log_errors=On -d error_log=%s %s',
    escapeshellarg(PHP_BINARY),
    escapeshellarg($logCli),
    escapeshellarg($scriptCli)
);
$saidaCli = [];
$codigoCli = 1;
exec($cmdCli, $saidaCli, $codigoCli);
$stdoutCli = implode("\n", $saidaCli);
$conteudoLogCli = is_file($logCli) ? (string) file_get_contents($logCli) : '';

ok($codigoCli === 0 && $stdoutCli === 'PDO_EXCEPTION_CAPTURADA', 'CLI relanca PDOException sem emitir HTML nem JSON');
ok(strpos($conteudoLogCli, '[bd] Falha ao conectar ao banco de dados:') !== false, 'CLI registra detalhe tecnico em error_log');

echo "== Falha de conexao em SAPI web (API JSON e pagina HTML) (E01-REQ-09)\n";

file_put_contents($routerWeb, <<<PHP
<?php
declare(strict_types=1);
define('APP_ROOT', '{$appRootPath}');
putenv('DB_DRIVER=mysql');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=1');
putenv('DB_NAME=banco_secreto_web');
putenv('DB_USER=usuario_secreto_web');
putenv('DB_PASS=senha_secreta_web_999');
\$uri = \$_SERVER['REQUEST_URI'] ?? '/';
if (strpos(\$uri, '/api') === 0) {
    \$API_JSON = true;
    \$GLOBALS['API_JSON'] = true;
} else {
    unset(\$API_JSON, \$GLOBALS['API_JSON']);
}
require '{$bdPath}';
db();
echo 'NAO_DEVERIA_CHEGAR_AQUI';
PHP
);

$porta = obter_porta_livre();
$cmdWeb = sprintf(
    '%s -d display_errors=Off -d log_errors=On -d error_log=%s -S 127.0.0.1:%d %s',
    escapeshellarg(PHP_BINARY),
    escapeshellarg($logWeb),
    $porta,
    escapeshellarg($routerWeb)
);

$desc = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$proc = proc_open($cmdWeb, $desc, $pipes);
    ok(is_resource($proc), 'servidor embutido php -S iniciado para testar SAPI web');
    if (is_resource($proc)) {
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        // aguarda o servidor abrir a porta (ate 3s)
        $pronto = false;
        for ($i = 0; $i < 30; $i++) {
            $s = @fsockopen('127.0.0.1', $porta, $en, $es, 0.1);
            if ($s) {
                fclose($s);
                $pronto = true;
                break;
            }
            usleep(100000);
        }
        ok($pronto, 'servidor php -S aceitando conexoes em 127.0.0.1:' . $porta);

        if ($pronto) {
            $segredos = [
                'banco_secreto_web',
                'usuario_secreto_web',
                'senha_secreta_web_999',
                'mysql:host=',
                'PDOException',
                'Stack trace',
                'NAO_DEVERIA_CHEGAR_AQUI',
            ];

            // 1. Requisicao API JSON ($API_JSON = true)
            $rApi = requisitar_http("http://127.0.0.1:{$porta}/api");
            $ctApi = cabecalho_valor($rApi['headers'], 'Content-Type');
            $ccApi = cabecalho_valor($rApi['headers'], 'Cache-Control');
            $jsonApi = json_decode($rApi['body'], true);

            ok($rApi['status'] === 503, 'API JSON retorna HTTP 503 quando o banco falha (recebido: ' . $rApi['status'] . ')');
            ok(stripos($ctApi, 'application/json') !== false && stripos($ctApi, 'charset=utf-8') !== false, 'API JSON emite Content-Type: application/json; charset=utf-8');
            ok(stripos($ccApi, 'no-store') !== false, 'API JSON emite Cache-Control: no-store');
            ok(is_array($jsonApi) && !empty($jsonApi['erro']) && is_string($jsonApi['erro']), 'API JSON retorna payload {"erro":"..."} valido');

            $vazouApi = false;
            foreach ($segredos as $s) {
                if (stripos($rApi['body'], $s) !== false) {
                    $vazouApi = true;
                }
            }
            ok(!$vazouApi, 'API JSON 503 nao vaza DSN, credenciais nem stack trace');

            // 2. Requisicao Web HTML ($API_JSON ausente/falso)
            $rWeb = requisitar_http("http://127.0.0.1:{$porta}/web");
            $ctWeb = cabecalho_valor($rWeb['headers'], 'Content-Type');
            $ccWeb = cabecalho_valor($rWeb['headers'], 'Cache-Control');

            ok($rWeb['status'] === 503, 'Pagina web retorna HTTP 503 quando o banco falha (recebido: ' . $rWeb['status'] . ')');
            ok(stripos($ctWeb, 'text/html') !== false && stripos($ctWeb, 'charset=utf-8') !== false, 'Pagina web emite Content-Type: text/html; charset=utf-8');
            ok(stripos($ccWeb, 'no-store') !== false, 'Pagina web emite Cache-Control: no-store');
            ok(stripos($rWeb['body'], '<html lang="pt-BR">') !== false && stripos($rWeb['body'], 'indisponível') !== false, 'Pagina web 503 exibe mensagem amigavel em PT-BR');

            $vazouWeb = false;
            foreach ($segredos as $s) {
                if (stripos($rWeb['body'], $s) !== false) {
                    $vazouWeb = true;
                }
            }
            ok(!$vazouWeb, 'Pagina web 503 nao vaza DSN, credenciais nem stack trace');

            $conteudoLogWeb = is_file($logWeb) ? (string) file_get_contents($logWeb) : '';
            ok(substr_count($conteudoLogWeb, '[bd] Falha ao conectar ao banco de dados:') >= 2, 'SAPI web registra ambas as falhas de conexao em error_log');
        }
    }
} finally {
    if (is_resource($proc)) {
        proc_terminate($proc);
        if (isset($pipes[1]) && is_resource($pipes[1])) {
            fclose($pipes[1]);
        }
        if (isset($pipes[2]) && is_resource($pipes[2])) {
            fclose($pipes[2]);
        }
        proc_close($proc);
    }
    @unlink($logCli);
    @unlink($scriptCli);
    @unlink($logWeb);
    @unlink($routerWeb);
    @rmdir($tmpDir);
}

echo "\n" . ($falhas ? "$falhas FALHA(S)\n" : "TODOS OS TESTES PASSARAM\n");
exit($falhas ? 1 : 0);
