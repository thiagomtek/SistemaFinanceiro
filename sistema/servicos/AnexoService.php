<?php
declare(strict_types=1);

/* AnexoService: arquivos anexados a lancamentos (comprovantes). Guardados fora do DocumentRoot, por perfil. */

const ANEXO_TIPOS = [
    'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
    'webp' => 'image/webp', 'txt' => 'text/plain', 'csv' => 'text/csv',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
const ANEXO_MAX_BYTES = 5 * 1024 * 1024;
const ANEXO_MAX_TOTAL_BYTES = 200 * 1024 * 1024; // por perfil

function anexos_dir(): string
{
    return UPLOAD_DIR . '/anexos/' . perfil_id();
}

/** Anexa o arquivo enviado ($_FILES[...]) ao lancamento. Retorna o ID do anexo. */
function anexar_arquivo(int $lancamento_id, array $f): int
{
    if (!q_val('SELECT id FROM lancamentos WHERE id = ? AND perfil_id = ?', [$lancamento_id, perfil_id()])) {
        throw new InvalidArgumentException('Lançamento inválido para o anexo.');
    }
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Não foi possível receber o anexo.');
    }
    if ((int) ($f['size'] ?? 0) <= 0) {
        throw new InvalidArgumentException('O arquivo está vazio.');
    }
    if ($f['size'] > ANEXO_MAX_BYTES) {
        throw new InvalidArgumentException('Anexo muito grande (limite de 5 MB).');
    }
    $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
    if (!isset(ANEXO_TIPOS[$ext])) {
        throw new InvalidArgumentException('Tipo de anexo não permitido. Use PDF, imagem, TXT, CSV, XLSX ou DOCX.');
    }
    if (function_exists('finfo_open') && is_file((string) $f['tmp_name'])) {
        $fi = @finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = $fi ? (string) @finfo_file($fi, (string) $f['tmp_name']) : '';
        if ($fi) { @finfo_close($fi); }
        $permitidos = [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
            'txt' => ['text/plain', 'inode/x-empty'], 'csv' => ['text/plain', 'text/csv', 'text/x-csv', 'application/csv', 'inode/x-empty'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip-compressed'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed'],
        ];
        if ($mimeReal !== '' && isset($permitidos[$ext]) && !in_array($mimeReal, $permitidos[$ext], true)) {
            throw new InvalidArgumentException('O conteúdo do arquivo não corresponde à extensão .' . $ext . '.');
        }
    }
    $dir = anexos_dir();
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Não foi possível criar a pasta de anexos.');
    }
    $pid = perfil_id();
    $pdo = db();
    $sqlForUpd = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $iniciou = !$pdo->inTransaction();
    if ($iniciou) {
        $pdo->beginTransaction();
    }
    $destino = null;
    try {
        q_one('SELECT id FROM perfis WHERE id = ?' . $sqlForUpd, [$pid]);
        if ((int) q_val('SELECT COALESCE(SUM(tamanho), 0) FROM anexos WHERE perfil_id = ?', [$pid]) + (int) $f['size'] > ANEXO_MAX_TOTAL_BYTES) {
            throw new InvalidArgumentException('O limite de ' . (ANEXO_MAX_TOTAL_BYTES / 1048576) . ' MB de anexos foi atingido. Exclua anexos antigos.');
        }
        $arquivo = bin2hex(random_bytes(16)) . '.' . $ext;
        $destino = $dir . '/' . $arquivo;
        $ok = is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], $destino) : (PHP_SAPI === 'cli' && copy($f['tmp_name'], $destino));
        if (!$ok) {
            throw new RuntimeException('Falha ao gravar o anexo.');
        }
        $id = q_insert(
            'INSERT INTO anexos (perfil_id, lancamento_id, nome, arquivo, mime, tamanho) VALUES (?,?,?,?,?,?)',
            [$pid, $lancamento_id, mb_substr(basename((string) $f['name']), 0, 160), $arquivo, ANEXO_TIPOS[$ext], (int) $f['size']]
        );
        if ($iniciou) {
            $pdo->commit();
        }
        return $id;
    } catch (Throwable $t) {
        if ($iniciou && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($destino !== null && is_file($destino)) {
            @unlink($destino);
        }
        throw $t;
    }
}

/** @return array<int, array> lancamento_id => lista de anexos */
function anexos_de_lancamentos(array $ids): array
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $out = [];
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    foreach (q_all("SELECT id, lancamento_id, nome, tamanho FROM anexos WHERE perfil_id = ? AND lancamento_id IN ($marcas) ORDER BY id", array_merge([perfil_id()], $ids)) as $a) {
        $out[(int) $a['lancamento_id']][] = $a;
    }
    return $out;
}

function anexo_dados(int $id): ?array
{
    return q_one('SELECT * FROM anexos WHERE id = ? AND perfil_id = ?', [$id, perfil_id()]);
}

function anexo_excluir(int $id): bool
{
    $a = anexo_dados($id);
    if (!$a) {
        return false;
    }
    q('DELETE FROM anexos WHERE id = ? AND perfil_id = ?', [$id, perfil_id()]);
    $arq = basename((string) $a['arquivo']);
    if ($arq !== '' && $arq !== '.' && $arq !== '..') {
        @unlink(anexos_dir() . '/' . $arq);
    }
    return true;
}

/** Lista os nomes de arquivo em disco dos anexos de lancamentos (util antes de DELETE com cascata). */
function anexos_arquivos_de_lancamentos(array $lancamentoIds): array
{
    $ids = array_values(array_filter(array_map('intval', $lancamentoIds)));
    if (!$ids) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    return array_column(
        q_all("SELECT arquivo FROM anexos WHERE perfil_id = ? AND lancamento_id IN ($marcas)", array_merge([perfil_id()], $ids)),
        'arquivo'
    );
}

/** Remove fisicamente arquivos de anexo ja coletados (chamar apos commit da transacao). */
function anexos_apagar_arquivos_lista(array $arquivos): void
{
    foreach ($arquivos as $arq) {
        $base = basename((string) $arq);
        if ($base !== '' && $base !== '.' && $base !== '..') {
            @unlink(anexos_dir() . '/' . $base);
        }
    }
}

/** Apaga os arquivos dos anexos de lancamentos que serao excluidos (as linhas somem por cascata). */
function anexos_remover_arquivos(array $lancamentoIds): void
{
    anexos_apagar_arquivos_lista(anexos_arquivos_de_lancamentos($lancamentoIds));
}
