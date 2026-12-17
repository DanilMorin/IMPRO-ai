<?php

if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__);
foreach (['public_html', 'www'] as $directory) {
    if (is_file("$root/$directory/local/modules/impro.aiassistant/src/KnowledgeSearch.php")) {
        return "$root/$directory";
    }
}
throw new RuntimeException('Expected impro.aiassistant in public_html or www next to semantic');
