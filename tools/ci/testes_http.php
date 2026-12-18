<?php
declare(strict_types=1);

/**
 * Testes HTTP reais (via php -S + SQLite temporario) e testes comportamentais das correcoes de revisao.
 * Cobre: auth_check.php, logout.php, api_*.php, anexo.php, manifest.php, POST em telas CRUD e invariantes dos servicos.
 * Uso: php tools/ci/testes_http.php
 */

$tmpDir = sys_get_temp_dir() . '/fin_http_' . getmypid() . '_' . mt_rand(1000, 9999);
mkdir($tmpDir, 0700, true);
$dbFile = $tmpDir . '/teste.sqlite';
$uploadDir = $tmpDir . '/uploads';
mkdir($uploadDir, 0700, true);

putenv('DB_DRIVER=sqlite');
putenv('DB_SQLITE=' . $dbFile);
putenv('UPLOAD_DIR=' . $uploadDir);

require __DIR__ . '/../../sistema/bootstrap.php';
require __DIR__ . '/sqlite_schema.php';

$pdo = db();
$pdo->exec(schema_sqlite());
$pdo->exec("INSERT INTO usuarios (id, nome, email, senha_hash, papel, ativo, sistema_admin, cadastro, aprovacao) VALUES
    (1, 'Admin Teste', 'admin@teste.local', '" . password_hash('SenhaForte123!', PASSWORD_DEFAULT) . "', 'admin', 1, 1, 'admin', 'aprovado'),
    (2, 'Outro Usuario', 'outro@teste.local', '" . password_hash('SenhaForte123!', PASSWORD_DEFAULT) . "', 'padrao', 1, 0, 'admin', 'aprovado'),
    (3, 'Inativo Admin', 'inat@teste.local', '" . password_hash('SenhaForte123!', PASSWORD_DEFAULT) . "', 'leitor', 0, 0, 'admin', 'pendente')");
$pdo->exec("INSERT INTO perfis (id, usuario_id, nome) VALUES (1, 1, 'Principal'), (2, 2, 'Outro')");

$falhas = 0;
function ok(bool $cond, string $msg): void
{
    global $falhas;
    echo ($cond ? '  [ok] ' : '  [FALHA] ') . $msg . "\n";
    if (!$cond) {
        $falhas++;
    }
}
function lanca(callable $f, string $msg, string $trecho = ''): void
{
    try {
        $f();
        ok(false, $msg);
    } catch (InvalidArgumentException $e) {
        ok($trecho === '' || mb_stripos($e->getMessage(), $trecho) !== false, $msg . ' [' . $e->getMessage() . ']');
    }
}

// ------------------------------------------------------------------ 1. Testes unitarios das correcoes em servicos
echo "== Testes unitarios das correcoes em servicos (E05-REQ-09)\n";
$_SESSION = ['usuario_id' => 1, 'perfil_id' => 1];

$c1 = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (1, ?, ?, ?)', ['Banco A', 'corrente', 100.0]);
$car1 = q_insert('INSERT INTO cartoes (perfil_id, nome, limite, dia_fechamento, dia_vencimento) VALUES (1, ?, 1000, 10, 20)', ['Cartao A']);
$catD = q_insert('INSERT INTO categorias (perfil_id, nome, tipo) VALUES (1, ?, ?)', ['Alimentacao', 'despesa']);

// AjusteService
lanca(fn() => reajustar_saldo($c1, ''), 'reajustar_saldo rejeita valor vazio');
lanca(fn() => reajustar_saldo($c1, 'abc'), 'reajustar_saldo rejeita valor nao numerico');
lanca(fn() => ajustar_fatura($car1, '2026-12', 'abc'), 'ajustar_fatura rejeita valor nao numerico');
lanca(fn() => remover_reajustes_futuros_fatura($car1, '2026-13'), 'remover_reajustes_futuros_fatura rejeita $ym invalido');

// CadastroService
lanca(fn() => limite_entidade_exigir('usuarios', 'itens'), 'limite_entidade_exigir valida whitelist de tabela');
q_insert('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id, cartao_id) VALUES (1, ?, ?, 50, ?, 1, ?, ?)',
    ['despesa', 'Compra cartao', '2026-12-01', $c1, $car1]);
$saldos = saldos_por_conta();
ok(abs(($saldos[$c1] ?? 0.0) - 100.0) < 0.01, 'saldos_por_conta() ignora lancamentos com cartao_id IS NOT NULL');

// CartaoService
lanca(fn() => fatura_vencimento(['dia_vencimento' => 20], '2026-99'), 'fatura_vencimento rejeita $ym invalido');
lanca(fn() => fatura_fechamento(['dia_fechamento' => 10, 'dia_vencimento' => 20], 'invalido'), 'fatura_fechamento rejeita $ym invalido');
lanca(fn() => cartao_atualizar($car1, 'Cartao A', 1000, 0, 20, null), 'cartao_atualizar rejeita dia_fechamento fora de 1..31');

// LancamentoService
lanca(fn() => criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Teste', 'valor' => 10, 'data' => '2026-12-01', 'conta_id' => $c1, 'repeticao' => 'invalida']), 'criar_lancamento_ids rejeita repeticao desconhecida');
lanca(fn() => criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Teste', 'valor' => 10, 'data' => '2026-12-01', 'cartao_id' => $car1, 'fatura_mes' => '2026-99']), 'validar_lancamento rejeita fatura_mes invalido');
$descLonga = str_repeat('A', 170);
$idsParc = criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => $descLonga, 'valor' => 20, 'data' => '2026-12-01', 'conta_id' => $c1, 'repeticao' => 'parcelado', 'qtd' => 2, 'observacao' => '0', 'tags' => '0']);
$l0 = q_one('SELECT descricao, observacao, tags FROM lancamentos WHERE id = ?', [$idsParc[0]]);
ok($l0['observacao'] === '0' && $l0['tags'] === '0', 'LancamentoService preserva "0" em observacao e tags');
ok(mb_strlen($l0['descricao']) <= 160 && substr($l0['descricao'], -5) === '(1/2)', 'LancamentoService respeita 160 chars ao concatenar parcela');

// LoteService
lanca(fn() => lote_aplicar($idsParc, 'categoria', 'abc'), 'lote_aplicar("categoria", "abc") lanca InvalidArgumentException');
$idsMuitos = [];
for ($i = 0; $i < 420; $i++) {
    $idsMuitos[] = q_insert('INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id) VALUES (1, ?, ?, 1, ?, 0, ?)', ['despesa', 'Lote ' . $i, '2026-12-01', $c1]);
}
$nEf = lote_aplicar($idsMuitos, 'efetivar');
ok($nEf === 420, 'lote_aplicar efetiva > 400 IDs em chunks sem erro (' . $nEf . ')');
$nEx = lote_aplicar($idsMuitos, 'excluir');
ok($nEx === 420, 'lote_aplicar exclui > 400 IDs em chunks sem erro (' . $nEx . ')');

// ExtratoService
$ofxSgml = "<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKACCTFROM><BANKID>001<ACCTID>123</BANKACCTFROM><BANKTRANLIST>"
    . "<STMTTRN><TRNTYPE>DEBIT<DTPOSTED>20261201<TRNAMT>-1.234,56<FITID>FIT001<MEMO>Mercado"
    . "<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20261202<TRNAMT>500,00<FITID>FIT002<MEMO>Deposito"
    . "</BANKTRANLIST><LEDGERBAL><BALAMT>1.000,00</LEDGERBAL></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>";
$ofxRes = extrato_parse_ofx($ofxSgml);
ok(count($ofxRes['itens']) === 2 && abs($ofxRes['itens'][0]['valor'] + 1234.56) < 0.01 && $ofxRes['itens'][0]['fitid'] === 'FIT001', 'extrato_parse_ofx suporta OFX 1.x sem </STMTTRN>, FITID e valor BR');

// AnexoService
$arqVazio = $tmpDir . '/vazio.txt';
file_put_contents($arqVazio, '');
lanca(fn() => anexar_arquivo($idsParc[0], ['name' => 'vazio.txt', 'tmp_name' => $arqVazio, 'error' => UPLOAD_ERR_OK, 'size' => 0]), 'anexar_arquivo rejeita arquivo de 0 bytes');

// InflacaoService
ok(juro_real(10.0, -100.0) === 0.0, 'juro_real(-100%) protegido contra divisao por zero');

// ProjecaoService
$antesProj = (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE perfil_id = 1');
$proj = projetar(12, false, -500.0);
$depoisProj = (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE perfil_id = 1');
ok($antesProj === $depoisProj, 'projetar() nao escreve no banco durante leitura');

// PushService (86 chars base64url = 64 bytes != 65; 20 chars = 15 bytes != 16)
lanca(fn() => push_registrar(1, ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => str_repeat('A', 86), 'auth' => str_repeat('B', 20)]]), 'push_registrar valida tamanho decodificado base64url (65/16 bytes)');

// PermissaoService
$authInat = login_autenticar('inat@teste.local', 'SenhaForte123!');
ok(($authInat['motivo'] ?? '') === 'incorreto', 'login_autenticar com ativo=0 e cadastro=admin retorna incorreto');

// XlsxReaderService: celula t="s" sem <v> (sempre via Reflection) e resolucao ../ em workbook.xml.rels (quando ZipArchive disponivel)
$rmLinhas = new ReflectionMethod(XlsxReader::class, 'linhas');
$rmLinhas->setAccessible(true);
$xmlSheet = '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"/><c r="B1" t="s"><v>0</v></c></row></sheetData></worksheet>';
$linhasXlsx = $rmLinhas->invoke(null, $xmlSheet, ['Primeira']);
ok(isset($linhasXlsx[0]) && $linhasXlsx[0][0] === '' && $linhasXlsx[0][1] === 'Primeira', 'XlsxReader::linhas retorna "" para t="s" sem <v>');

if (class_exists('ZipArchive')) {
    $xlsxPath = $tmpDir . '/teste_rel.xlsx';
    $zip = new ZipArchive();
    $zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Dados" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="../xl/worksheets/sheet1.xml"/></Relationships>');
    $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Primeira</t></si></sst>');
    $zip->addFromString('xl/worksheets/sheet1.xml', $xmlSheet);
    $zip->close();
    $xlsxLido = XlsxReader::ler($xlsxPath);
    ok(isset($xlsxLido['Dados'][0]) && $xlsxLido['Dados'][0][0] === '' && $xlsxLido['Dados'][0][1] === 'Primeira', 'XlsxReader::ler resolve ../ e retorna "" para t="s" sem <v>');
}

// ------------------------------------------------------------------ 2. Testes HTTP reais via php -S
echo "== Testes HTTP reais (E05-REQ-10)\n";
$router = $tmpDir . '/router.php';
$sistemaDir = realpath(__DIR__ . '/../../sistema');
file_put_contents($router, <<<PHP
<?php
\$path = parse_url(\$_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
\$rel = preg_replace('#^/sistema/#', '/', \$path);
\$file = '{$sistemaDir}' . \$rel;
if (is_file(\$file) && pathinfo(\$file, PATHINFO_EXTENSION) === 'php') {
    \$_SERVER['SCRIPT_NAME'] = '/sistema' . \$rel;
    chdir(dirname(\$file));
    require \$file;
    exit;
}
http_response_code(404);
echo 'Not found';
PHP
);

$sock = @stream_socket_server('tcp://127.0.0.1:0', $en, $es);
$porta = 0;
if ($sock) {
    $partes = explode(':', (string) stream_socket_get_name($sock, false));
    $porta = (int) end($partes);
    fclose($sock);
}
ok($porta > 0, 'porta local alocada para servidor HTTP');

$proc = null;
$pipes = [];
$httpReq = function (string $metodo, string $caminho, array $post = [], string $cookie = '', array $headersExtras = []) use ($porta): array {
    $hdrs = $headersExtras;
    if ($cookie !== '') {
        $hdrs[] = 'Cookie: ' . $cookie;
    }
    $opts = ['method' => $metodo, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5];
    if ($metodo === 'POST') {
        $opts['content'] = http_build_query($post);
        $hdrs[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    if ($hdrs) {
        $opts['header'] = implode("\r\n", $hdrs) . "\r\n";
    }
    $ctx = stream_context_create(['http' => $opts]);
    $body = (string) @file_get_contents("http://127.0.0.1:{$porta}{$caminho}", false, $ctx);
    $rawHdrs = isset($http_response_header) && is_array($http_response_header) ? $http_response_header : [];
    $status = 0;
    $cookies = [];
    $location = '';
    foreach ($rawHdrs as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) {
            $status = (int) $m[1];
        }
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]+)/i', $h, $m)) {
            $cookies[trim($m[1])] = trim($m[2]);
        }
        if (preg_match('/^Location:\s*(.+)$/i', $h, $m)) {
            $location = trim($m[1]);
        }
    }
    return ['status' => $status, 'body' => $body, 'headers' => implode("\n", $rawHdrs), 'cookies' => $cookies, 'location' => $location];
};

try {
    $cmd = sprintf('%s -d display_errors=Off -S 127.0.0.1:%d %s', escapeshellarg(PHP_BINARY), $porta, escapeshellarg($router));
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (is_resource($proc)) {
        fclose($pipes[0]);
        $pronto = false;
        for ($i = 0; $i < 30; $i++) {
            $s = @fsockopen('127.0.0.1', $porta, $e1, $e2, 0.1);
            if ($s) { fclose($s); $pronto = true; break; }
            usleep(100000);
        }
        ok($pronto, 'servidor php -S pronto para testes HTTP');
        if ($pronto) {
            // 2.1 Sem sessao: API retorna 401 e tela redireciona para login.php
            $rApi = $httpReq('GET', '/sistema/api_notificacoes.php');
            ok($rApi['status'] === 401, 'api_notificacoes.php sem sessao retorna HTTP 401 (obtido ' . $rApi['status'] . ')');
            ok($httpReq('GET', '/sistema/api_projecao.php')['status'] === 401, 'api_projecao.php sem sessao retorna HTTP 401');
            ok($httpReq('GET', '/sistema/api_resgate_previa.php')['status'] === 401, 'api_resgate_previa.php sem sessao retorna HTTP 401');
            ok($httpReq('POST', '/sistema/api_cenario_perfil.php')['status'] === 401, 'api_cenario_perfil.php sem sessao retorna HTTP 401');
            ok($httpReq('POST', '/sistema/api_cenario_atualizar.php')['status'] === 401, 'api_cenario_atualizar.php sem sessao retorna HTTP 401');
            $rTela = $httpReq('GET', '/sistema/contas.php');
            ok($rTela['status'] === 302 && strpos($rTela['location'], 'login.php') !== false, 'contas.php sem sessao redireciona para login.php');

            // 2.2 manifest.php sem sessao
            $rMan = $httpReq('GET', '/sistema/manifest.php', [], '', ['Host: app-teste.local:8443', 'X-Forwarded-Proto: https']);
            $jMan = json_decode($rMan['body'], true);
            ok($rMan['status'] === 200 && is_array($jMan) && ($jMan['scope'] ?? '') === 'https://app-teste.local:8443/sistema/', 'manifest.php responde 200 com scope dinamico');

            // 2.3 Login via POST em login.php
            $jar = [];
            $atualizarJar = static function (array &$jar, array $novos): string {
                foreach ($novos as $k => $v) {
                    if ($v === 'deleted') {
                        unset($jar[$k]);
                    } else {
                        $jar[$k] = $v;
                    }
                }
                $pares = [];
                foreach ($jar as $k => $v) {
                    $pares[] = $k . '=' . $v;
                }
                return implode('; ', $pares);
            };
            $rLoginGet = $httpReq('GET', '/sistema/login.php');
            $cookieSess = $atualizarJar($jar, $rLoginGet['cookies']);
            preg_match('/name="csrf"\s+value="([^"]+)"/', $rLoginGet['body'], $mCsrf);
            $csrf = html_entity_decode($mCsrf[1] ?? '', ENT_QUOTES, 'UTF-8');
            ok($cookieSess !== '' && $csrf !== '', 'login.php fornece cookie de sessao e token CSRF');

            $rLoginPost = $httpReq('POST', '/sistema/login.php', ['csrf' => $csrf, 'email' => 'admin@teste.local', 'senha' => 'SenhaForte123!'], $cookieSess);
            $cookieSess = $atualizarJar($jar, $rLoginPost['cookies']);
            ok($rLoginPost['status'] === 302 && strpos($rLoginPost['location'], 'index.php') !== false, 'login.php autentica usuario valido e redireciona para index.php');

            // 2.4 API autenticada + CSRF
            $rNotif = $httpReq('GET', '/sistema/api_notificacoes.php', [], $cookieSess);
            $jNotif = json_decode($rNotif['body'], true);
            ok($rNotif['status'] === 200 && is_array($jNotif) && array_key_exists('nao_lidas', $jNotif), 'api_notificacoes.php autenticado retorna 200 JSON');

            $rNotifSemCsrf = $httpReq('POST', '/sistema/api_notificacoes.php', ['id' => '0'], $cookieSess);
            ok($rNotifSemCsrf['status'] === 419, 'api_notificacoes.php POST sem CSRF retorna 419');

            // Obter CSRF atualizado da sessao autenticada
            $rContasGet = $httpReq('GET', '/sistema/contas.php', [], $cookieSess);
            preg_match('/name="csrf"\s+value="([^"]+)"/', $rContasGet['body'], $mCsrfAuth);
            $csrfAuth = html_entity_decode($mCsrfAuth[1] ?? '', ENT_QUOTES, 'UTF-8');
            ok($rContasGet['status'] === 200 && $csrfAuth !== '', 'contas.php autenticado carrega com HTTP 200 e CSRF');
            ok(strpos($rContasGet['body'], 'id="btn-novidades"') !== false && strpos($rContasGet['body'], 'id="modal-novidades"') !== false
                && strpos($rContasGet['body'], 'v' . SISTEMA_VERSAO) !== false, 'rodapé das telas autenticadas tem o botão Novidades e a janela com a versão atual');

            $rNotifComCsrf = $httpReq('POST', '/sistema/api_notificacoes.php', ['id' => '0', 'csrf' => $csrfAuth], $cookieSess);
            ok($rNotifComCsrf['status'] === 200, 'api_notificacoes.php POST com CSRF retorna 200');

            // 2.4b Demais APIs (405 / 419 / 200)
            ok($httpReq('POST', '/sistema/api_projecao.php', ['csrf' => $csrfAuth], $cookieSess)['status'] === 405, 'api_projecao.php POST retorna 405');
            $rProjGet = $httpReq('GET', '/sistema/api_projecao.php?meses=6', [], $cookieSess);
            ok($rProjGet['status'] === 200 && is_array(json_decode($rProjGet['body'], true)), 'api_projecao.php GET autenticado retorna 200 JSON');

            ok($httpReq('POST', '/sistema/api_resgate_previa.php', ['csrf' => $csrfAuth], $cookieSess)['status'] === 405, 'api_resgate_previa.php POST retorna 405');
            $rResgGet = $httpReq('GET', '/sistema/api_resgate_previa.php?inv=99999&data=2026-12-06', [], $cookieSess);
            ok(in_array($rResgGet['status'], [200, 400, 404, 422], true) && is_array(json_decode($rResgGet['body'], true)), 'api_resgate_previa.php GET autenticado retorna JSON estruturado');

            ok($httpReq('GET', '/sistema/api_cenario_perfil.php', [], $cookieSess)['status'] === 405, 'api_cenario_perfil.php GET retorna 405');
            ok($httpReq('POST', '/sistema/api_cenario_perfil.php', ['tolerancia' => 'moderado'], $cookieSess)['status'] === 419, 'api_cenario_perfil.php POST sem CSRF retorna 419');
            ok($httpReq('POST', '/sistema/api_cenario_perfil.php', ['csrf' => $csrfAuth, 'dados' => json_encode(['tolerancia' => 'moderado', 'reserva_meses' => 6])], $cookieSess)['status'] === 200, 'api_cenario_perfil.php POST com CSRF retorna 200');

            ok($httpReq('GET', '/sistema/api_cenario_atualizar.php', [], $cookieSess)['status'] === 405, 'api_cenario_atualizar.php GET retorna 405');
            ok($httpReq('POST', '/sistema/api_cenario_atualizar.php', [], $cookieSess)['status'] === 419, 'api_cenario_atualizar.php POST sem CSRF retorna 419');

            // api_tema.php (preferencia de tema): 401 sem sessao, 405, 419 sem CSRF, 422 invalido, 200 valido
            ok($httpReq('POST', '/sistema/api_tema.php', ['tema' => 'escuro'])['status'] === 401, 'api_tema.php sem sessao retorna HTTP 401');
            ok($httpReq('PUT', '/sistema/api_tema.php', ['csrf' => $csrfAuth], $cookieSess)['status'] === 405, 'api_tema.php PUT retorna 405');
            ok($httpReq('POST', '/sistema/api_tema.php', ['tema' => 'escuro'], $cookieSess)['status'] === 419, 'api_tema.php POST sem CSRF retorna 419');
            ok($httpReq('POST', '/sistema/api_tema.php', ['csrf' => $csrfAuth, 'tema' => 'roxo'], $cookieSess)['status'] === 422, 'api_tema.php POST com valor invalido retorna 422');
            $rTema = $httpReq('POST', '/sistema/api_tema.php', ['csrf' => $csrfAuth, 'tema' => 'escuro'], $cookieSess);
            ok($rTema['status'] === 200 && (json_decode($rTema['body'], true)['tema'] ?? '') === 'escuro', 'api_tema.php POST valido retorna 200 e o tema gravado');
            $rTemaGet = $httpReq('GET', '/sistema/api_tema.php', [], $cookieSess);
            ok($rTemaGet['status'] === 200 && (json_decode($rTemaGet['body'], true)['tema'] ?? '') === 'escuro', 'api_tema.php GET devolve o tema salvo');
            $rPag = $httpReq('GET', '/sistema/contas.php', [], $cookieSess);
            ok(strpos($rPag['body'], 'data-tema-pref="escuro"') !== false && strpos($rPag['body'], 'data-tema-api="api_tema.php"') !== false, 'pagina autenticada renderiza data-tema-pref salvo e o seletor com a API');
            $rLogin = $httpReq('GET', '/sistema/login.php');
            ok(strpos($rLogin['body'], 'data-tema-api') === false && strpos($rLogin['body'], 'tema-publico') !== false, 'login.php tem o seletor compacto e nunca aponta para a API');

            // 2.5 POST em telas CRUD (contas, cartoes, categorias, lancamentos, fatura)
            $rContaPost = $httpReq('POST', '/sistema/contas.php', ['csrf' => $csrfAuth, 'acao' => 'salvar', 'nome' => 'Conta HTTP', 'tipo' => 'corrente', 'saldo_inicial' => '250,00'], $cookieSess);
            ok($rContaPost['status'] === 302, 'POST contas.php salvar redireciona apos gravar');
            ok((int) q_val('SELECT COUNT(*) FROM contas WHERE perfil_id = 1 AND nome = ?', ['Conta HTTP']) === 1, 'POST contas.php gravou conta no banco');

            $rCartaoPost = $httpReq('POST', '/sistema/cartoes.php', ['csrf' => $csrfAuth, 'acao' => 'salvar', 'nome' => 'Cartao HTTP', 'limite' => '3000', 'dia_fechamento' => '15', 'dia_vencimento' => '25'], $cookieSess);
            ok($rCartaoPost['status'] === 302 && (int) q_val('SELECT COUNT(*) FROM cartoes WHERE perfil_id = 1 AND nome = ?', ['Cartao HTTP']) === 1, 'POST cartoes.php gravou cartao no banco');

            $rCatPost = $httpReq('POST', '/sistema/categorias.php', ['csrf' => $csrfAuth, 'acao' => 'salvar', 'nome' => 'Categoria HTTP', 'tipo' => 'despesa', 'cor' => '#123456'], $cookieSess);
            ok($rCatPost['status'] === 302 && (int) q_val('SELECT COUNT(*) FROM categorias WHERE perfil_id = 1 AND nome = ?', ['Categoria HTTP']) === 1, 'POST categorias.php gravou categoria no banco');

            $rLancPost = $httpReq('POST', '/sistema/lancamentos.php', ['csrf' => $csrfAuth, 'acao' => 'salvar', 'tipo' => 'despesa', 'descricao' => 'Compra HTTP', 'valor' => '45,90', 'data' => '2026-12-06', 'conta_id' => (string) $c1, 'volta' => 'q=a+b&novo=1'], $cookieSess);
            ok($rLancPost['status'] === 302 && strpos($rLancPost['location'], 'q=a+b') !== false && strpos($rLancPost['location'], 'novo=1') === false, 'POST lancamentos.php preserva + e remove novo=1 em $volta');

            $rFatPost = $httpReq('POST', '/sistema/fatura.php', ['csrf' => $csrfAuth, 'acao' => 'pagar', 'cartao_id' => '99999', 'mes' => '2026-12', 'conta_id' => (string) $c1], $cookieSess);
            ok($rFatPost['status'] === 302 && strpos($rFatPost['location'], 'fatura.php') !== false, 'POST fatura.php rejeita cartao_id inexistente com redirect seguro');

            $rInvPost = $httpReq('POST', '/sistema/investimentos.php', ['csrf' => $csrfAuth, 'acao' => 'salvar', 'nome' => 'CDB HTTP', 'tipo' => 'renda_fixa', 'indexador' => 'cdi', 'percentual_cdi' => '100', 'tributacao' => 'ir_regressivo'], $cookieSess);
            ok($rInvPost['status'] === 302 && (int) q_val('SELECT COUNT(*) FROM investimentos WHERE perfil_id = 1 AND nome = ?', ['CDB HTTP']) === 1, 'POST investimentos.php gravou investimento no banco');

            $rUsuPost = $httpReq('POST', '/sistema/usuarios.php', ['csrf' => $csrfAuth, 'acao' => 'cad_config', 'modo' => 'aprovacao', 'limite_dia' => '10'], $cookieSess);
            ok($rUsuPost['status'] === 302 && strpos($rUsuPost['location'], 'usuarios.php') !== false, 'POST usuarios.php cad_config redireciona para usuarios.php');

            // 2.6 anexo.php HTTP (404 para inexistente e 200 para existente)
            $rAnexo404 = $httpReq('GET', '/sistema/anexo.php?id=99999', [], $cookieSess);
            ok($rAnexo404['status'] === 404, 'anexo.php para ID inexistente retorna 404');

            $tmpTxt = $tmpDir . '/comp.txt';
            file_put_contents($tmpTxt, 'comprovante-http');
            $anxId = anexar_arquivo($idsParc[0], ['name' => 'comp.txt', 'tmp_name' => $tmpTxt, 'error' => UPLOAD_ERR_OK, 'size' => strlen('comprovante-http')]);
            $rAnexo200 = $httpReq('GET', '/sistema/anexo.php?id=' . $anxId, [], $cookieSess);
            ok($rAnexo200['status'] === 200 && $rAnexo200['body'] === 'comprovante-http', 'anexo.php retorna 200 e conteudo exato do anexo');

            // 2.7 logout.php invalida sessao (exige POST + CSRF)
            $rLogout = $httpReq('POST', '/sistema/logout.php', ['csrf' => $csrfAuth], $cookieSess);
            ok($rLogout['status'] === 302 && strpos($rLogout['location'], 'login.php') !== false, 'logout.php POST com CSRF redireciona para login.php');
            $rPosLogout = $httpReq('GET', '/sistema/api_notificacoes.php', [], $cookieSess);
            ok($rPosLogout['status'] === 401, 'apos logout.php, sessao antiga recebe HTTP 401');
        }
    }
} finally {
    if (is_resource($proc)) {
        proc_terminate($proc);
        foreach ([1, 2] as $idx) {
            if (isset($pipes[$idx]) && is_resource($pipes[$idx])) {
                fclose($pipes[$idx]);
            }
        }
        proc_close($proc);
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmpDir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($tmpDir);
}

echo "\nResultado: " . ($falhas === 0 ? 'TUDO OK' : "$falhas FALHA(S)") . "\n";
exit($falhas > 0 ? 1 : 0);
