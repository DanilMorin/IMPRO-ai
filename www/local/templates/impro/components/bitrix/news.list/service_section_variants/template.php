<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$this->setFrameMode(true);
$sectionClass = htmlspecialcharsbx((string)($GLOBALS['serviceVariantsSectionClass'] ?? 'dev-vars'));
$itemClass = htmlspecialcharsbx((string)($GLOBALS['serviceVariantItemClass'] ?? 'dev-vars-item'));
if (empty($arResult['ITEMS'])) {
    return;
}
?>
<section class="<?=$sectionClass;?>">
    <?php foreach ($arResult['ITEMS'] as $item): ?>
        <?php
        $url = (string)($item['DETAIL_PAGE_URL'] ?? '');
        if ($url === '') {
            continue;
        }
        $price = $item['PROPERTIES']['MIN_PRICE']['VALUE'] ?? '';
        $cardLists = (array)($arParams['CARD_LISTS'] ?? []);
        $cardList = $cardLists[trim((string)$item['NAME'])] ?? [];
        $itemTitles = (array)($arParams['ITEM_TITLES'] ?? []);
        $itemTitle = $itemTitles[trim((string)$item['NAME'])] ?? $item['NAME'];
        ?>
        <a class="<?=$itemClass;?>" href="<?=htmlspecialcharsbx($url);?>">
            <div class="dev-vars-item-top">
                <div class="dev-vars-item-title"><?=htmlspecialcharsbx($itemTitle);?></div>
                    <?php if (trim((string)$item['PREVIEW_TEXT']) !== ''): ?>
                        <div class="dev-vars-item-desc"><?=nl2br(htmlspecialcharsbx($item['PREVIEW_TEXT']));?></div>
                    <?php endif; ?>
                    <?php if ($cardList): ?>
                        <ul class="project__card">
                            <?php foreach ($cardList as $cardLabel): ?>
                                <li class="project__card-item">
                                    <p class="t-caption-gray"><?=htmlspecialcharsbx($cardLabel);?></p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
            </div>
            <?php if ($price !== '' && $price !== null): ?>
                <div class="dev-vars-item-cost">
                    <div class="dev-vars-item-cost-title">Стоимость</div>
                    <div class="dev-vars-item-cost-val">от <?=formatCurrency($price);?></div>
                </div>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
    <?php if (($arParams['SHOW_INTEGRATION_CTA'] ?? 'N') === 'Y'): ?>
        <div class="dev-vars-item">
            <div class="dev-vars-item-top">
                <div class="dev-vars-item-title">Не нашли нужный сервис?</div>
                <div class="dev-vars-item-desc">Это далеко не весь список наших возможностей! Свяжитесь с нами и мы подберем лучшее решение для вашего сайта.</div>
            </div>
            <div class="dev-vars-item-cost">
                <a href="#form" class="booking-hero__button t-caption">
                    связаться с нами
                    <svg width="13" height="15" viewBox="0 0 13 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M2.92322 5.63466C3.51361 5.92168 4.11858 6.193 4.73813 6.44638C5.53747 6.77152 5.52532 7.81644 4.72355 8.13933C4.11615 8.38599 3.5209 8.64834 2.9378 8.92638C2.03156 9.35691 1.30512 10.0543 0.901804 10.9176C0.530076 11.7113 0.240954 12.541 0.0295799 13.355C-0.201231 14.2429 0.972262 14.8618 1.68899 14.2339C4.47816 11.7921 7.77026 9.65738 11.5386 8.1326C12.3403 7.80747 12.3403 6.76928 11.5386 6.44414C7.78241 4.91937 4.56563 2.68602 1.71329 0.248622C0.998987 -0.36353 -0.152639 0.241895 0.0660242 1.11864C0.277399 1.97072 0.561661 2.82504 0.935818 3.64573C1.32455 4.5023 2.03399 5.19966 2.92322 5.63466Z" fill="white" />
                    </svg>
                </a>
            </div>
        </div>
    <?php endif; ?>
</section>
