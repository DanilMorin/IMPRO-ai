<?php

// Импортирует статьи блога, выгруженные с impro.pro (Tilda), в инфоблок «Блог» через штатный API.
// Данные: blog/.tilda_import_data/articles.json (создаётся tests/blog_tilda_extract.cjs). Повторный запуск обновляет те же статьи.
// Запуск из консоли сервера или из админки («Командная PHP-строка», аргументы в $importArgs), см. blog_services_deploy.md.
$runFromAdmin = PHP_SAPI !== 'cli' && defined('B_PROLOG_INCLUDED') && B_PROLOG_INCLUDED === true
    && isset($USER) && $USER instanceof CUser && $USER->CanDoOperation('edit_php');
if (PHP_SAPI !== 'cli' && !$runFromAdmin) {
    http_response_code(404);
    exit;
}
if (!$runFromAdmin) {
    $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
    $_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/blog/.tilda_import.php';
    define('NO_KEEP_STATISTIC', true);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
}
$arguments = $runFromAdmin ? array_values((array)($importArgs ?? [])) : $argv;
if (!\Bitrix\Main\Loader::includeModule('iblock')) {
    throw new RuntimeException('The iblock module is unavailable.');
}
$iblockId = 6;
if (!CIBlock::GetList([], ['ID' => $iblockId, 'CODE' => 'blog'])->Fetch()) {
    throw new RuntimeException('Blog iblock #6 was not found.');
}
$blocksProperty = CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => 'BLOG_BLOCKS'])->Fetch();
if (!$blocksProperty || $blocksProperty['USER_TYPE'] !== 'HTML' || $blocksProperty['MULTIPLE'] !== 'Y') {
    throw new RuntimeException('Missing or incompatible property BLOG_BLOCKS; run blog/.blog_article_setup.php first.');
}
$articles = json_decode((string)file_get_contents(__DIR__ . '/.tilda_import_data/articles.json'), true);
if (!is_array($articles) || !$articles) {
    throw new RuntimeException('No articles in blog/.tilda_import_data/articles.json.');
}
$only = null;
$offset = 0;
$limit = null;
foreach ($arguments as $argument) {
    if (strpos($argument, '--only=') === 0) {
        $only = array_filter(explode(',', substr($argument, 7)));
    } elseif (strpos($argument, '--offset=') === 0) {
        $offset = max(0, (int)substr($argument, 9));
    } elseif (strpos($argument, '--limit=') === 0) {
        $limit = max(1, (int)substr($argument, 8));
    }
}
if ($only) {
    $articles = array_values(array_filter($articles, static function (array $article) use ($only): bool {
        return in_array($article['code'], $only, true);
    }));
}
// Порция статей: при запуске из админки весь импорт не укладывается в одно время выполнения запроса
$total = count($articles);
$articles = array_slice($articles, $offset, $limit);
// Рубрики Tilda -> значения списка «Теги» (CARD_TAGS) по названию. Проверка до записи: неизвестная рубрика останавливает порцию целиком
$tagIds = [];
$tagEnums = CIBlockPropertyEnum::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => $iblockId, 'CODE' => 'CARD_TAGS']);
while ($tagEnum = $tagEnums->Fetch()) {
    $tagIds[$tagEnum['VALUE']] = (int)$tagEnum['ID'];
}
foreach ($articles as $article) {
    foreach ((array)($article['tags'] ?? []) as $tag) {
        if (!isset($tagIds[$tag])) {
            throw new RuntimeException('Missing CARD_TAGS value «' . $tag . '» (article ' . $article['code'] . '); add it to the blog iblock property «Теги».');
        }
    }
}
// Для сверки: текст блоков без разметки, пробелов и маркеров «•», как у источника
$plain = static function (string $html): string {
    $html = preg_replace('~<br\s*/?>|</li>|</p>|</h2>~i', ' ', $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return preg_replace('/[\s\x{00a0}•]+/u', '', $text);
};
$done = 0;
foreach ($articles as $article) {
    $cover = $_SERVER['DOCUMENT_ROOT'] . '/' . $article['cover'];
    if (!is_file($cover)) {
        throw new RuntimeException('Missing cover: ' . $article['cover']);
    }
    $matches = CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId, '=CODE' => $article['code']], false, false, ['ID', 'XML_ID', 'PREVIEW_PICTURE']);
    $existing = $matches->Fetch();
    if ($matches->Fetch() || ($existing && $existing['XML_ID'] !== $article['xmlId'])) {
        throw new RuntimeException('The code is already used by another article: ' . $article['code']);
    }
    $fields = [
        'NAME' => $article['title'],
        'ACTIVE' => 'Y',
        'ACTIVE_FROM' => date('d.m.Y H:i:s', strtotime($article['date'])),
        'PREVIEW_TEXT' => $article['description'],
        'PREVIEW_TEXT_TYPE' => 'text',
        'DETAIL_TEXT' => '',
        'DETAIL_TEXT_TYPE' => 'html',
        // Вкладка «SEO» элемента: заголовок окна и описание страницы, как у статьи на impro.pro
        'IPROPERTY_TEMPLATES' => ['ELEMENT_META_TITLE' => $article['seoTitle'], 'ELEMENT_META_DESCRIPTION' => $article['description'], 'ELEMENT_META_KEYWORDS' => $article['keywords']],
    ];
    // Обложка загружается один раз: загруженную вручную картинку повторный запуск не заменяет
    if (!$existing || !$existing['PREVIEW_PICTURE']) {
        $fields['PREVIEW_PICTURE'] = CFile::MakeFileArray($cover);
    }
    $values = [];
    foreach ($article['blocks'] as $block) {
        // Заголовок раздела — в метке блока (описание значения), текст — в содержимом
        $values[] = ['VALUE' => ['TYPE' => 'HTML', 'TEXT' => $block['html']], 'DESCRIPTION' => $block['label']];
    }
    $element = new CIBlockElement();
    if ($existing) {
        $id = (int)$existing['ID'];
        if (!$element->Update($id, $fields)) {
            throw new RuntimeException($element->LAST_ERROR);
        }
    } else {
        $id = (int)$element->Add($fields + ['IBLOCK_ID' => $iblockId, 'CODE' => $article['code'], 'XML_ID' => $article['xmlId']]);
        if (!$id) {
            throw new RuntimeException($element->LAST_ERROR);
        }
    }
    $propertyValues = ['BLOG_BLOCKS' => $values];
    // Автор из подписи в шапке статьи; если подписи нет, поля автора, заполненные вручную, не трогаем
    if (($article['authorName'] ?? '') !== '') {
        $propertyValues['BLOG_AUTHOR_NAME'] = $article['authorName'];
        $propertyValues['BLOG_AUTHOR_ROLE'] = $article['authorRole'] ?? '';
    }
    // Теги из рубрик статьи на impro.pro; у статьи без рубрик теги, проставленные вручную, не трогаем
    if (!empty($article['tags'])) {
        $propertyValues['CARD_TAGS'] = array_map(static fn(string $tag): int => $tagIds[$tag], $article['tags']);
    }
    CIBlockElement::SetPropertyValuesEx($id, $iblockId, $propertyValues);
    // Проверка чтением: число блоков и совпадение текста с источником
    $stored = CIBlockElement::GetByID($id)->GetNextElement();
    $storedProperties = $stored->GetProperties();
    if (!empty($article['tags'])) {
        $storedTagIds = array_map('intval', (array)($storedProperties['CARD_TAGS']['VALUE_ENUM_ID'] ?? []));
        if (array_diff($propertyValues['CARD_TAGS'], $storedTagIds) || array_diff($storedTagIds, $propertyValues['CARD_TAGS'])) {
            throw new RuntimeException('Read-back check failed: tags of ' . $article['code']);
        }
    }
    $storedProperty = $storedProperties['BLOG_BLOCKS'];
    $storedValues = (array)($storedProperty['~VALUE'] ?? []);
    $storedHtml = '';
    foreach ($storedValues as $index => $value) {
        $storedHtml .= ' ' . htmlspecialcharsbx((string)($storedProperty['DESCRIPTION'][$index] ?? '')) . ' ' . (is_array($value) ? ($value['TEXT'] ?? '') : $value);
    }
    if (count($storedValues) !== count($article['blocks']) || $plain($storedHtml) !== $article['sourceText']) {
        $storedPlain = $plain($storedHtml);
        $position = 0;
        $limit = min(mb_strlen($storedPlain), mb_strlen($article['sourceText']));
        while ($position < $limit && mb_substr($storedPlain, $position, 1) === mb_substr($article['sourceText'], $position, 1)) {
            $position++;
        }
        throw new RuntimeException('Read-back check failed: ' . $article['code'] . ' (blocks ' . count($storedValues) . '/' . count($article['blocks'])
            . ', first difference at char ' . $position . ': stored «' . mb_substr($storedPlain, $position, 60) . '» source «' . mb_substr($article['sourceText'], $position, 60) . '»)');
    }
    $row = CIBlockElement::GetByID($id)->Fetch();
    if (!$row['PREVIEW_PICTURE']) {
        throw new RuntimeException('Cover was not saved: ' . $article['code']);
    }
    $done++;
    echo 'OK #' . $id . ' /blog/' . $article['code'] . '/ (' . count($storedValues) . " blocks)\n";
}
CIBlock::clearIblockTagCache($iblockId);
CBitrixComponent::clearComponentCache('bitrix:news.list', 's1');
CBitrixComponent::clearComponentCache('bitrix:news.detail', 's1');
echo 'PASS: ' . $done . " articles, text and blocks read back successfully.\n";
if ($offset + $done < $total) {
    echo 'NEXT: --offset=' . ($offset + $done) . ' (' . ($total - $offset - $done) . " articles left)\n";
}
