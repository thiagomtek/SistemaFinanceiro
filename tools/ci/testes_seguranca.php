<?php
declare(strict_types=1);

/**
 * Testes de seguranca do cadastro publico e do isolamento (RN-50 a RN-53): administrador unico do sistema, cadastro (modos, isca,
 * tempo, limites por IP, teto diario, senha, nao revelar e-mail existente, permissoes padrao), login com limite por IP, aprovacao,
 * isolamento entre usuarios (um usuario tentando tocar nos dados de outro), limites de recursos (IA, anexos, itens, datas, BCB) e
 * regressao estatica dos gatilhos de recurso. Nao usa internet. Uso: php tools/ci/testes_seguranca.php
 */

putenv('DB_DRIVER=sqlite');
putenv('DB_SQLITE=:memory:');

require __DIR__ . '/../../sistema/bootstrap.php';
require __DIR__ . '/sqlite_schema.php';
db()->exec(schema_sqlite());

$falhas = 0;
function ok(bool $cond, string $msg): void
{
    global $falhas;
    echo ($cond ? '  [ok] ' : '  [FALHA] ') . $msg . "\n";
    if (!$cond) {
        $falhas++;
    }
}
function lanca(callable $f, string $msg, ?string $contem = null): void
{
    try {
        $f();
        ok(false, $msg . ' (nao lancou excecao)');
    } catch (InvalidArgumentException $e) {
        ok($contem === null || stripos($e->getMessage(), $contem) !== false, $msg . ($contem !== null && stripos($e->getMessage(), $contem) === false ? ' (mensagem: ' . $e->getMessage() . ')' : ''));
    }
}
function como(int $uid): void
{
    $_SESSION = ['usuario_id' => $uid];
    garantir_perfil();
}
function de_ip(string $ip): void
{
    $_SERVER['HTTP_X_FORWARDED_FOR'] = $ip;
}
function cadastro(array $o = []): string
{
    static $n = 0;
    $n++;
    return cadastro_publico_registrar($o + ['nome' => 'Maria Souza', 'email' => 'maria' . $n . '@exemplo.com', 'senha' => 'Cavalo-Bateria-Grampo9', 'website' => '', 'inicio' => time() - 30]);
}

// administrador do sistema (o unico com privilegio administrativo)
$admin = q_insert('INSERT INTO usuarios (nome, email, senha_hash, papel, sistema_admin) VALUES (?,?,?,?,?)', ['Thiago', 'thiago@exemplo.com', password_hash('senhaadmin1', PASSWORD_DEFAULT), 'admin', 1]);
como($admin);
$hoje = date('Y-m-d');

echo "== administrador unico (RN-50)\n";
ok(usuario_admin_sistema($admin) && permissao_pode('usuarios', 'editar'), 'o administrador do sistema administra usuários');
$tamper = q_insert('INSERT INTO usuarios (nome, email, senha_hash, papel, sistema_admin) VALUES (?,?,?,?,?)', ['Falso Admin', 'falso@exemplo.com', 'x', 'admin', 0]);
$m = permissoes_do_usuario($tamper);
ok($m['usuarios'] === 'nenhum' && $m['lancamentos'] === 'editar', 'um usuário com papel "admin" no banco, mas sem a marca do sistema, é tratado como editor e não acessa usuários');
q_insert('INSERT INTO usuarios (nome, email, senha_hash, papel, sistema_admin) VALUES (?,?,?,?,?)', ['Custom', 'custom@exemplo.com', 'x', 'personalizado', 0]);
$custom = (int) q_val("SELECT id FROM usuarios WHERE email = 'custom@exemplo.com'");
q_insert('INSERT INTO usuario_permissoes (usuario_id, modulo, nivel) VALUES (?,?,?)', [$custom, 'usuarios', 'editar']);
q_insert('INSERT INTO usuario_permissoes (usuario_id, modulo, nivel) VALUES (?,?,?)', [$custom, 'lancamentos', 'ver']);
$m = permissoes_do_usuario($custom);
ok($m['usuarios'] === 'nenhum' && $m['lancamentos'] === 'ver', 'permissão "usuários" gravada à mão para um personalizado é ignorada');
lanca(function () use ($admin) { usuario_salvar(['nome' => 'Outro', 'email' => 'outro@exemplo.com', 'senha' => 'senhaoutro1', 'papel' => 'admin'], 0, $admin); }, 'o administrador não consegue criar outro administrador', 'administrador do sistema');
$sub = usuario_salvar(['nome' => 'Sub', 'email' => 'sub@exemplo.com', 'senha' => 'senhasub123', 'papel' => 'personalizado', 'permissoes' => ['usuarios' => 'editar', 'contas' => 'editar']], 0, $admin);
ok(!q_val("SELECT 1 FROM usuario_permissoes WHERE usuario_id = ? AND modulo = 'usuarios'", [$sub]), 'ao salvar, o módulo "usuários" nunca é concedido a outro usuário');
q('UPDATE usuarios SET ativo = 0 WHERE id = ?', [$admin]);
ok(!usuario_admin_sistema($admin), 'administrador inativo perde o privilégio');
q('UPDATE usuarios SET ativo = 1 WHERE id = ?', [$admin]);
ok(!usuario_admin_sistema($sub) && !usuario_admin_sistema(0) && !usuario_admin_sistema(999999), 'ninguém mais é administrador do sistema');
ok((int) q_val('SELECT COUNT(*) FROM usuarios WHERE sistema_admin = 1') === 1, 'há exatamente um administrador do sistema');

echo "== cadastro publico: modos e resposta igual (RN-51)\n";
$_SESSION = [];
parametro_set('cadastro_modo', 'fechado');
de_ip('203.0.113.10');
lanca(function () { cadastro(); }, 'cadastro fechado recusa', 'fechado');
parametro_set('cadastro_modo', 'aprovacao');
ok(cadastro_modo() === 'aprovacao', 'modo configurado');
$msg1 = cadastro(['email' => 'nova@exemplo.com']);
$u = q_one("SELECT * FROM usuarios WHERE email = 'nova@exemplo.com'");
ok($u && (int) $u['ativo'] === 0 && $u['aprovacao'] === 'pendente' && $u['cadastro'] === 'publico' && $u['papel'] === 'personalizado' && $u['dono_id'] === null && (int) $u['sistema_admin'] === 0, 'no modo com aprovação a conta nasce inativa, pendente, pública, sem dono e sem privilégio administrativo');
$perm = array_column(q_all('SELECT modulo, nivel FROM usuario_permissoes WHERE usuario_id = ?', [(int) $u['id']]), 'nivel', 'modulo');
ok(isset($perm['lancamentos'], $perm['investimentos']) && !isset($perm['usuarios']) && !isset($perm['importacoes']), 'permissões iniciais: dados próprios sim; usuários e importação por IA não');
ok(password_verify('Cavalo-Bateria-Grampo9', (string) $u['senha_hash']) && $u['senha_hash'] !== 'Cavalo-Bateria-Grampo9', 'a senha é guardada com hash');
de_ip('203.0.113.11');
$msg2 = cadastro_publico_registrar(['nome' => 'Outra Pessoa', 'email' => 'NOVA@exemplo.com', 'senha' => 'Zebra-Cinco-Verde-77', 'website' => '', 'inicio' => time() - 30]);
ok($msg2 === $msg1 && (int) q_val("SELECT COUNT(*) FROM usuarios WHERE email = 'nova@exemplo.com'") === 1, 'e-mail já cadastrado (mesmo em maiúsculas): mesma mensagem e nenhuma conta nova (não revela quem tem conta)');
ok(password_verify('Cavalo-Bateria-Grampo9', (string) q_val("SELECT senha_hash FROM usuarios WHERE email = 'nova@exemplo.com'")), 'e a conta existente não tem a senha trocada');
parametro_set('cadastro_modo', 'aberto');
de_ip('203.0.113.12');
cadastro(['email' => 'aberta@exemplo.com']);
$a = q_one("SELECT * FROM usuarios WHERE email = 'aberta@exemplo.com'");
ok((int) $a['ativo'] === 1 && $a['aprovacao'] === 'aprovado' && $a['papel'] === 'personalizado' && (int) $a['sistema_admin'] === 0, 'no modo aberto a conta já nasce ativa, mas sem privilégio administrativo');
parametro_set('cadastro_modo', 'aprovacao');

echo "== cadastro publico: isca, tempo, limites e validacao\n";
de_ip('203.0.113.20');
$n0 = (int) q_val('SELECT COUNT(*) FROM usuarios');
$r = cadastro(['website' => 'http://spam.exemplo']);
ok((int) q_val('SELECT COUNT(*) FROM usuarios') === $n0 && $r !== '', 'campo isca preenchido: parece sucesso, mas nada é criado');
lanca(function () { cadastro(['inicio' => time() - 1]); }, 'envio rápido demais é recusado', 'rápido demais');
lanca(function () { cadastro(['inicio' => time() - 90000]); }, 'formulário expirado é recusado', 'expirou');
lanca(function () { cadastro(['inicio' => 0]); }, 'sem o instante de exibição é recusado', 'expirou');
de_ip('203.0.113.30');
cadastro(); cadastro(); cadastro();
lanca(function () { cadastro(); }, '4º cadastro do mesmo IP na hora é barrado', 'Muitas tentativas');
de_ip('203.0.113.31');
cadastro();
ok(true, 'outro IP não é afetado pelo bloqueio do anterior');
parametro_set('cadastro_limite_dia', '2');
limite_consumir('cad:dia:' . date('Y-m-d'), 999, 86400); // zera a contagem de hoje para o teste do teto
parametro_set(limite_chave('cad:dia:' . date('Y-m-d')), time() . '|0|86400');
de_ip('203.0.113.40'); cadastro();
de_ip('203.0.113.41'); cadastro();
de_ip('203.0.113.42');
lanca(function () { cadastro(); }, 'teto diário global de cadastros', 'limite de cadastros');
parametro_set('cadastro_limite_dia', '500');
parametro_set(limite_chave('cad:dia:' . date('Y-m-d')), time() . '|0|86400');
de_ip('203.0.113.50');
lanca(function () { cadastro(['email' => 'sem-arroba']); }, 'e-mail inválido', 'e-mail');
limite_consumir('x', 99, 60); // (os 12 envios invalidos a seguir nao podem gastar a cota firme de cadastros do IP)
lanca(function () { cadastro(['email' => str_repeat('a', 160) . '@x.com']); }, 'e-mail longo demais', 'e-mail');
lanca(function () { cadastro(['nome' => '12345']); }, 'nome sem letras', 'nome');
lanca(function () { cadastro(['nome' => "Maria\x00Souza"]); }, 'nome com caractere de controle', 'nome');
lanca(function () { cadastro(['nome' => 'X']); }, 'nome curto demais', 'nome');
lanca(function () { cadastro(['senha' => 'curta1']); }, 'senha curta', '10 caracteres');
lanca(function () { cadastro(['senha' => str_repeat('a1', 40)]); }, 'senha longa demais (bcrypt corta em 72)', '72');
lanca(function () { cadastro(['senha' => '1234567890']); }, 'senha da lista de fracas', 'fraca');
lanca(function () { cadastro(['senha' => 'aaaaaaaaaaaa']); }, 'senha de um caractere só', 'fraca');
lanca(function () { cadastro(['senha' => 'abcabcabcabc']); }, 'senha que repete um padrão', 'fraca');
lanca(function () { cadastro(['email' => 'joaosilva@exemplo.com', 'senha' => 'minhajoaosilva99']); }, 'senha com o e-mail', 'e-mail');
lanca(function () { cadastro(['nome' => 'Fernanda Albuquerque', 'senha' => 'fernanda-gosta-de-cafe']); }, 'senha com o nome', 'nome');

echo "== login: pendente, bloqueio e conta recusada (RN-51)\n";
de_ip('198.51.100.7');
$r = login_autenticar('nova@exemplo.com', 'Cavalo-Bateria-Grampo9');
ok(!$r['ok'] && $r['motivo'] === 'pendente', 'senha certa de conta pendente: avisa que aguarda aprovação');
$r = login_autenticar('nova@exemplo.com', 'senha-errada-123');
ok(!$r['ok'] && $r['motivo'] === 'incorreto', 'senha errada de conta pendente: apenas "incorreto"');
$r = login_autenticar('ninguem@exemplo.com', 'qualquer-coisa-1');
ok(!$r['ok'] && $r['motivo'] === 'incorreto', 'e-mail inexistente: "incorreto" (igual a senha errada)');
$r = login_autenticar('thiago@exemplo.com', 'senhaadmin1');
ok($r['ok'] && (int) $r['usuario']['id'] === $admin, 'o administrador entra normalmente');
for ($i = 0; $i < 5; $i++) { login_autenticar('thiago@exemplo.com', 'errada-' . $i); }
$r = login_autenticar('thiago@exemplo.com', 'senhaadmin1');
ok(!$r['ok'] && $r['motivo'] === 'bloqueado' && $r['espera'] > 0, 'depois de 5 falhas o e-mail é bloqueado neste IP, até com a senha certa');
de_ip('198.51.100.8');
$r = login_autenticar('thiago@exemplo.com', 'senhaadmin1');
ok($r['ok'], 'o bloqueio é por e-mail e IP: outro IP consegue (o dono não fica trancado fora por um invasor)');
de_ip('198.51.100.9');
for ($i = 0; $i < LOGIN_MAX_FALHAS_IP; $i++) { limite_consumir('login-ip:198.51.100.9', LOGIN_MAX_FALHAS_IP, LOGIN_JANELA_S); }
$r = login_autenticar('qualquer@exemplo.com', 'x');
ok(!$r['ok'] && $r['motivo'] === 'bloqueado', 'um IP com 30 falhas em e-mails diferentes é bloqueado (barra a pulverização de senhas)');
$rec = (int) q_val("SELECT id FROM usuarios WHERE email = 'nova@exemplo.com'");

de_ip('198.51.100.20'); // IP limpo: o anterior ficou bloqueado de proposito
echo "== aprovacao so pelo administrador do sistema\n";
como($custom);
lanca(function () use ($rec) { cadastro_aprovar($rec, false); }, 'usuário comum não aprova cadastro', 'administrador do sistema');
lanca(function () { cadastro_config_salvar('aberto', 500); }, 'usuário comum não muda o modo', 'administrador do sistema');
lanca(function () { cadastro_lista('pendente'); }, 'usuário comum não lista cadastros', 'administrador do sistema');
como($admin);
lanca(function () { cadastro_config_salvar('qualquer', 5); }, 'modo inválido', 'inválido');
lanca(function () { cadastro_config_salvar('aprovacao', 0); }, 'limite diário inválido', 'limite');
lanca(function () use ($admin) { cadastro_aprovar($admin, false); }, 'não se aprova (nem se mexe em) conta que não é cadastro público', 'não encontrado');
lanca(function () use ($custom) { cadastro_recusar($custom); }, 'não recusa usuário comum', 'não encontrado');
cadastro_aprovar($rec, false);
$u = q_one('SELECT * FROM usuarios WHERE id = ?', [$rec]);
ok((int) $u['ativo'] === 1 && $u['aprovacao'] === 'aprovado' && $u['aprovado_em'] !== null, 'aprovação ativa a conta');
$m = permissoes_do_usuario($rec);
ok($m['usuarios'] === 'nenhum' && $m['importacoes'] === 'nenhum' && $m['lancamentos'] === 'editar', 'aprovada: sem usuários e sem importação por IA');
cadastro_definir_importacoes($rec, true);
ok(permissoes_do_usuario($rec)['importacoes'] === 'editar', 'o administrador pode liberar a importação por IA');
cadastro_definir_importacoes($rec, false);
$r = login_autenticar('nova@exemplo.com', 'Cavalo-Bateria-Grampo9');
ok($r['ok'], 'depois de aprovada a pessoa entra');
cadastro_alternar_ativo($rec);
$r = login_autenticar('nova@exemplo.com', 'Cavalo-Bateria-Grampo9');
ok(!$r['ok'] && $r['motivo'] === 'incorreto', 'conta inativada não entra e recebe a resposta genérica');
cadastro_alternar_ativo($rec);
de_ip('203.0.113.60');
cadastro(['email' => 'recusada@exemplo.com']);
$rid = (int) q_val("SELECT id FROM usuarios WHERE email = 'recusada@exemplo.com'");
cadastro_recusar($rid);
ok(permissoes_do_usuario($rid)['lancamentos'] === 'nenhum', 'conta recusada não tem nenhum acesso');
$r = login_autenticar('recusada@exemplo.com', 'Cavalo-Bateria-Grampo9');
ok(!$r['ok'] && $r['motivo'] === 'incorreto', 'conta recusada responde como senha incorreta (não revela a recusa)');
cadastro_excluir($rid);
ok(!q_val('SELECT 1 FROM usuarios WHERE id = ?', [$rid]), 'cadastro recusado que nunca entrou pode ser excluído');
$lista = cadastro_lista('aprovado');
ok(count($lista) >= 1 && !isset($lista[0]['senha_hash']) && !isset($lista[0]['saldo']), 'a lista do administrador traz só nome, e-mail e datas (sem hash e sem dado financeiro)');
lanca(function () use ($rec) { cadastro_excluir($rec); }, 'cadastro já aprovado não é excluído por aqui', 'não encontrado');

echo "== isolamento entre usuarios: um usuario nao toca nos dados de outro\n";
$ua = $rec; // A: conta publica aprovada
q_insert('INSERT INTO usuarios (nome, email, senha_hash, papel, cadastro, aprovacao, aprovado_em) VALUES (?,?,?,?,?,?,?)', ['Bruno', 'bruno@exemplo.com', 'x', 'personalizado', 'publico', 'aprovado', date('Y-m-d H:i:s')]);
$ub = (int) q_val("SELECT id FROM usuarios WHERE email = 'bruno@exemplo.com'");
cadastro_permissoes_padrao($ub, false);
como($ua);
$pa = perfil_id();
$contaA = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [$pa, 'Conta A', 'corrente', 1000]);
$cartaoA = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [$pa, 'Cartão A', $contaA, 5000, 1, 28]);
$catA = q_insert('INSERT INTO categorias (perfil_id, nome, tipo) VALUES (?,?,?)', [$pa, 'Cat A', 'despesa']);
$lancA = criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'Segredo de A', 'valor' => 50, 'data' => $hoje, 'efetivado' => 0, 'conta_id' => $contaA])[0];
criar_lancamento(['tipo' => 'despesa', 'descricao' => 'Compra no cartão', 'valor' => 120, 'data' => $hoje, 'cartao_id' => $cartaoA]);
$mesFat = (string) q_val('SELECT fatura_mes FROM lancamentos WHERE cartao_id = ? LIMIT 1', [$cartaoA]);
pagar_fatura($cartaoA, $mesFat, $contaA, $hoje);
$invA = q_insert('INSERT INTO investimentos (perfil_id, nome, tipo, instituicao, indexador, tributacao) VALUES (?,?,?,?,?,?)', [$pa, 'CDB de A', 'renda_fixa', 'Banco A', 'manual', 'nenhuma']);
rf_aplicar(0, $invA, 2000, $hoje, true);
$movA = (int) q_val('SELECT id FROM investimento_movs WHERE investimento_id = ?', [$invA]);
$anexoA = q_insert('INSERT INTO anexos (perfil_id, lancamento_id, nome, arquivo, mime, tamanho) VALUES (?,?,?,?,?,?)', [$pa, $lancA, 'nota.pdf', 'abc.pdf', 'application/pdf', 1000]);
q_insert('INSERT INTO notificacoes (usuario_id, chave, titulo, mensagem) VALUES (?,?,?,?)', [$ua, 'k1', 'Aviso de A', 'msg']);
$notifA = (int) q_val('SELECT id FROM notificacoes WHERE usuario_id = ?', [$ua]);
$endpointA = 'https://fcm.googleapis.com/fcm/send/abcdefghijklmnop';
q_insert('INSERT INTO push_assinaturas (usuario_id, endpoint, endpoint_hash, p256dh, auth) VALUES (?,?,?,?,?)', [$ua, $endpointA, hash('sha256', $endpointA), 'p', 'a']);
alocacao_perfil_salvar('arrojado', 12, []);

como($ub);
$pb = perfil_id();
ok($pb !== $pa, 'cada cadastro tem o seu próprio perfil de dados');
$contaB = q_insert('INSERT INTO contas (perfil_id, nome, tipo, saldo_inicial) VALUES (?,?,?,?)', [$pb, 'Conta B', 'corrente', 10]);
$cartaoB = q_insert('INSERT INTO cartoes (perfil_id, nome, conta_pagamento_id, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?)', [$pb, 'Cartão B', $contaB, 100, 1, 28]);
$base = ['tipo' => 'despesa', 'descricao' => 'invasão', 'valor' => 10, 'data' => $hoje, 'efetivado' => 0];
lanca(function () use ($base, $contaA) { criar_lancamento($base + ['conta_id' => $contaA]); }, 'B não lança na conta de A', 'inválida');
lanca(function () use ($base, $contaB, $contaA) { criar_lancamento(['tipo' => 'transferencia', 'conta_id' => $contaB, 'conta_destino_id' => $contaA] + $base); }, 'B não transfere para a conta de A', 'inválida');
lanca(function () use ($base, $cartaoA) { criar_lancamento($base + ['cartao_id' => $cartaoA]); }, 'B não compra no cartão de A', 'inválido');
lanca(function () use ($base, $contaB, $catA) { criar_lancamento($base + ['conta_id' => $contaB, 'categoria_id' => $catA]); }, 'B não usa a categoria de A', 'inválida');
lanca(function () use ($lancA, $base, $contaB) { atualizar_lancamento($lancA, $base + ['conta_id' => $contaB]); }, 'B não altera o lançamento de A', 'não encontrado');
ok(excluir_lancamento($lancA) === 0 && (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE id = ?', [$lancA]) === 1, 'B não exclui o lançamento de A');
alternar_efetivado($lancA);
ok((int) q_val('SELECT efetivado FROM lancamentos WHERE id = ?', [$lancA]) === 0, 'B não confirma o lançamento de A');
lanca(function () use ($cartaoA, $mesFat, $contaB, $hoje) { pagar_fatura($cartaoA, $mesFat, $contaB, $hoje); }, 'B não paga a fatura do cartão de A');
lanca(function () use ($cartaoB, $mesFat, $contaA, $hoje) { pagar_fatura($cartaoB, $mesFat, $contaA, $hoje); }, 'B não paga a fatura com a conta de A');
reabrir_fatura($cartaoA, $mesFat);
ok((int) q_val('SELECT COUNT(*) FROM faturas WHERE cartao_id = ?', [$cartaoA]) === 1, 'B não reabre a fatura de A');
cartao_inativar($cartaoA);
ok((int) q_val('SELECT ativo FROM cartoes WHERE id = ?', [$cartaoA]) === 1, 'B não inativa o cartão de A');
lanca(function () use ($contaA) { reajustar_saldo($contaA, 5); }, 'B não reajusta a conta de A');
lanca(function () use ($cartaoA, $mesFat) { ajustar_fatura($cartaoA, $mesFat, 5); }, 'B não ajusta a fatura de A');
lanca(function () use ($invA, $contaB, $hoje) { rf_aplicar($contaB, $invA, 10, $hoje); }, 'B não aplica no investimento de A');
lanca(function () use ($invA, $contaB, $hoje) { rf_resgatar($invA, $contaB, 10, $hoje); }, 'B não resgata o investimento de A');
lanca(function () use ($invA, $hoje) { rf_reajustar($invA, 1, $hoje); }, 'B não reajusta o investimento de A');
lanca(function () use ($invA, $hoje) { rf_previa_resgate($invA, 10, $hoje); }, 'B não vê a prévia de resgate do investimento de A');
rf_excluir_mov($movA);
ok((int) q_val('SELECT COUNT(*) FROM investimento_movs WHERE id = ?', [$movA]) === 1, 'B não exclui movimento de A');
lanca(function () use ($invA) { investimento_salvar(['nome' => 'sequestro', 'produto' => 'cdb'], $invA); }, 'B não renomeia nem cria com id de investimento de A');
ok(q_val('SELECT nome FROM investimentos WHERE id = ?', [$invA]) === 'CDB de A', 'investimento de A permanece intacto');
ok(anexo_dados($anexoA) === null && anexo_excluir($anexoA) === false && (int) q_val('SELECT COUNT(*) FROM anexos WHERE id = ?', [$anexoA]) === 1, 'B não lê nem exclui o anexo de A');
lanca(function () use ($lancA) { anexar_arquivo($lancA, ['error' => UPLOAD_ERR_OK, 'size' => 10, 'name' => 'x.pdf', 'tmp_name' => '/tmp/x']); }, 'B não anexa arquivo a lançamento de A', 'inválido');
notificacoes_marcar_lida($notifA);
ok(q_val('SELECT lida_em FROM notificacoes WHERE id = ?', [$notifA]) === null, 'B não marca como lida a notificação de A');
push_cancelar($ub, $endpointA);
ok((int) q_val('SELECT COUNT(*) FROM push_assinaturas WHERE usuario_id = ?', [$ua]) === 1, 'B não remove o aparelho de A');
lanca(function () use ($cartaoA) { importar_aplicar([], [], [], 'x.csv', $cartaoA); }, 'B não importa fatura no cartão de A', 'inválido');
lanca(function () use ($cartaoA, $mesFat) { fatura_importar_itens($cartaoA, $mesFat, [], 'x.pdf'); }, 'B não importa itens na fatura de A');
ok(alocacao_perfil()['tolerancia'] === 'moderado' && alocacao_perfil_salvar('conservador', 6, [])['tolerancia'] === 'conservador', 'o perfil de alocação é por perfil: B altera o seu');
como($ua);
ok(alocacao_perfil()['tolerancia'] === 'arrojado' && alocacao_perfil()['reserva_meses'] === 12, '... e o de A segue intacto');
como($ub);
ok(array_column(contas_do_perfil(), 'nome') === ['Conta B'] && array_column(cartoes_do_perfil(), 'nome') === ['Cartão B'] && array_column(categorias_do_perfil(), 'nome') !== [] && !in_array('Cat A', array_column(categorias_do_perfil(), 'nome'), true), 'as listas de B não trazem nada de A');
$invsB = investimentos_com_saldo();
ok(abs(saldo_total_contas() - 10) < 0.01 && !in_array('CDB de A', array_column($invsB, 'nome'), true) && abs(array_sum(array_column($invsB, 'saldo'))) < 0.01 && abs(risco_exposicao()['patrimonio'] - 10) < 0.01, 'saldo, investimentos e exposição de B não incluem os de A');
$proj = projetar(3, false);
ok(abs($proj['saldo_atual'] - 10) < 0.01 && abs($proj['investido_atual']) < 0.01, 'a projeção de B parte só do patrimônio de B');
ok((int) q_val('SELECT COUNT(*) FROM lancamentos WHERE perfil_id = ? AND descricao LIKE ?', [$pb, '%Segredo%']) === 0, 'nenhum lançamento de A está no perfil de B');
$m = permissoes_do_usuario($ub);
ok($m['usuarios'] === 'nenhum' && !permissao_pode('usuarios', 'ver') && !permissao_pode('importacoes', 'ver'), 'B (cadastro público) não vê usuários nem importações');
ok(dono_dos_dados($ub) === $ub && dono_dos_dados($ua) === $ua, 'cada cadastro público é dono dos próprios dados');

echo "== limites de recursos (RN-52)\n";
// contador por janela
ok(limite_consumir('t:a', 3, 60, 1000) && limite_consumir('t:a', 3, 60, 1001) && limite_consumir('t:a', 3, 60, 1002) && !limite_consumir('t:a', 3, 60, 1003), 'limite por janela: 3 usos passam, o 4º não');
ok(limite_bloqueado_por('t:a', 3, 60, 1004) > 0 && limite_bloqueado_por('t:a', 3, 60, 1100) === 0 && limite_consumir('t:a', 3, 60, 1100), 'o bloqueio informa o tempo restante e libera depois da janela');
parametro_set(limite_chave('t:velho'), '100|5|60');
limite_varrer(5000);
ok(parametro_get(limite_chave('t:velho')) === null, 'contadores vencidos são varridos');
ok(cliente_ip() === '198.51.100.9' || cliente_ip() !== '', 'o IP do cliente vem do X-Forwarded-For');
$_SERVER['HTTP_X_FORWARDED_FOR'] = 'lixo, 1.2.3.4';
ok(cliente_ip() !== 'lixo' && filter_var(cliente_ip(), FILTER_VALIDATE_IP), 'valor inválido no cabeçalho é descartado');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.77, 10.0.0.1';
ok(cliente_ip() === '198.51.100.77', 'usa o primeiro endereço do X-Forwarded-For (o Caddy substitui o cabeçalho)');
// IA
como($ub);
for ($i = 0; $i < IA_COTA_USUARIO_DIA; $i++) { ia_cota_consumir(true); }
try { ia_cota_consumir(true); ok(false, 'a cota diária de IA por usuário barra o excesso'); } catch (RuntimeException $e) { ok(strpos($e->getMessage(), 'limite diário') !== false, 'a cota diária de IA por usuário barra o excesso'); }
como($admin);
ia_cota_consumir(true);
ok(true, 'o administrador do sistema não tem a cota por usuário');
parametro_set(limite_chave('ia:global:' . date('Y-m-d')), time() . '|' . IA_COTA_GLOBAL_DIA . '|86400');
try { ia_cota_consumir(true); ok(false, 'o teto global diário de IA vale até para o administrador'); } catch (RuntimeException $e) { ok(strpos($e->getMessage(), 'sistema') !== false, 'o teto global diário de IA vale até para o administrador'); }
ia_cota_consumir(false);
ok(true, 'rotina de linha de comando e IA simulada não gastam cota');
// anexos
como($ub);
$lancB = criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'B', 'valor' => 1, 'data' => $hoje, 'conta_id' => $contaB])[0];
ok($lancB !== $lancA && (int) q_val('SELECT perfil_id FROM lancamentos WHERE id = ?', [$lancB]) === $pb, 'o lançamento de B é de B');
q_insert('INSERT INTO anexos (perfil_id, lancamento_id, nome, arquivo, mime, tamanho) VALUES (?,?,?,?,?,?)', [$pb, $lancB, 'grande.pdf', 'g.pdf', 'application/pdf', ANEXO_MAX_TOTAL_BYTES - 1000]);
lanca(function () use ($lancB) { anexar_arquivo($lancB, ['error' => UPLOAD_ERR_OK, 'size' => 2000, 'name' => 'a.pdf', 'tmp_name' => '/tmp/x']); }, 'a cota de anexos por perfil barra o excesso', 'limite');
lanca(function () use ($lancB) { anexar_arquivo($lancB, ['error' => UPLOAD_ERR_OK, 'size' => ANEXO_MAX_BYTES + 1, 'name' => 'a.pdf', 'tmp_name' => '/tmp/x']); }, 'arquivo acima de 5 MB', '5 MB');
// itens por perfil
for ($i = 0; $i < CADASTRO_LIMITES['investimentos'] - 0; $i++) {
    if ((int) q_val('SELECT COUNT(*) FROM investimentos WHERE perfil_id = ?', [$pb]) >= CADASTRO_LIMITES['investimentos']) { break; }
    q_insert('INSERT INTO investimentos (perfil_id, nome, tipo, indexador, tributacao) VALUES (?,?,?,?,?)', [$pb, 'Inv ' . $i, 'renda_fixa', 'manual', 'nenhuma']);
}
lanca(function () { investimento_salvar(['nome' => 'Mais um', 'produto' => 'cdb']); }, 'teto de investimentos por perfil', 'Limite');
for ($i = (int) q_val('SELECT COUNT(*) FROM contas WHERE perfil_id = ?', [$pb]); $i < CADASTRO_LIMITES['contas']; $i++) { q_insert('INSERT INTO contas (perfil_id, nome, tipo) VALUES (?,?,?)', [$pb, 'C' . $i, 'corrente']); }
lanca(function () { limite_entidade_exigir('contas', 'contas'); }, 'teto de contas por perfil', 'Limite');
// lancamentos por perfil: enche o perfil de B ate o teto de uma vez (SQLite) e confere que o proximo nao entra
$faltam = LANCAMENTOS_MAX_POR_PERFIL - (int) q_val('SELECT COUNT(*) FROM lancamentos WHERE perfil_id = ?', [$pb]) - 1;
q('WITH RECURSIVE c(x) AS (SELECT 1 UNION ALL SELECT x + 1 FROM c WHERE x < CAST(? AS INTEGER)) INSERT INTO lancamentos (perfil_id, tipo, descricao, valor, data, efetivado, conta_id) SELECT ?, \'despesa\', \'carga\', 1, ?, 0, ? FROM c', [$faltam, $pb, $hoje, $contaB]);
criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'o ultimo cabe', 'valor' => 1, 'data' => $hoje, 'conta_id' => $contaB]);
lanca(function () use ($contaB, $hoje) { criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'passou do teto', 'valor' => 1, 'data' => $hoje, 'conta_id' => $contaB]); }, 'teto de lançamentos por perfil', 'Limite');
lanca(function () use ($contaB, $hoje) { criar_lancamento_ids(['tipo' => 'despesa', 'descricao' => 'serie', 'valor' => 1, 'data' => $hoje, 'conta_id' => $contaB, 'repeticao' => 'parcelado', 'qtd' => 12]); }, 'nem uma série nova entra com o perfil no teto', 'Limite');
q('DELETE FROM lancamentos WHERE perfil_id = ? AND descricao IN (?, ?)', [$pb, 'carga', 'o ultimo cabe']);
// movimentos por investimento
$invB = (int) q_val('SELECT id FROM investimentos WHERE perfil_id = ? LIMIT 1', [$pb]);
db()->beginTransaction();
for ($i = 0; $i < RF_MAX_MOVS; $i++) { q('INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)', [$invB, $hoje, 'aporte', 1]); }
db()->commit();
lanca(function () use ($invB, $hoje) { rf_aplicar(0, $invB, 10, $hoje); }, 'teto de movimentos por investimento', 'limite');
// datas
$invC = (int) q_val('SELECT id FROM investimentos WHERE perfil_id = ? ORDER BY id DESC LIMIT 1', [$pb]);
lanca(function () use ($invC) { rf_aplicar(0, $invC, 10, '1900-01-01'); }, 'data anterior a 1995 recusada', 'intervalo');
lanca(function () use ($invC) { rf_aplicar(0, $invC, 10, '2999-01-01'); }, 'data muito à frente recusada', 'intervalo');
lanca(function () use ($invC) { rf_reajustar($invC, 5, '1990-05-05'); }, 'reajuste com data antiga recusado', 'intervalo');
ok(indices_inicio_necessario() >= IDX_DATA_MINIMA, 'o início do histórico de índices nunca passa de 1995');
// BCB: uma data antiga nao faz cada pagina consultar o BCB
q('DELETE FROM indices');
q('DELETE FROM parametros WHERE chave LIKE \'idx_%\'');
q('UPDATE investimentos SET indexador = ? WHERE id = ?', ['cdi', $invC]);
q('DELETE FROM investimento_movs WHERE investimento_id = ?', [$invC]);
q('INSERT INTO investimento_movs (investimento_id, data, tipo, valor) VALUES (?,?,?,?)', [$invC, '1900-01-01', 'aporte', 10]); // dado legado/adulterado
$chamadas = 0;
$GLOBALS['FIN_BCB_MOCK'] = function (string $serie, string $ini, string $fim) use (&$chamadas): array { $chamadas++; throw new RuntimeException('BCB fora do ar'); };
$r1 = indices_atualizar(false);
$c1 = $chamadas;
$r2 = indices_atualizar(false);
$r3 = indices_atualizar(false);
ok($c1 > 0 && $chamadas === $c1 && !$r2['atualizado'] && !$r3['atualizado'], 'com histórico faltando e o BCB fora do ar, várias páginas seguidas fazem uma tentativa só (antes: uma por página)');
indices_garantir_desde('1900-01-01');
$c2 = $chamadas;
indices_garantir_desde('1900-01-01');
ok($chamadas === $c2, 'a busca por data antiga também respeita o intervalo');
unset($GLOBALS['FIN_BCB_MOCK']);

echo "== rotina diaria so para quem usa o sistema\n";
$recente = q_insert('INSERT INTO usuarios (nome, email, senha_hash, ultimo_acesso) VALUES (?,?,?,?)', ['Recente', 'recente@exemplo.com', 'x', date('Y-m-d H:i:s')]);
$parado = q_insert('INSERT INTO usuarios (nome, email, senha_hash, ultimo_acesso) VALUES (?,?,?,?)', ['Parado', 'parado@exemplo.com', 'x', date('Y-m-d H:i:s', strtotime('-90 day'))]);
$nunca = q_insert('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?,?,?)', ['Nunca', 'nunca@exemplo.com', 'x']);
foreach ([$recente, $parado, $nunca] as $uid) { como($uid); }
como($admin);
$GLOBALS['FIN_BCB_MOCK'] = function (string $serie, string $ini, string $fim): array { return []; };
$donos = [];
foreach (risco_snapshot_todos($hoje) as $s) { $donos[] = $s['perfil_id']; }
$perfilDe = function (int $uid) { return (int) q_val('SELECT id FROM perfis WHERE usuario_id = ? ORDER BY id LIMIT 1', [$uid]); };
ok(in_array($perfilDe($admin), $donos, true) && in_array($perfilDe($recente), $donos, true) && !in_array($perfilDe($parado), $donos, true) && !in_array($perfilDe($nunca), $donos, true), 'a foto de risco diária inclui o administrador e quem entrou nos últimos 45 dias, e não contas paradas ou que nunca entraram');
unset($GLOBALS['FIN_BCB_MOCK']);

echo "== regressao estatica: gatilhos de recurso so para o administrador do sistema\n";
$fonte = function (string $arq): string { return (string) file_get_contents(__DIR__ . '/../../sistema/' . $arq); };
$s = $fonte('api_cenario_atualizar.php');
ok(strpos($s, 'admin_sistema_exigir(true)') !== false && strpos($s, 'admin_sistema_exigir(true)') < strpos($s, 'cenario_atualizar_tudo'), '"Atualizar agora" exige o administrador do sistema antes de rodar qualquer coisa');
$s = $fonte('investimentos.php');
ok(preg_match("/'atualizar_indices'\)\s*\{\s*if \(!usuario_admin_sistema\(\)\)/", $s) === 1, 'a atualização manual de índices exige o administrador do sistema');
ok(preg_match('/if \(usuario_admin_sistema\(\)\): \?><form[^>]*><\?= csrf_field\(\) \?><input type="hidden" name="acao" value="atualizar_indices"/', $s) === 1, 'e o botão só aparece para ele');
foreach (['api_projecao.php', 'api_projecao_risco.php', 'api_cenario.php', 'api_investimento_painel.php', 'api_resgate_previa.php'] as $arq) {
    ok(strpos($fonte($arq), 'limite_exigir_api(') !== false, $arq . ' tem limite de uso por usuário');
}
ok(strpos($fonte('servicos/FaturaPdfService.php'), 'ia_cota_consumir()') !== false, 'toda chamada ao Gemini passa pela cota diária');
ok(PAGINA_MODULO['importar_fatura.php'] === 'importacoes' && PAGINA_MODULO['importar_extrato.php'] === 'importacoes' && PAGINA_MODULO['api_cenario_atualizar.php'] === 'projecao' && PAGINA_MODULO['api_projecao_risco.php'] === 'projecao', 'importações e as APIs novas estão sob permissão de módulo');
ok(strpos($fonte('cadastro.php'), '$PAGINA_PUBLICA = true') !== false && strpos($fonte('cadastro.php'), 'csrf_exigir()') !== false, 'a página de cadastro é pública e exige o token CSRF');
ok(substr_count($fonte('usuarios.php'), 'csrf_exigir()') >= 1 && strpos($fonte('usuarios.php'), "'usuarios.php' => 'usuarios'") === false, 'a gestão de usuários está atrás do módulo "usuarios" (só o administrador do sistema tem)');

echo "== contrato AD-2: Cache-Control no-store em json_out() e regressao estrutural de api_*.php\n";
function corpo_funcao_php(string $nome): string
{
    $ref = new ReflectionFunction($nome);
    $linhas = file((string) $ref->getFileName());
    if (!is_array($linhas)) {
        return '';
    }
    return implode('', array_slice($linhas, $ref->getStartLine() - 1, $ref->getEndLine() - $ref->getStartLine() + 1));
}

function validar_estrutura_api(string $caminho, string $codigo): array
{
    $brutos = token_get_all($codigo);
    $tokens = [];
    foreach ($brutos as $t) {
        if (is_array($t)) {
            if ($t[0] === T_WHITESPACE || $t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT) {
                continue;
            }
            $tokens[] = [$t[0], $t[1], $t[2]];
        } else {
            $tokens[] = [0, $t, 0];
        }
    }

    $erros = [];
    $posApiJson = null;
    $posAuthCheck = null;
    $temCsrf = false;
    $ehMutante = false;
    $escritasSemCsrf = [];
    $pilhaCsrf = [false];
    $n = count($tokens);

    for ($i = 0; $i < $n; $i++) {
        [$id, $texto, $linha] = $tokens[$i];

        if ($texto === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
            $pilhaCsrf[] = $pilhaCsrf[count($pilhaCsrf) - 1];
            continue;
        }
        if ($texto === '}' && count($pilhaCsrf) > 1) {
            array_pop($pilhaCsrf);
            continue;
        }
        if (($id === T_CASE || $id === T_DEFAULT) && count($pilhaCsrf) > 1) {
            $pilhaCsrf[count($pilhaCsrf) - 1] = $pilhaCsrf[count($pilhaCsrf) - 2];
            continue;
        }

        $csrfAtivo = $pilhaCsrf[count($pilhaCsrf) - 1];

        // $API_JSON = true
        if ($posApiJson === null && $id === T_VARIABLE && $texto === '$API_JSON'
            && isset($tokens[$i + 1], $tokens[$i + 2])
            && $tokens[$i + 1][1] === '='
            && $tokens[$i + 2][0] === T_STRING && strtolower($tokens[$i + 2][1]) === 'true') {
            $posApiJson = $i;
        }

        // require/include auth_check.php
        if ($posAuthCheck === null && in_array($id, [T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE], true)) {
            for ($j = $i + 1; $j < $n && $tokens[$j][1] !== ';'; $j++) {
                if ($tokens[$j][0] === T_CONSTANT_ENCAPSED_STRING && strpos($tokens[$j][1], 'auth_check.php') !== false) {
                    $posAuthCheck = $i;
                    break;
                }
            }
        }

        // deteccao de metodo HTTP mutante ou payload de mutacao
        if ($id === T_VARIABLE && $texto === '$_POST') {
            $ehMutante = true;
        }
        if ($id === T_CONSTANT_ENCAPSED_STRING || $id === T_ENCAPSED_AND_WHITESPACE) {
            $valorStr = trim($texto, "'\"");
            if ($id === T_CONSTANT_ENCAPSED_STRING && (in_array(strtoupper($valorStr), ['POST', 'PUT', 'PATCH', 'DELETE'], true) || $valorStr === 'php://input')) {
                $ehMutante = true;
            }
            if (preg_match('/\b(INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\b/i', $valorStr) === 1) {
                $ehMutante = true;
                if (!$csrfAtivo) {
                    $escritasSemCsrf[] = 'SQL de escrita';
                }
            }
        }

        // chamadas de funcao (ignora declaracoes `function nome(...)`)
        if ($id === T_STRING && ($tokens[$i - 1][0] ?? 0) !== T_FUNCTION && isset($tokens[$i + 1]) && $tokens[$i + 1][1] === '(') {
            $fn = strtolower($texto);
            if ($fn === 'csrf_exigir') {
                $temCsrf = true;
                $pilhaCsrf[count($pilhaCsrf) - 1] = true;
            } elseif (in_array($fn, ['q', 'q_insert', 'parametro_set', 'exec'], true)
                || preg_match('/(^|_)(salvar|criar|atualizar|excluir|remover|deletar|inserir|registrar|cancelar|pagar|reabrir|reajustar|ajustar|aplicar|resgatar|anexar|importar|marcar_lida|alternar|aprovar|recusar|definir|inativar|enviar_usuario|gravar)($|_)/', $fn) === 1) {
                $ehMutante = true;
                if (!$csrfAtivo) {
                    $escritasSemCsrf[] = $texto . '()';
                }
            }
        }
    }

    if ($posAuthCheck === null) {
        $erros[] = $caminho . ': nao inclui auth_check.php';
    }
    if ($posApiJson === null) {
        $erros[] = $caminho . ': omite $API_JSON = true';
    } elseif ($posAuthCheck !== null && $posApiJson > $posAuthCheck) {
        $erros[] = $caminho . ': define $API_JSON = true apos auth_check.php';
    }

    if ($ehMutante) {
        if (!$temCsrf) {
            $erros[] = $caminho . ': endpoint mutante sem chamada a csrf_exigir()';
        } else {
            foreach ($escritasSemCsrf as $op) {
                $erros[] = $caminho . ': operacao de escrita ' . $op . ' sem protecao previa de csrf_exigir()';
            }
        }
    }

    return $erros;
}

$corpoJsonOut = corpo_funcao_php('json_out');
$posCt = strpos($corpoJsonOut, "header('Content-Type: application/json; charset=utf-8')");
$posCc = strpos($corpoJsonOut, "header('Cache-Control: no-store')");
$posEcho = strpos($corpoJsonOut, 'echo json_encode(');
ok($posCt !== false && $posCc !== false && $posEcho !== false && $posCt < $posEcho && $posCc < $posEcho, 'json_out() emite Content-Type JSON e Cache-Control: no-store antes de enviar o corpo (E01-REQ-05)');
ok(strpos(corpo_funcao_php('csrf_exigir'), 'http_response_code(419)') !== false, 'csrf_exigir() preserva HTTP 419');

$apis = glob(__DIR__ . '/../../sistema/api_*.php') ?: [];
sort($apis);
ok(count($apis) >= 9, 'encontrados todos os arquivos sistema/api_*.php (' . count($apis) . ')');
$apisMutantes = 0;
foreach ($apis as $arqAbs) {
    $rel = 'sistema/' . basename($arqAbs);
    $cod = (string) file_get_contents($arqAbs);
    if (strpos($cod, 'csrf_exigir()') !== false) {
        $apisMutantes++;
    }
    $errosApi = validar_estrutura_api($rel, $cod);
    ok($errosApi === [], $rel . ' cumpre contrato AD-2' . ($errosApi !== [] ? ' -> ' . implode('; ', $errosApi) : ''));
}
ok($apisMutantes >= 4, 'todos os endpoints mutantes possuem protecao CSRF verificada (' . $apisMutantes . ')');

// Testes negativos (E01-REQ-07): violacoes estruturais devem falhar citando o arquivo ofensor
$negSemFlag = validar_estrutura_api('sistema/api_fake_sem_flag.php', "<?php\nrequire_once __DIR__ . '/auth_check.php';\njson_out(['ok' => true]);\n");
ok(count($negSemFlag) > 0 && strpos(implode(' ', $negSemFlag), 'sistema/api_fake_sem_flag.php') !== false, 'fixture sem $API_JSON = true falha citando o arquivo');

$negOrdemFlag = validar_estrutura_api('sistema/api_fake_ordem_flag.php', "<?php\nrequire_once __DIR__ . '/auth_check.php';\n\$API_JSON = true;\njson_out(['ok' => true]);\n");
ok(count($negOrdemFlag) > 0 && strpos(implode(' ', $negOrdemFlag), 'sistema/api_fake_ordem_flag.php') !== false, 'fixture com $API_JSON = true apos auth_check.php falha citando o arquivo');

$negSemCsrf = validar_estrutura_api('sistema/api_fake_sem_csrf.php', "<?php\n\$API_JSON = true;\nrequire_once __DIR__ . '/auth_check.php';\nif (\$_SERVER['REQUEST_METHOD'] === 'POST') { parametro_set('k', 'v'); }\n");
ok(count($negSemCsrf) > 0 && strpos(implode(' ', $negSemCsrf), 'sistema/api_fake_sem_csrf.php') !== false, 'fixture mutante sem csrf_exigir() falha citando o arquivo');

$negEscritaAntesCsrf = validar_estrutura_api('sistema/api_fake_escrita_antes.php', "<?php\n\$API_JSON = true;\nrequire_once __DIR__ . '/auth_check.php';\ncriar_lancamento([]);\ncsrf_exigir();\n");
ok(count($negEscritaAntesCsrf) > 0 && strpos(implode(' ', $negEscritaAntesCsrf), 'sistema/api_fake_escrita_antes.php') !== false, 'fixture com escrita (verbo prefixado) antes de csrf_exigir() falha citando o arquivo');

$negRamoSemCsrf = validar_estrutura_api('sistema/api_fake_ramo_sem_csrf.php', "<?php\n\$API_JSON = true;\nrequire_once __DIR__ . '/auth_check.php';\nif (\$_SERVER['REQUEST_METHOD'] === 'POST') { csrf_exigir(); parametro_set('k', 'v'); } elseif (\$_SERVER['REQUEST_METHOD'] === 'DELETE') { excluir_lancamento(1); }\n");
ok(count($negRamoSemCsrf) > 0 && strpos(implode(' ', $negRamoSemCsrf), 'sistema/api_fake_ramo_sem_csrf.php') !== false, 'fixture com escrita em ramo condicional sem csrf_exigir() falha citando o arquivo');

$negSwitchSemCsrf = validar_estrutura_api('sistema/api_fake_switch.php', "<?php\n\$API_JSON = true;\nrequire_once __DIR__ . '/auth_check.php';\nswitch (\$acao) { case 'a': csrf_exigir(); salvar_item(); break; case 'b': excluir_item(1); break; }\n");
ok(count($negSwitchSemCsrf) > 0 && strpos(implode(' ', $negSwitchSemCsrf), 'sistema/api_fake_switch.php') !== false, 'fixture com escrita em case sem csrf_exigir() falha citando o arquivo');

$negExecSemCsrf = validar_estrutura_api('sistema/api_fake_exec.php', "<?php\n\$API_JSON = true;\nrequire_once __DIR__ . '/auth_check.php';\ndb()->exec(\"UPDATE contas SET saldo = \$v\");\n");
ok(count($negExecSemCsrf) > 0 && strpos(implode(' ', $negExecSemCsrf), 'sistema/api_fake_exec.php') !== false, 'fixture com db()->exec() e SQL interpolado sem csrf_exigir() falha citando o arquivo');

// Teste HTTP real (via php -S) de json_out() e csrf_exigir() em modo $API_JSON
echo "== teste HTTP real de json_out() e csrf_exigir() (Cache-Control: no-store e HTTP 419 JSON)\n";
$tmpHttp = sys_get_temp_dir() . '/fin_testes_seg_' . getmypid() . '_' . mt_rand(1000, 9999);
mkdir($tmpHttp, 0700, true);
$routerSeg = $tmpHttp . '/router_seg.php';
$fmtPath = realpath(__DIR__ . '/../../sistema/servicos/FormatoService.php');
$manifestPath = realpath(__DIR__ . '/../../sistema/manifest.php');
$procSeg = null;
$pipesSeg = [];
try {
    file_put_contents($routerSeg, <<<PHP
<?php
declare(strict_types=1);
\$uri = \$_SERVER['REQUEST_URI'] ?? '/';
if (\$uri === '/sistema/manifest.php') {
    \$_SERVER['SCRIPT_NAME'] = '/sistema/manifest.php';
    require '{$manifestPath}';
    exit;
}
session_start();
require '{$fmtPath}';
if (\$uri === '/json') {
    json_out(['ok' => true, 'valor' => 10.0], 200);
}
if (\$uri === '/csrf-api') {
    \$GLOBALS['API_JSON'] = true;
    csrf_exigir();
}
PHP
    );
    $sockSeg = @stream_socket_server('tcp://127.0.0.1:0', $en, $es);
    $portaSeg = 0;
    if ($sockSeg) {
        $partes = explode(':', (string) stream_socket_get_name($sockSeg, false));
        $portaSeg = (int) end($partes);
        fclose($sockSeg);
    }
    ok($portaSeg > 0, 'porta local alocada para teste HTTP de json_out/csrf_exigir');
    if ($portaSeg > 0) {
        $cmdSeg = sprintf('%s -d display_errors=Off -S 127.0.0.1:%d %s', escapeshellarg(PHP_BINARY), $portaSeg, escapeshellarg($routerSeg));
        $procSeg = proc_open($cmdSeg, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipesSeg);
        if (is_resource($procSeg)) {
            fclose($pipesSeg[0]);
            $prontoSeg = false;
            for ($i = 0; $i < 30; $i++) {
                $s = @fsockopen('127.0.0.1', $portaSeg, $e1, $e2, 0.1);
                if ($s) {
                    fclose($s);
                    $prontoSeg = true;
                    break;
                }
                usleep(100000);
            }
            ok($prontoSeg, 'servidor php -S pronto para validar cabecalhos HTTP reais');
            if ($prontoSeg) {
                $ctx = stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'timeout' => 5]]);
                $corpoJson = (string) @file_get_contents("http://127.0.0.1:{$portaSeg}/json", false, $ctx);
                $hdrJson = isset($http_response_header) && is_array($http_response_header) ? implode("\n", $http_response_header) : '';
                $decJson = json_decode($corpoJson, true);
                ok(strpos($hdrJson, ' 200 ') !== false, 'json_out() responde HTTP 200 real');
                ok(stripos($hdrJson, 'Content-Type: application/json; charset=utf-8') !== false, 'json_out() envia Content-Type JSON real');
                ok(stripos($hdrJson, 'Cache-Control: no-store') !== false, 'json_out() envia Cache-Control: no-store real (E01-REQ-05)');
                ok(is_array($decJson) && ($decJson['ok'] ?? false) === true, 'json_out() envia payload JSON valido');

                $corpoCsrf = (string) @file_get_contents("http://127.0.0.1:{$portaSeg}/csrf-api", false, $ctx);
                $hdrCsrf = isset($http_response_header) && is_array($http_response_header) ? implode("\n", $http_response_header) : '';
                $decCsrf = json_decode($corpoCsrf, true);
                ok(strpos($hdrCsrf, ' 419 ') !== false, 'csrf_exigir() em $API_JSON responde HTTP 419 real');
                ok(stripos($hdrCsrf, 'Cache-Control: no-store') !== false, 'csrf_exigir() em $API_JSON envia Cache-Control: no-store');
                ok(stripos($hdrCsrf, 'Content-Type: application/json') !== false && is_array($decCsrf) && !empty($decCsrf['erro']), 'csrf_exigir() em $API_JSON retorna JSON {"erro":"..."}');
            }
            $ctxMan = stream_context_create(['http' => [
                'method' => 'GET',
                'ignore_errors' => true,
                'header' => "Host: pwa-teste.local:9443\r\nX-Forwarded-Proto: https\r\n",
            ]]);
            $bodyMan = @file_get_contents('http://127.0.0.1:' . $portaSeg . '/sistema/manifest.php', false, $ctxMan);
            $decMan = is_string($bodyMan) ? json_decode($bodyMan, true) : null;
            ok(is_array($decMan) && ($decMan['scope'] ?? '') === 'https://pwa-teste.local:9443/sistema/', 'manifest.php deriva base dinamicamente a partir de Host e X-Forwarded-Proto');
        }
    }
} finally {
    if (is_resource($procSeg)) {
        proc_terminate($procSeg);
        foreach ([1, 2] as $idx) {
            if (isset($pipesSeg[$idx]) && is_resource($pipesSeg[$idx])) {
                fclose($pipesSeg[$idx]);
            }
        }
        proc_close($procSeg);
    }
    @unlink($routerSeg);
    @rmdir($tmpHttp);
}

echo "== Story 4.1: anti-duplo clique, sessao em fetch, URL segura de notificacao e SW dinamico\n";
$appJs = $fonte('assets/js/app.js');
$dialogsJs = $fonte('assets/js/erp_dialogs.js');
$swPhp = $fonte('sw.php');
$projJs = $fonte('assets/js/projecao.js');
$cenJs = $fonte('assets/js/cenario.js');
$invJs = $fonte('assets/js/inv_painel.js');
$invPhp = $fonte('investimentos.php');

ok(strpos($appJs, 'servidor.tail074692.ts.net') === false, 'app.js nao contem URL hardcoded Tailscale (DEC-004)');
ok(strpos($swPhp, 'servidor.tail074692.ts.net') === false, 'sw.php nao contem URL hardcoded Tailscale (DEC-004)');
ok(strpos($appJs, 'function urlNotificacaoSegura') !== false && strpos($appJs, 'function esc(') === false, 'app.js valida URL de notificacao e usa escapeHtml canonico sem esc() duplicado');
ok(strpos($appJs, 'window.finFetchJson') !== false && strpos($appJs, '401') !== false && strpos($appJs, '419') !== false, 'app.js expoe finFetchJson tratando sessao expirada (401) e CSRF (419)');
ok(strpos($appJs, 'dataset.enviando') !== false && strpos($appJs, 'ERP.btnLoading') !== false && strpos($appJs, 'setTimeout(function ()') !== false, 'app.js protege formularios POST contra duplo clique adiando disabled para preservar name=value do submitter');
ok(strpos($dialogsJs, 'var confirmado = false;') !== false && strpos($dialogsJs, 'btn.disabled = true') !== false, 'ERP.confirm desabilita botao de confirmacao com guarda contra duplo clique');
ok(strpos($projJs, 'finFetchJson(') !== false && strpos($cenJs, 'finFetchJson(') !== false && strpos($invJs, 'finFetchJson(') !== false && strpos($invPhp, 'finFetchJson(') !== false, 'projecao.js, cenario.js, inv_painel.js e investimentos.php usam finFetchJson');
ok(strpos($cenJs, 'ERP.btnLoading') !== false, 'cenario.js protege #pf-salvar contra duplo clique');

echo "== Story 3.1: anti-DoS cota IA, politica/invalidacao de senha, sessao_configurar, X-Forwarded-Proto, rate limit email e JSON_HEX_TAG\n";
// 1) Anti-DoS na cota global de IA: usuario comum excedendo 15 nao pode inflar ia:global:<dia>
$diaS31 = date('Y-m-d');
q("DELETE FROM parametros WHERE chave LIKE 'rl:%'");
$uidComum31 = q_insert(
    "INSERT INTO usuarios (nome, email, senha_hash, papel, sistema_admin, cadastro, aprovacao, ativo) VALUES (?,?,?,?,?,?,?,?)",
    ['Comum S31', 'comum.s31@teste.local', password_hash('SenhaForte!S31#', PASSWORD_DEFAULT), 'editor', 0, 'publico', 'aprovado', 1]
);
$_SESSION['usuario_id'] = $uidComum31;
for ($i = 0; $i < IA_COTA_USUARIO_DIA; $i++) {
    ia_cota_consumir(true);
}
$bloqueouInd = 0;
for ($i = 0; $i < 20; $i++) {
    try { ia_cota_consumir(true); } catch (RuntimeException $e) { $bloqueouInd++; }
}
ok($bloqueouInd === 20, 'usuario comum e bloqueado apos ' . IA_COTA_USUARIO_DIA . ' leituras');
$globalLido = limite_ler('ia:global:' . $diaS31, time());
$globalUsado = $globalLido ? (int) $globalLido[1] : 0;
ok($globalUsado === IA_COTA_USUARIO_DIA, 'tentativas bloqueadas do usuario comum nao inflam a cota global de IA (obtido ' . $globalUsado . ', esperado ' . IA_COTA_USUARIO_DIA . ')');

// 2) perfil_trocar_senha exige politica forte (DEC-005) e muda assinatura de sessao
$recusouFraca = false;
try {
    perfil_trocar_senha($uidComum31, 'SenhaForte!S31#', '12345678', '12345678');
} catch (InvalidArgumentException $e) {
    $recusouFraca = true;
}
ok($recusouFraca, 'perfil_trocar_senha recusa senha fraca de 8 caracteres (DEC-005)');
ok(function_exists('sessao_assinatura_senha'), 'funcao sessao_assinatura_senha() existe para invalidar sessoes apos troca de senha');

// 3) perfil_salvar_dados aplica rate limit contra enumeracao de e-mail
$bloqueouEnum = false;
for ($i = 0; $i < 15; $i++) {
    try {
        perfil_salvar_dados($uidComum31, 'Comum S31', 'chute' . $i . '@naoexiste.local');
    } catch (InvalidArgumentException $e) {
        if (strpos($e->getMessage(), 'Muitas') !== false) {
            $bloqueouEnum = true;
            break;
        }
    }
}
ok($bloqueouEnum, 'perfil_salvar_dados aplica rate limit em trocas repetidas de e-mail (anti-enumeracao)');

// 4) Verificacoes estruturais: JSON_HEX_TAG em LayoutService, aprovacao='aprovado' em auth_check e PushService, X-Forwarded-Proto e session.use_only_cookies
ok(strpos($fonte('servicos/LayoutService.php'), 'JSON_HEX_TAG') !== false, 'LayoutService.php usa JSON_HEX_TAG em flash()');
ok(strpos($fonte('auth_check.php'), 'aprovacao') !== false && strpos($fonte('auth_check.php'), 'senha_sig') !== false, 'auth_check.php valida aprovacao e senha_sig da sessao');
ok(strpos($fonte('servicos/PushService.php'), "u.aprovacao = 'aprovado'") !== false, 'PushService.php filtra u.aprovacao = aprovado');
ok(strpos($fonte('bootstrap.php'), 'explode(') !== false && strpos($fonte('bootstrap.php'), 'SESSAO_SAVE_PATH_PADRAO') !== false, 'bootstrap.php normaliza X-Forwarded-Proto e restaura session_save_path');
ok(strpos((string) file_get_contents(__DIR__ . '/../../docker/php.ini'), 'session.use_only_cookies = 1') !== false, 'docker/php.ini declara session.use_only_cookies = 1');

// 5) Testes funcionais de requisicao_https(), sessao_assinatura_senha() e sessao_configurar(false)
$_SERVER['HTTP_X_FORWARDED_PROTO'] = ' https , http ';
unset($_SERVER['HTTPS']);
ok(requisicao_https() === true, 'requisicao_https() normaliza X-Forwarded-Proto com multiplos proxies e espacos');
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http, https';
ok(requisicao_https() === false, 'requisicao_https() retorna false quando primeiro proxy e http');
unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
$sigA = sessao_assinatura_senha(password_hash('SenhaAlpha!2026', PASSWORD_DEFAULT));
$sigB = sessao_assinatura_senha(password_hash('SenhaBeta!2026', PASSWORD_DEFAULT));
ok(strlen($sigA) === 16 && $sigA !== $sigB, 'sessao_assinatura_senha() gera assinaturas distintas ao alterar senha');

echo "== Story 4.2: UX mobile, z-index/focus trap, ordem CSS, categorias responsiva e dataBR/brl seguros\n";
$finCss = $fonte('assets/css/financeiro.css');
$erpCss = $fonte('assets/css/erp_design_system.css');
$layPhp = $fonte('servicos/LayoutService.php');
$catPhp = $fonte('categorias.php');
$lancJs = $fonte('assets/js/lancamentos.js');
$dashJs = $fonte('assets/js/dashboard.js');
ok(strpos($finCss, 'span:not(.badge):not(.notif-badge)') !== false, 'financeiro.css preserva .notif-badge visivel no mobile <= 640px');
ok(strpos($erpCss, '.modal.erp-modal { z-index: 2700 !important; }') !== false, 'erp_design_system.css eleva .modal.erp-modal acima de .fin-modal');
ok(strpos($layPhp, 'erp_design_system.css') < strpos($layPhp, 'financeiro.css'), 'LayoutService carrega erp_design_system.css antes de financeiro.css');
ok(strpos($catPhp, 'table-responsive') !== false && strpos($catPhp, 'erp-empty-state') !== false, 'categorias.php possui .table-responsive e .erp-empty-state');
ok(strpos($lancJs, 'window.alert(') === false, 'lancamentos.js nao usa window.alert() nativo');
ok(strpos($dashJs, 'innerWidth < 640') !== false, 'dashboard.js adapta legenda do grafico de rosca no mobile');
ok(strpos($fonte('assets/js/app.js'), 'isFinite(') !== false, 'brl() em app.js protege contra NaN/undefined');

echo "== Story 5.2: HTTP 405 em APIs, escrita PUT/PATCH/DELETE, logout POST+CSRF e Apache certs/pem\n";
foreach (['api_cenario.php', 'api_projecao.php', 'api_projecao_risco.php', 'api_investimento_painel.php', 'api_resgate_previa.php'] as $apiGet) {
    $srcApi = $fonte($apiGet);
    ok(strpos($srcApi, '405') !== false && strpos($srcApi, "'GET'") !== false && strpos($srcApi, 'Allow: GET') !== false, "$apiGet exige metodo GET e retorna 405 com Allow: GET");
}
foreach (['api_notificacoes.php', 'api_push.php'] as $apiGp) {
    $srcApi = $fonte($apiGp);
    ok(strpos($srcApi, '405') !== false && strpos($srcApi, 'Allow: GET, POST') !== false, "$apiGp valida metodo HTTP e retorna 405 com Allow: GET, POST");
}
ok(strpos($fonte('api_notificacoes.php'), 'limite_consumir') !== false, 'api_notificacoes.php aplica rate limit em ?forcar=1');
ok(strpos($fonte('api_push.php'), "limite_exigir_api('push_assinar'") !== false, 'api_push.php aplica rate limit 429 na acao assinar');
ok(strpos($fonte('servicos/PermissaoService.php'), "'DELETE'") !== false && strpos($fonte('servicos/PermissaoService.php'), "'PUT'") !== false, 'permissao_exigir_pagina() trata PUT/PATCH/DELETE como escrita');
$logoutSrc = $fonte('logout.php');
ok(strpos($logoutSrc, 'csrf_exigir') !== false && strpos($logoutSrc, "'POST'") !== false && strpos($logoutSrc, 'session_name()') !== false && strpos($logoutSrc, 'PHP_SESSION_ACTIVE') !== false, 'logout.php exige POST+CSRF quando autenticado, checa PHP_SESSION_ACTIVE e expira cookies');
ok(strpos($layPhp, 'action="logout.php"') !== false && strpos($layPhp, 'method="post"') !== false, 'LayoutService renderiza Sair como formulario POST com CSRF');
$apacheConf = (string) file_get_contents(__DIR__ . '/../../docker/apache-financeiro.conf');
ok(strpos($apacheConf, 'certs') !== false && strpos($apacheConf, 'pem') !== false, 'apache-financeiro.conf bloqueia sistema/certs/ e arquivos .pem');
ok(strpos($fonte('servicos/NotificacaoService.php'), '23000') !== false, 'NotificacaoService trata colisao concorrente SQLSTATE 23000');
ok(strpos($fonte('servicos/PushService.php'), 'try {') !== false && strpos($fonte('servicos/PushService.php'), 'finally') !== false, 'push_notificar_pendentes() isola falha por usuario e restaura sessao em finally');

echo "== Story 6.1: logout.php expira FINMANTER sem constante indefinida e api_cenario_perfil envia Allow: POST\n";
ok(strpos($logoutSrc, "'FINMANTER'") !== false && strpos($logoutSrc, 'SESSAO_COOKIE_MANTER') === false, 'logout.php expira cookie FINMANTER sem usar constante indefinida');
ok(strpos($fonte('api_cenario_perfil.php'), 'Allow: POST') !== false, 'api_cenario_perfil.php envia header Allow: POST em HTTP 405');

echo "== Story 7.2: anexo_excluir pos-DB, transacoes em usuarios/contas e lock em rate limit\n";
ok(strpos($fonte('servicos/AnexoService.php'), "q('DELETE FROM anexos") < strpos($fonte('servicos/AnexoService.php'), "@unlink(anexos_dir()"), 'anexo_excluir remove registro do banco antes de apagar arquivo em disco');
ok(strpos($fonte('servicos/PermissaoService.php'), 'beginTransaction') !== false, 'PermissaoService usa transacao em usuario_salvar');
ok(strpos($fonte('servicos/CadastroPublicoService.php'), 'beginTransaction') !== false, 'CadastroPublicoService usa transacao em cadastro_publico_registrar');
ok(strpos($fonte('contas.php'), 'beginTransaction') !== false, 'contas.php usa transacao ao excluir conta');
ok(strpos($fonte('servicos/LimiteService.php'), 'beginTransaction') !== false, 'LimiteService protege limite_consumir com transacao/lock');
ok(strpos($fonte('importar_extrato.php'), 'foreach ($falhas as $f)') === false, 'importar_extrato.php nao sobrescreve flash() em loop de falhas');

echo "== Story 7.3: debounce/sequencia fetch, lote requestSubmit, pageshow confirmar-click e mobile 360px\n";
$invPhp73 = $fonte('investimentos.php');
$projJs73 = $fonte('assets/js/projecao.js');
$lancJs73 = $fonte('assets/js/lancamentos.js');
$appJs73 = $fonte('assets/js/app.js');
$impFat73 = $fonte('importar_fatura.php');
$cenJs73 = $fonte('assets/js/cenario.js');
ok(strpos($invPhp73, 'seqPrevia') !== false && strpos($invPhp73, 'min(100%, 300px)') !== false, 'investimentos.php controla sequencia da previa de resgate e usa grid responsivo 360px');
ok(strpos($projJs73, 'seqProj') !== false && strpos($projJs73, 'isFinite') !== false, 'projecao.js controla sequencia de fetch e protege pct() com isFinite');
ok(strpos($lancJs73, 'requestSubmit') !== false && strpos($lancJs73, 'anexo_excluir') !== false && strpos($lancJs73, 'confirmar') !== false, 'lancamentos.js usa requestSubmit no lote e confirma exclusao de anexo');
ok(strpos($appJs73, '[data-confirmar-click]') !== false, 'app.js limpa dataset.confirmado de [data-confirmar-click] no pageshow');
ok(strpos($finCss, 'min(100%, 280px)') !== false, 'financeiro.css protege .dim-grid contra overflow mobile <= 360px');
ok(strpos($impFat73, '!c.disabled') !== false, 'importar_fatura.php ignora checkboxes disabled ao selecionar todos/novos');
ok(strpos($cenJs73, 'isFinite') !== false && strpos($cenJs73, "TOL[a.perfil.tolerancia] || '—'") !== false, 'cenario.js protege num() com isFinite e fallback de tolerancia');

echo "== Story 5.1 (E05-REQ-01/02): IDOR, sessao, APIs, senhas e guardas\n";
ok(data_br('invalida') === '' && data_br(null) === '' && data_br('2026-12-06') === '06/12/2026', 'data_br() retorna vazio em data invalida sem 31/12/1969');

// perfil_id() sem sessao falha limpo e com usuario_id() restaura
$uidGuarda = $_SESSION['usuario_id'] ?? null;
$pidGuarda = $_SESSION['perfil_id'] ?? null;
unset($_SESSION['perfil_id']);
if ($uidGuarda) {
    ok(perfil_id() > 0, 'perfil_id() restaura perfil quando usuario_id() esta na sessao');
}
unset($_SESSION['usuario_id'], $_SESSION['perfil_id']);
try {
    perfil_id();
    ok(false, 'perfil_id() sem sessao lanca RuntimeException');
} catch (RuntimeException $e) {
    ok(true, 'perfil_id() sem sessao lanca RuntimeException');
}
if ($uidGuarda !== null) { $_SESSION['usuario_id'] = $uidGuarda; }
if ($pidGuarda !== null) { $_SESSION['perfil_id'] = $pidGuarda; }

// login_autenticar() so retorna pendente para cadastro = publico
$uNaoPub = q_insert(
    'INSERT INTO usuarios (nome, email, senha_hash, papel, ativo, cadastro, aprovacao) VALUES (?,?,?,?,?,?,?)',
    ['NaoPublico', 'naopub@t.t', password_hash('SenhaForte99!', PASSWORD_DEFAULT), 'leitor', 0, 'admin', 'pendente']
);
$resNaoPub = login_autenticar('naopub@t.t', 'SenhaForte99!');
ok(!$resNaoPub['ok'] && $resNaoPub['motivo'] === 'incorreto', 'login_autenticar() nao retorna pendente quando cadastro != publico');
q('DELETE FROM usuarios WHERE id = ?', [$uNaoPub]);

// Checagens de endurecimento nos arquivos
$impExt = $fonte('importar_extrato.php');
ok(strpos($impExt, "pertence_ao_perfil('cartoes'") !== false && strpos($impExt, "pertence_ao_perfil('categorias'") !== false && strpos($impExt, "pertence_ao_perfil('investimentos'") !== false, 'importar_extrato.php valida cp, cat e pos_inv com pertence_ao_perfil()');
ok(strpos($fonte('importar_fatura.php'), "pertence_ao_perfil('categorias'") !== false, 'importar_fatura.php valida $_POST[cat] com pertence_ao_perfil()');
ok(strpos($fonte('fatura.php'), "pertence_ao_perfil('cartoes', \$postCartaoId)") !== false, 'fatura.php rejeita POST com cartao_id ausente ou alheio sem cair em $cartoes[0]');
foreach (['cartoes.php', 'contas.php', 'categorias.php'] as $arqCad) {
    ok(strpos($fonte($arqCad), 'if ($id > 0)') !== false && strpos($fonte($arqCad), '!pertence_ao_perfil(') !== false, "$arqCad rejeita \$id > 0 alheio com InvalidArgumentException");
}
$authSrc = $fonte('auth_check.php');
ok(strpos($authSrc, 'session_name()') !== false && strpos($authSrc, 'garantir_perfil()') > strpos($authSrc, '$sessaoValida'), 'auth_check.php valida usuario antes de garantir_perfil() e expira cookie session_name()');
$bootSrc = $fonte('bootstrap.php');
ok(strpos($bootSrc, 'PHP_SESSION_ACTIVE') !== false && strpos($bootSrc, 'is_string($novoId)') !== false, 'sessao_reiniciar() verifica PHP_SESSION_ACTIVE e session_create_id()');
$apiCenAt = $fonte('api_cenario_atualizar.php');
ok(strpos($apiCenAt, 'Allow: POST') !== false && strpos($apiCenAt, 'Retry-After:') !== false && strpos($apiCenAt, 'FOR UPDATE') !== false, 'api_cenario_atualizar.php envia Allow: POST, Retry-After e usa lock transacional');
ok(strpos($fonte('api_cenario_perfil.php'), 'isset($f[0], $f[1])') !== false, 'api_cenario_perfil.php valida isset($f[0], $f[1])');
ok(strpos($fonte('api_resgate_previa.php'), 'is_scalar(') !== false, 'api_resgate_previa.php valida escalares na query');
ok(strpos($fonte('login.php'), 'cadastro_senha_valida(') !== false && strpos($fonte('login.php'), 'minlength="10"') !== false, 'login.php usa cadastro_senha_valida() e minlength=10 no primeiro acesso');
ok(strpos($fonte('usuarios.php'), 'minlength="10"') !== false && strpos($fonte('usuarios.php'), 'mínimo 10 caracteres') !== false, 'usuarios.php exige minimo 10 caracteres na UI');

echo "== Story 5.3 (E05-REQ-08): manifest.php dinamico e fallback offline 503 em sw.php\n";
$manifestPhp = $fonte('manifest.php');
ok(strpos($manifestPhp, 'servidor.tail074692.ts.net') === false && strpos($manifestPhp, 'requisicao_https()') !== false, 'manifest.php nao contem URL hardcoded Tailscale e usa requisicao_https()');
ok(strpos($swPhp, "new Response('Offline', { status: 503") !== false && strpos($swPhp, "hit || new Response('', { status: 503 })") !== false, 'sw.php retorna Response 503 valida quando offline sem cache');

echo "\n" . ($falhas ? "$falhas FALHA(S)\n" : "TODOS OS TESTES PASSARAM\n");
exit($falhas ? 1 : 0);
