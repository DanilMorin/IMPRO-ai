<?php

use Textualization\SentenceTransphormers\SentenceXLMRopherta;

if (PHP_SAPI !== 'cli') {
    exit;
}

error_reporting(E_ALL & ~E_DEPRECATED);
$standalone = realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__;
// Some upstream classes resolve vendor/autoload.php relative to the working directory.
chdir(__DIR__);
require_once __DIR__ . '/vendor/autoload.php';

function e5(): SentenceXLMRopherta
{
    static $model;
    return $model ??= new class extends SentenceXLMRopherta {
        public function __construct()
        {
            $this->input_size = 512;
            $this->model = new OnnxRuntime\Model(
                Textualization\SentenceTransphormers\Vendor::model(),
                intraOpNumThreads: 1,
            );
            $this->xlmTokenizer = new Textualization\Ropherta\XLMTokenizer();
        }
    };
}

function encodeQuery(string $text): array
{
    // Keep the subject for retrieval. The complete question still goes to DeepSeek.
    $subject = preg_replace('/^who (?:is responsible for|handles|takes care of)\s+(.+?)\??$/iu', '$1', trim($text));
    return e5()->_encode_query(mb_substr($subject, 0, 500));
}

if ($standalone) {
    // Avoid loading multiple copies of the 470 MB model during a burst of chat requests.
    $lock = fopen(__FILE__, 'r');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        exit(1);
    }
    echo pack('g*', ...encodeQuery(stream_get_contents(STDIN)));
}
