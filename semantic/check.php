<?php

use Alver\Impro\AiAssistant\SemanticSearch;

if (PHP_SAPI !== 'cli') {
    exit;
}

chdir(__DIR__);
require_once __DIR__ . '/vendor/autoload.php';
$web = require __DIR__ . '/web-root.php';
require_once $web . '/local/modules/impro.aiassistant/src/SemanticSearch.php';

printf("PHP %s, %s %s, ffi.enable=%s\n", PHP_VERSION, PHP_OS_FAMILY, php_uname('m'), ini_get('ffi.enable'));
if (PHP_OS_FAMILY !== 'Linux' || php_uname('m') !== 'x86_64') {
    throw new RuntimeException('SentencePiece requires Linux x86_64');
}
foreach (['ffi', 'mbstring', 'pdo_sqlite', 'curl', 'phar'] as $extension) {
    if (!extension_loaded($extension)) {
        throw new RuntimeException("Missing PHP extension: $extension");
    }
}
FFI::cdef('int abs(int);');

if (($argv[1] ?? '') === '--install') {
    OnnxRuntime\Vendor::check();
    Textualization\SentencePiece\Vendor::check();
    Textualization\Ropherta\Tokenizer\Vendor::check();
    Textualization\SentenceTransphormers\Vendor::check(true);
}

$model = Textualization\SentenceTransphormers\Vendor::model();
if (!is_file($model) || hash_file('sha256', $model) !== 'ca456c06b3a9505ddfd9131408916dd79290368331e7d76bb621f1cba6bc8665') {
    throw new RuntimeException('Missing or incorrect multilingual-e5-small model');
}

$start = microtime(true);
$query = SemanticSearch::query('Техподдержка сайта');
if (count($query) !== 384) {
    throw new RuntimeException('E5 subprocess failed. Check proc_open, IMPRO_E5_PHP, ldd and CLI permissions.');
}
printf("OK: 384 dimensions, %.2f s\n", microtime(true) - $start);
