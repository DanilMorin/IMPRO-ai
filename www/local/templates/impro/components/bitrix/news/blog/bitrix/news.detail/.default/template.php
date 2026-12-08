<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);
$this->addExternalCss(SITE_TEMPLATE_PATH . '/assets/css/blog-article.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/assets/js/blog-article.js');

$articleBlocks = \Alver\Impro\BlogArticle::getBlocks($arResult['PROPERTIES']['BLOG_BLOCKS'] ?? []);
$authorName = trim((string)($arResult['PROPERTIES']['BLOG_AUTHOR_NAME']['~VALUE'] ?? $arResult['PROPERTIES']['BLOG_AUTHOR_NAME']['VALUE'] ?? ''));
$authorRole = trim((string)($arResult['PROPERTIES']['BLOG_AUTHOR_ROLE']['~VALUE'] ?? $arResult['PROPERTIES']['BLOG_AUTHOR_ROLE']['VALUE'] ?? ''));
$authorPhotoId = (int)($arResult['PROPERTIES']['BLOG_AUTHOR_PHOTO']['VALUE'] ?? 0);
$authorPhoto = $authorName !== '' && $authorPhotoId ? CFile::GetFileArray($authorPhotoId) : false;
$lead = \Alver\Impro\BlogArticle::renderValue([
    'TEXT' => $arResult['~PREVIEW_TEXT'] ?? $arResult['PREVIEW_TEXT'] ?? '',
    'TYPE' => $arResult['PREVIEW_TEXT_TYPE'] ?? 'TEXT',
]);
$detailText = \Alver\Impro\BlogArticle::renderValue([
    'TEXT' => $arResult['~DETAIL_TEXT'] ?? $arResult['DETAIL_TEXT'] ?? '',
    'TYPE' => $arResult['DETAIL_TEXT_TYPE'] ?? 'TEXT',
]);

$sections = array();
$sectionIds = array();
$relatedItems = array();
$cardTags = array();

$normalizeCardTags = function($tagProperty){
    $tagValues = $tagProperty["VALUE"] ?? array();
    $tagCodes = $tagProperty["VALUE_XML_ID"] ?? array();

    if(!is_array($tagValues)){
        $tagValues = array($tagValues);
    }

    if(!is_array($tagCodes)){
        $tagCodes = array($tagCodes);
    }

    $tags = array();
    foreach($tagValues as $tagIndex => $tagValue){
        if(is_array($tagValue)){
            $tagName = $tagValue["VALUE"] ?? ($tagValue["NAME"] ?? "");
            $tagCode = $tagValue["XML_ID"] ?? ($tagValue["CODE"] ?? "");
        } else {
            $tagName = $tagValue;
            $tagCode = $tagCodes[$tagIndex] ?? "";
        }

        $tagName = trim($tagName);
        $tagCode = trim($tagCode);

        if($tagName === ""){
            continue;
        }

        if($tagCode === ""){
            $tagCode = CUtil::translit($tagName, "ru", array(
                "replace_space" => "-",
                "replace_other" => "-",
            ));
        }

        $tags[] = array(
            "NAME" => $tagName,
            "CODE" => $tagCode,
        );
    }

    return $tags;
};

if(CModule::IncludeModule('iblock')){
    $rsGroups = CIBlockElement::GetElementGroups($arResult['ID'], true, array('ID', 'NAME', 'CODE', 'SECTION_PAGE_URL'));

    while($group = $rsGroups->GetNext()){
        $sectionIds[] = $group['ID'];
        $sections[] = array(
            'ID' => $group['ID'],
            'NAME' => $group['NAME'],
            'CODE' => $group['CODE'] ?: 'section-'.$group['ID'],
            'URL' => $group['SECTION_PAGE_URL'],
        );
    }

    $relatedFilter = array(
        'IBLOCK_ID' => $arResult['IBLOCK_ID'],
        'ACTIVE' => 'Y',
        'ACTIVE_DATE' => 'Y',
        'CHECK_PERMISSIONS' => 'Y',
        '!ID' => $arResult['ID'],
    );

    if($sectionIds){
        $relatedFilter['SECTION_ID'] = $sectionIds;
        $relatedFilter['INCLUDE_SUBSECTIONS'] = 'Y';
    }

    $rsRelated = CIBlockElement::GetList(
        array('ACTIVE_FROM' => 'DESC', 'SORT' => 'ASC'),
        $relatedFilter,
        false,
        array('nTopCount' => 4),
        array('ID', 'IBLOCK_ID', 'NAME', 'CODE', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'ACTIVE_FROM')
    );

    while($item = $rsRelated->GetNext()){
        $relatedItems[$item['ID']] = $item;
    }

    if(count($relatedItems) < 4){
        $rsRelated = CIBlockElement::GetList(
            array('ACTIVE_FROM' => 'DESC', 'SORT' => 'ASC'),
            array(
                'IBLOCK_ID' => $arResult['IBLOCK_ID'],
                'ACTIVE' => 'Y',
                'ACTIVE_DATE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
                '!ID' => array_merge(array($arResult['ID']), array_keys($relatedItems)),
            ),
            false,
            array('nTopCount' => 4 - count($relatedItems)),
            array('ID', 'IBLOCK_ID', 'NAME', 'CODE', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'ACTIVE_FROM')
        );

        while($item = $rsRelated->GetNext()){
            $relatedItems[$item['ID']] = $item;
        }
    }

    if(isset($arResult["DISPLAY_PROPERTIES"]["CARD_TAGS"])){
        $cardTags = $normalizeCardTags($arResult["DISPLAY_PROPERTIES"]["CARD_TAGS"]);
    } elseif(isset($arResult["PROPERTIES"]["CARD_TAGS"])){
        $cardTags = $normalizeCardTags($arResult["PROPERTIES"]["CARD_TAGS"]);
    }

    if(!$cardTags){
        $tagProperty = array(
            "VALUE" => array(),
            "VALUE_XML_ID" => array(),
        );

        $rsCardTags = CIBlockElement::GetProperty(
            $arResult["IBLOCK_ID"],
            $arResult["ID"],
            array("sort" => "asc"),
            array("CODE" => "CARD_TAGS")
        );

        while($property = $rsCardTags->Fetch()){
            if($property["VALUE"] === "" || $property["VALUE"] === null){
                continue;
            }

            $tagProperty["VALUE"][] = $property["VALUE_ENUM"] ?: $property["VALUE"];
            $tagProperty["VALUE_XML_ID"][] = $property["VALUE_XML_ID"] ?: "";
        }

        $cardTags = $normalizeCardTags($tagProperty);
    }
}

$mainSection = $sections[0] ?? null;
$date = $arResult['DISPLAY_ACTIVE_FROM'] ?: '';
$picture = is_array($arResult['DETAIL_PICTURE'] ?? null) ? $arResult['DETAIL_PICTURE'] : ($arResult['PREVIEW_PICTURE'] ?? null);
$pictureSrc = is_array($picture) ? ($picture['SRC'] ?? '') : '';
$pictureAlt = is_array($picture) ? (($picture['ALT'] ?? '') ?: $arResult['NAME']) : $arResult['NAME'];
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 80) === 443;
$pageUrl = ($isHttps ? 'https://' : 'http://').SITE_SERVER_NAME.$APPLICATION->GetCurPage(false);
$encodedUrl = urlencode($pageUrl);
$encodedTitle = urlencode($arResult['NAME']);
$buildBlogTagUrl = function($tagCode){
    return '/blog/?'.http_build_query(array('blog_tags' => array($tagCode)));
};
?>

<div class="blog-article">
<section class="hero small-hero blog-article__hero">
    <div class="hero__c container hero__c--subpage">
        <div class="hero__main hero__main--subpage">
            <ul class="breadcrumbs">
                <li><a href="/">Главная</a></li>
                <li><a href="/blog/">Блог</a></li>
                <li><span><?=htmlspecialcharsbx($cardTags[0]['NAME'] ?? ($arResult['~NAME'] ?? $arResult['NAME']));?></span></li>
            </ul>

            <h1 class="blog-article__title t-title"><?=htmlspecialcharsbx($arResult['~NAME'] ?? $arResult['NAME']);?></h1>
            <?if($arParams['DISPLAY_PREVIEW_TEXT'] !== 'N' && \Alver\Impro\BlogArticle::hasContent($lead)):?>
            <div class="blog-article__lead"><?=$lead;?></div>
            <?endif;?>
            <?if($authorName !== '' || ($arParams['DISPLAY_DATE'] !== 'N' && $date) || $cardTags):?>
            <div class="blog-article__meta">
                <?if($authorName !== ''):?>
                    <?include __DIR__ . '/author.php';?>
                <?endif;?>
                <?if($arParams['DISPLAY_DATE'] !== 'N' && $date):?>
                    <span class="blog-article__date"><?=htmlspecialcharsbx($date);?></span>
                <?endif;?>
                <?if($cardTags):?>
                <div class="blog-article__tags">
                    <?foreach($cardTags as $tag):?>
                    <a class="blog-article__label" href="<?=htmlspecialcharsbx($buildBlogTagUrl($tag['CODE']));?>"><?=htmlspecialcharsbx($tag['NAME']);?></a>
                    <?endforeach;?>
                </div>
                <?endif;?>
            </div>
            <?endif;?>
        </div>
    </div>
</section>

<?if($arParams['DISPLAY_PICTURE'] !== 'N' && $pictureSrc):?>
<div class="blog-article__cover">
    <img src="<?=htmlspecialcharsbx($pictureSrc);?>" alt="<?=htmlspecialcharsbx($pictureAlt);?>" fetchpriority="high">
</div>
<?endif;?>

<div class="blog-article__main">
    <?if($articleBlocks):?>
    <article class="blog-article__body">
        <?foreach($articleBlocks as $block):?>
        <section class="blog-article__block<?=$block['WIDE'] ? ' blog-article__block--wide' : '';?>">
            <?if($block['LABEL'] !== ''):?>
            <div class="blog-article__aside"><span class="blog-article__label"><?=htmlspecialcharsbx($block['LABEL']);?></span></div>
            <?endif;?>
            <div class="blog-article__content"><?=$block['HTML'];?></div>
        </section>
        <?endforeach;?>
    </article>
    <?elseif(\Alver\Impro\BlogArticle::hasContent($detailText)):?>
    <article class="blog-article__body">
        <div class="blog-article__block">
            <div class="blog-article__content">
                <?if(!empty($arResult['NAV_RESULT'])):?>
                    <?if($arParams['DISPLAY_TOP_PAGER'] === 'Y'):?><?=$arResult['NAV_STRING'];?><?endif;?>
                    <?=$arResult['NAV_TEXT'];?>
                    <?if($arParams['DISPLAY_BOTTOM_PAGER'] === 'Y'):?><?=$arResult['NAV_STRING'];?><?endif;?>
                <?else:?><?=$detailText;?><?endif;?>
            </div>
        </div>
    </article>
    <?endif;?>
    <?if($authorName !== ''):?>
    <div class="blog-article__signature"><?include __DIR__ . '/author.php';?></div>
    <?endif;?>

    <div class="article-text__tags">
        <?if($cardTags):?>
        <div class="article-text__info">
            <span>Теги:</span>
            <?foreach($cardTags as $tag):?>
            <a href="<?=htmlspecialcharsbx($buildBlogTagUrl($tag['CODE']));?>" class="nav-blog__item active article-info__type" data-filter="<?=htmlspecialcharsbx($tag['CODE']);?>"><?=htmlspecialcharsbx($tag['NAME']);?></a>
            <?endforeach;?>
        </div>
        <?endif;?>
        <div class="article-text__networks">
            <span>Поделиться:</span>
            <div class="article-text__networks-icons">
                <a href="https://t.me/share/url?url=<?=$encodedUrl;?>&text=<?=$encodedTitle;?>" target="_blank" rel="nofollow noopener" class="tg" aria-label="Поделиться в Telegram"></a>
                <a href="https://api.whatsapp.com/send?text=<?=$encodedTitle;?>%20<?=$encodedUrl;?>" target="_blank" rel="nofollow noopener" class="wa" aria-label="Поделиться в WhatsApp"></a>
                <a href="https://vk.com/share.php?url=<?=$encodedUrl;?>&title=<?=$encodedTitle;?>" target="_blank" rel="nofollow noopener" class="vk" aria-label="Поделиться во ВКонтакте"></a>
                <a href="<?=htmlspecialcharsbx($pageUrl);?>" class="copy" data-copy-url="<?=htmlspecialcharsbx($pageUrl);?>" aria-label="Скопировать ссылку"></a>
            </div>
        </div>
    </div>
</div>

<?if($relatedItems):?>
<section class="blog articles-slider">
    <div class="container blog__c" style="overflow: hidden">
        <div class="blog__title">
            <p>Похожие статьи</p>
            <div class="blog__btn">
                <button class="blog__left" type="button" aria-label="Предыдущая статья"></button>
                <button class="blog__right" type="button" aria-label="Следующая статья"></button>
                <a href="/blog/" class="btn blog-article__all"><span>Все статьи</span></a>
            </div>
        </div>

        <div class="blog-article__related-list">
            <?foreach($relatedItems as $item):?>
                <?
                $itemPicture = $item['PREVIEW_PICTURE'] ? CFile::GetFileArray($item['PREVIEW_PICTURE']) : null;
                $itemPictureSrc = $itemPicture['SRC'] ?? '';
                $itemPictureAlt = ($itemPicture['ALT'] ?? '') ?: $item['NAME'];
                ?>
            <div class="blog-card-wrapper">
                <a href="<?=$item['DETAIL_PAGE_URL'];?>" class="blog-card">
                    <?if($itemPictureSrc):?>
                    <span class="blog-card-preview">
                        <img src="<?=$itemPictureSrc;?>" alt="<?=htmlspecialcharsbx($itemPictureAlt);?>">
                    </span>
                    <?endif;?>
                    <?if($item['ACTIVE_FROM']):?>
                    <span class="blog-card-date"><?=ConvertDateTime($item['ACTIVE_FROM'], 'DD.MM.YYYY');?></span>
                    <?endif;?>
                    <span class="blog-card-title"><?=htmlspecialcharsbx($item['~NAME'] ?? $item['NAME']);?></span>
                </a>
            </div>
            <?endforeach;?>
        </div>
    </div>
</section>
<?endif;?>

</div>
