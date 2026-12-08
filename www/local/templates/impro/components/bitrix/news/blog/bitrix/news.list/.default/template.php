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
$this->addExternalCss(SITE_TEMPLATE_PATH . '/assets/css/blog-list.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/assets/js/blog-list.js');

$sections = array();
$itemSections = array();
$allTags = array();
$itemTagsById = array();

$normalizeCardTags = function($arItem){
    $tagProperty = $arItem["DISPLAY_PROPERTIES"]["CARD_TAGS"] ?? array();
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
    $rsSections = CIBlockSection::GetList(
        array('SORT' => 'ASC', 'NAME' => 'ASC'),
        array('IBLOCK_ID' => $arParams['IBLOCK_ID'], 'ACTIVE' => 'Y'),
        false,
        array('ID', 'NAME', 'CODE', 'SECTION_PAGE_URL')
    );

    while($section = $rsSections->GetNext()){
        $filterCode = $section['CODE'] ?: 'section-'.$section['ID'];
        $sections[$section['ID']] = array(
            'NAME' => $section['NAME'],
            'CODE' => $filterCode,
            'URL' => $section['SECTION_PAGE_URL'],
        );
    }

    foreach($arResult['ITEMS'] as $arItem){
        $rsGroups = CIBlockElement::GetElementGroups($arItem['ID'], true, array('ID', 'NAME', 'CODE', 'SECTION_PAGE_URL'));
        while($group = $rsGroups->GetNext()){
            $filterCode = $group['CODE'] ?: 'section-'.$group['ID'];

            if(!isset($sections[$group['ID']])){
                $sections[$group['ID']] = array(
                    'NAME' => $group['NAME'],
                    'CODE' => $filterCode,
                    'URL' => $group['SECTION_PAGE_URL'],
                );
            }

            $itemSections[$arItem['ID']][] = array(
                'NAME' => $group['NAME'],
                'CODE' => $filterCode,
                'URL' => $group['SECTION_PAGE_URL'],
            );
        }
    }

    $rsTagEnums = CIBlockPropertyEnum::GetList(
        array('SORT' => 'ASC', 'VALUE' => 'ASC'),
        array('IBLOCK_ID' => $arParams['IBLOCK_ID'], 'CODE' => 'CARD_TAGS')
    );

    while($tagEnum = $rsTagEnums->GetNext()){
        $tagCode = trim($tagEnum['XML_ID']);
        $tagName = trim($tagEnum['VALUE']);

        if($tagName === ''){
            continue;
        }

        if($tagCode === ''){
            $tagCode = CUtil::translit($tagName, 'ru', array(
                'replace_space' => '-',
                'replace_other' => '-',
            ));
        }

        $allTags[$tagCode] = array(
            'NAME' => $tagName,
            'CODE' => $tagCode,
        );
    }
}

foreach($arResult['ITEMS'] as $arItem){
    $itemTagsById[$arItem['ID']] = $normalizeCardTags($arItem);

    foreach($itemTagsById[$arItem['ID']] as $tag){
        if(!isset($allTags[$tag['CODE']])){
            $allTags[$tag['CODE']] = $tag;
        }
    }
}

$selectedBlogTags = $_GET["blog_tags"] ?? array();

if(!is_array($selectedBlogTags)){
    $selectedBlogTags = array($selectedBlogTags);
}

$selectedBlogTags = array_values(array_unique(array_filter(array_map(function($tag){
    $tag = trim((string)$tag);
    return preg_match('/^[a-z0-9_-]+$/i', $tag) ? $tag : '';
}, $selectedBlogTags))));

$buildBlogFilterUrl = function(array $tags) use ($APPLICATION){
    $tags = array_values(array_unique(array_filter($tags)));
    $url = $APPLICATION->GetCurPage(false);

    if(!$tags){
        return $url;
    }

    return $url.'?'.http_build_query(array('blog_tags' => $tags));
};

// Следующая страница списка с теми же тегами: ссылка «Показать ещё», её подгружает script.js при прокрутке
$nextPageUrl = '';
$navResult = $arResult['NAV_RESULT'] ?? null;
if(is_object($navResult) && $navResult->NavPageNomer < $navResult->NavPageCount){
    $pageParam = 'PAGEN_'.$navResult->NavNum;
    $nextPageUrl = $APPLICATION->GetCurPageParam($pageParam.'='.($navResult->NavPageNomer + 1), array($pageParam));
}
?>

<section class="hero small-hero">
    <div class="hero__c container hero__c--subpage">
        <div class="hero__main hero__main--subpage">
            <? $APPLICATION->IncludeComponent("bitrix:breadcrumb", "blog", array(
				"START_FROM" => "0",
				"PATH" => "",
				"SITE_ID" => "s1",
                "SHOW_SITE_NAME" => "N"
			)); ?>

            <div class="hero__tags tags hero__tags--subpage"></div>
            <div class="hero__h1__wrap">
                <h1 class="hero__h1 animate-custom-7 wow">Делимся многолетним опытом в&nbsp;полезных статьях</h1>
            </div>
        </div>
    </div>
</section>

<?if($allTags):?>
<section class="nav-blog">
    <div class="nav-blog__wrapper container" data-blog-filter-nav>
        <a class="nav-blog__item<?=!$selectedBlogTags ? ' active' : '';?>" href="<?=htmlspecialcharsbx($buildBlogFilterUrl(array()));?>" data-filter="all" aria-pressed="<?=!$selectedBlogTags ? 'true' : 'false';?>">Все</a>
        <?foreach($allTags as $tag):?>
            <?
            $isSelected = in_array($tag['CODE'], $selectedBlogTags, true);
            $nextSelectedTags = $isSelected
                ? array_values(array_diff($selectedBlogTags, array($tag['CODE'])))
                : array_merge($selectedBlogTags, array($tag['CODE']));
            ?>
            <a class="nav-blog__item<?=$isSelected ? ' active' : '';?>" href="<?=htmlspecialcharsbx($buildBlogFilterUrl($nextSelectedTags));?>" data-filter="<?=htmlspecialcharsbx($tag['CODE']);?>" aria-pressed="<?=$isSelected ? 'true' : 'false';?>">
                <?=htmlspecialcharsbx($tag['NAME']);?>
            </a>
        <?endforeach;?>
    </div>
</section>
<?endif;?>

<section class="cases blogs">
    <div class="cases-list cases-list--static" data-blog-list>
        <?foreach($arResult['ITEMS'] as $arItem):?>
            <?
            $this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
            $this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));

            $tags = $itemTagsById[$arItem['ID']] ?? array();
            $filterList = array_map(function($tag){
                return $tag["CODE"];
            }, $tags);
            $picture = is_array($arItem['PREVIEW_PICTURE']) ? $arItem['PREVIEW_PICTURE'] : array();
            $pictureSrc = $picture['SRC'] ?? '';
            $pictureAlt = ($picture['ALT'] ?? '') ?: $arItem['NAME'];
            ?>
        <div class="cases-item" id="<?=$this->GetEditAreaId($arItem['ID']);?>" data-filter-list="<?=htmlspecialcharsbx(implode(' ', $filterList));?>">
            <?if($pictureSrc):?>
            <img src="<?=$pictureSrc;?>" alt="<?=htmlspecialcharsbx($pictureAlt);?>" class="cases-item__bg">
            <?else:?>
            <img class="cases-item__bg" alt="">
            <?endif;?>
            <div class="cases-item__content">
                <a href="<?=$arItem['DETAIL_PAGE_URL'];?>" class="cases-item__back-link" aria-label="<?=htmlspecialcharsbx($arItem['NAME']);?>"></a>
                <div class="cases-item__top">
                    <div class="cases-item__tags">
                        <?foreach($tags as $tag):?>
                        <a class="cases-item__tag" data-filter="<?=htmlspecialcharsbx($tag['CODE']);?>"><?=htmlspecialcharsbx($tag['NAME']);?></a>
                        <?endforeach;?>
                    </div>
                    <div class="cases-item__nav">
                        <a href="<?=$arItem['DETAIL_PAGE_URL'];?>" class="cases-item__link" aria-label="<?=htmlspecialcharsbx($arItem['NAME']);?>">
                            <img src="<?=SITE_TEMPLATE_PATH;?>/assets/img/cases/link.svg" alt="">
                        </a>
                    </div>
                </div>
                <div class="cases-item__bottom">
                    <p class="cases-item__desc"><?=$arItem['NAME'];?></p>
                </div>
            </div>
        </div>
        <?endforeach;?>
    </div>

    <?if($arParams["DISPLAY_BOTTOM_PAGER"] && $nextPageUrl):?>
    <div class="blogs__more container">
        <a class="btn blogs__more-btn" href="<?=htmlspecialcharsbx($nextPageUrl);?>" data-blog-more><span>Показать ещё</span></a>
    </div>
    <?endif;?>
</section>
