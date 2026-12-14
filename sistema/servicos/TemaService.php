<?php
declare(strict_types=1);

/*
 * TemaService: preferencia de tema da interface (auto | claro | escuro), gravada em usuarios.tema.
 * "usuarios" e tabela global de autenticacao (sem perfil_id): a gravacao filtra pelo id do usuario autenticado.
 * Tolerante a coluna ausente (SQL ainda nao aplicado): le "auto" e a gravacao falha de forma controlada.
 */

const TEMAS_VALIDOS = ['auto', 'claro', 'escuro'];

function tema_valido($valor): bool
{
    return is_string($valor) && in_array($valor, TEMAS_VALIDOS, true);
}

/** A falha do banco e "coluna tema inexistente" (SQL ainda nao aplicado)? MariaDB: SQLSTATE 42S22/1054; SQLite (testes): "no such column". */
function tema_coluna_ausente(Throwable $e): bool
{
    $info = $e instanceof PDOException ? ($e->errorInfo ?? []) : [];
    if (($info[0] ?? '') === '42S22' || (int) ($info[1] ?? 0) === 1054) {
        return true;
    }
    return (bool) preg_match('/unknown column|no such column|no column named/i', $e->getMessage());
}

/** Preferencia salva do usuario logado ("auto" sem sessao, sem registro ou com a coluna ainda ausente). */
function tema_do_usuario(): string
{
    $uid = usuario_id();
    if (!$uid) {
        return 'auto';
    }
    try {
        $t = q_val('SELECT tema FROM usuarios WHERE id = ?', [$uid]);
    } catch (Throwable $e) {
        if (!tema_coluna_ausente($e)) {
            error_log('tema_do_usuario: ' . $e->getMessage()); // falha real do banco nao pode passar em silencio
        }
        return 'auto';
    }
    return tema_valido($t) ? (string) $t : 'auto';
}

/**
 * Grava a preferencia do usuario autenticado.
 * @throws InvalidArgumentException valor fora de auto|claro|escuro
 * @throws RuntimeException codigo 401 sem sessao; 503 coluna ainda nao existe no banco; 500 outra falha do banco
 */
function tema_salvar(string $tema): string
{
    if (!tema_valido($tema)) {
        throw new InvalidArgumentException('Tema inválido. Use auto, claro ou escuro.');
    }
    $uid = usuario_id();
    if (!$uid) {
        throw new RuntimeException('Sessão expirada. Recarregue a página e entre de novo.', 401);
    }
    try {
        q('UPDATE usuarios SET tema = ? WHERE id = ?', [$tema, $uid]);
    } catch (PDOException $e) {
        if (tema_coluna_ausente($e)) {
            throw new RuntimeException('Preferência de tema indisponível até o banco ser atualizado.', 503);
        }
        error_log('tema_salvar: ' . $e->getMessage());
        throw new RuntimeException('Não foi possível salvar o tema agora. Tente de novo.', 500);
    }
    return $tema;
}

/** Atributos do <html>: data-tema-pref (escolha) e data-tema (efetivo; em "auto" o script do <head> resolve). */
function tema_atributos_html(string $pref): string
{
    $pref = tema_valido($pref) ? $pref : 'auto';
    return ' data-tema-pref="' . e($pref) . '" data-tema="' . e($pref) . '"';
}

/** Script do <head>: resolve o tema antes da primeira pintura (autenticado: escolha pendente de gravacao > servidor; telas publicas/offline: localStorage; senao o sistema). */
function tema_script_head(bool $autenticado): string
{
    ob_start();
    ?>
<script>(function(){try{var r=document.documentElement,p=r.getAttribute('data-tema-pref')||'auto',srv=<?= $autenticado ? 'true' : 'false' ?>;
var l=localStorage.getItem('finTema'),pend=localStorage.getItem('finTemaPendente');
if(!srv){if(l==='auto'||l==='claro'||l==='escuro'){p=l}}
else if(pend==='auto'||pend==='claro'||pend==='escuro'){p=pend}
else{try{localStorage.setItem('finTema',p)}catch(e){}}
r.setAttribute('data-tema-pref',p);
r.setAttribute('data-tema',p==='auto'?(matchMedia('(prefers-color-scheme: dark)').matches?'escuro':'claro'):p)}catch(e){}})()</script>
<?php
    return trim((string) ob_get_clean());
}

/** Botao + menu do seletor (sem ids: a mesma marcacao aparece na navbar e no menu do usuario). Nas telas publicas nao ha data-tema-api: so localStorage. */
function tema_seletor_html(bool $autenticado, string $classe = ''): string
{
    $ops = ['auto' => 'Automático', 'claro' => 'Claro', 'escuro' => 'Escuro'];
    $h = '<div class="tema-seletor ' . e($classe) . '"' . ($autenticado ? ' data-tema-api="api_tema.php"' : '') . '>'
        . '<button type="button" class="tema-btn" aria-haspopup="menu" aria-expanded="false" aria-label="Tema: Automático">'
        . '<i class="fa fa-adjust" aria-hidden="true"></i><span class="tema-btn-rotulo">Tema</span></button>'
        . '<div class="tema-menu" role="menu" aria-label="Tema" hidden>';
    foreach ($ops as $v => $rot) {
        $h .= '<button type="button" role="menuitemradio" aria-checked="false" data-tema-op="' . $v . '"><span>' . $rot . '</span><i class="fa fa-check" aria-hidden="true"></i></button>';
    }
    return $h . '</div></div>';
}
