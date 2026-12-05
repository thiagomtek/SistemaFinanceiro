<?php
/**
 * Extrai blocos <script> inline de arquivos PHP, neutralizando tags PHP
 * para validacao de sintaxe JavaScript via `node --check`.
 *
 * Compativel com PHP 7.4+.
 * Uso: php tools/ci/extrair_js_embutido.php <dir_saida> [arquivo1.php ...]
 */

declare(strict_types=1);

if ($argc < 2 || trim($argv[1]) === '') {
    fwrite(STDERR, "Uso: php tools/ci/extrair_js_embutido.php <dir_saida> [arquivos...]\n");
    exit(1);
}

$dirSaida = rtrim($argv[1], '/');
if (!is_dir($dirSaida)) {
    if (!@mkdir($dirSaida, 0777, true) && !is_dir($dirSaida)) {
        fwrite(STDERR, "ERRO: nao foi possivel criar diretorio de saida: {$dirSaida}\n");
        exit(1);
    }
}

if ($argc > 2) {
    $arquivos = array_slice($argv, 2);
} else {
    $arquivos = [];
    if (is_dir('sistema')) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator('sistema', FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $info) {
            if ($info->isFile() && strtolower($info->getExtension()) === 'php') {
                $arquivos[] = str_replace('\\', '/', $info->getPathname());
            }
        }
    }
    sort($arquivos, SORT_STRING);
}

$tiposJsValidos = [
    '',
    'text/javascript',
    'application/javascript',
    'module',
];

$manifestLinhas = [];
$totalBlocos = 0;

foreach ($arquivos as $arquivo) {
    if (!is_file($arquivo) || !is_readable($arquivo)) {
        fwrite(STDERR, "ERRO: arquivo nao encontrado ou ilegivel: {$arquivo}\n");
        exit(1);
    }

    $conteudo = file_get_contents($arquivo);
    if ($conteudo === false) {
        fwrite(STDERR, "ERRO: falha ao ler arquivo: {$arquivo}\n");
        exit(1);
    }

    if (!preg_match_all('/<script\b((?:<\?.*?\?>|[^>])*)>(.*?)<\/script>/is', $conteudo, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        continue;
    }

    $blocoIdx = 0;
    foreach ($matches as $m) {
        $attrs = $m[1][0];
        $corpo = $m[2][0];
        $offsetCorpo = (int) $m[2][1];

        // Ignora scripts externos (<script src=...>), sem confundir com data-src=
        if (preg_match('/(?:^|\s)src\s*=/i', $attrs)) {
            continue;
        }

        // Ignora tipos nao-JavaScript (ex.: application/json, application/ld+json)
        $tipo = '';
        if (preg_match('/(?:^|\s)type\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $tm)) {
            $tipoBruto = '';
            if (isset($tm[1]) && $tm[1] !== '') {
                $tipoBruto = $tm[1];
            } elseif (isset($tm[2]) && $tm[2] !== '') {
                $tipoBruto = $tm[2];
            } elseif (isset($tm[3]) && $tm[3] !== '') {
                $tipoBruto = $tm[3];
            }
            $tipo = strtolower(trim($tipoBruto));
            if (!in_array($tipo, $tiposJsValidos, true)) {
                continue;
            }
        }

        $blocoIdx++;
        $totalBlocos++;

        // Neutraliza tags PHP preservando o numero de quebras de linha
        $js = preg_replace_callback('/<\?=.*?\?>/s', function ($tag) {
            return 'null' . str_repeat("\n", substr_count($tag[0], "\n"));
        }, $corpo);
        if ($js === null) {
            fwrite(STDERR, "ERRO PCRE ao neutralizar tags <?= em {$arquivo}\n");
            exit(1);
        }

        $js = preg_replace_callback('/<\?php\b.*?\?>/is', function ($tag) {
            return '/*php*/' . str_repeat("\n", substr_count($tag[0], "\n"));
        }, $js);
        if ($js === null) {
            fwrite(STDERR, "ERRO PCRE ao neutralizar tags <?php em {$arquivo}\n");
            exit(1);
        }

        $linhaInicio = substr_count(substr($conteudo, 0, $offsetCorpo), "\n") + 1;
        $paddingLinhas = $linhaInicio > 1 ? str_repeat("\n", $linhaInicio - 1) : '';

        $ext = ($tipo === 'module') ? '.mjs' : '.js';
        $nomeSeguro = preg_replace('/[^A-Za-z0-9._-]+/', '__', ltrim($arquivo, '/'));
        $caminhoSaida = $dirSaida . '/' . $nomeSeguro . '.bloco_' . $blocoIdx . $ext;

        if (file_put_contents($caminhoSaida, $paddingLinhas . $js) === false) {
            fwrite(STDERR, "ERRO: falha ao gravar bloco extraido: {$caminhoSaida}\n");
            exit(1);
        }

        $manifestLinhas[] = $caminhoSaida . "\t" . $arquivo . "\t" . $blocoIdx . "\t" . $linhaInicio;
    }
}

$manifestArquivo = $dirSaida . '/manifest.tsv';
$conteudoManifest = empty($manifestLinhas) ? '' : (implode("\n", $manifestLinhas) . "\n");
if (file_put_contents($manifestArquivo, $conteudoManifest) === false) {
    fwrite(STDERR, "ERRO: falha ao gravar manifesto: {$manifestArquivo}\n");
    exit(1);
}
