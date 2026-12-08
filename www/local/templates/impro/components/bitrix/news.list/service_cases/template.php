<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$this->setFrameMode(true);

if (empty($arResult['ITEMS']) && ($arParams['SHOW_EMPTY_FOOTER'] ?? 'N') !== 'Y') {
    return;
}
?>

<section class="<?=htmlspecialcharsbx((string)($arParams['WRAPPER_CLASS'] ?? 'cases cases--service-maket'));?>">
    <?php if (trim((string)($arParams['CASES_TITLE'] ?? '')) !== ''): ?>
        <div class="how-title container how-title--promo">
            <span class="how-title__text"><?=htmlspecialcharsbx($arParams['CASES_TITLE']);?></span>
        </div>
    <?php endif; ?>
    <div class="cases-list cases-list--static">
        <?php foreach ($arResult['ITEMS'] as $arItem): ?>
            <?php
            $this->AddEditAction(
                $arItem['ID'],
                $arItem['EDIT_LINK'],
                CIBlock::GetArrayByID($arItem['IBLOCK_ID'], 'ELEMENT_EDIT')
            );
            $this->AddDeleteAction(
                $arItem['ID'],
                $arItem['DELETE_LINK'],
                CIBlock::GetArrayByID($arItem['IBLOCK_ID'], 'ELEMENT_DELETE'),
                ['CONFIRM' => 'Будет удалена вся информация, связанная с этой записью. Продолжить?']
            );
            ?>
            <div
                class="cases-item cases-item--linked"
                id="<?=$this->GetEditAreaId($arItem['ID']);?>"
                data-id="<?=(int)$arItem['ID'];?>"
            >
                <?php if (!empty($arItem['PREVIEW_PICTURE']['SRC'])): ?>
                    <img
                        src="<?=htmlspecialcharsbx($arItem['PREVIEW_PICTURE']['SRC']);?>"
                        alt="<?=htmlspecialcharsbx($arItem['PREVIEW_PICTURE']['ALT'] ?? $arItem['NAME']);?>"
                        class="cases-item__bg"
                    />
                <?php endif; ?>

                <div class="cases-item__content">
                    <a
                        href="<?=htmlspecialcharsbx($arItem['DETAIL_PAGE_URL']);?>"
                        class="cases-item__card-link"
                        aria-label="<?=htmlspecialcharsbx($arItem['NAME']);?>"
                    ></a>
                    <div class="cases-item__top">
                        <?php if (!empty($arItem['PROPERTIES']['AREAS']['VALUE'])): ?>
                            <div class="cases-item__tags">
                                <?php foreach ((array)$arItem['PROPERTIES']['AREAS']['VALUE'] as $areaId): ?>
                                    <?php if (!isset($arResult['AREAS'][(int)$areaId])) continue; ?>
                                    <?php $area = $arResult['AREAS'][(int)$areaId]; ?>
                                    <a
                                        href="/cases/?case_subjects%5B0%5D=<?=rawurlencode($area['CODE']);?>"
                                        class="cases-item__tag"
                                    ><?=htmlspecialcharsbx($area['NAME']);?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="cases-item__nav">
                            <?php foreach ((array)($arItem['PROPERTIES']['ACHIEVEMENTS']['VALUE'] ?? []) as $achievementId): ?>
                                <?php
                                $achievement = $arResult['ACHIEVEMENTS'][(int)$achievementId] ?? null;
                                if (!$achievement || $achievement['ICON'] === '') continue;
                                ?>
                                <div class="cases-item__label">
                                    <img
                                        src="<?=htmlspecialcharsbx($achievement['ICON']);?>"
                                        alt="<?=htmlspecialcharsbx($achievement['NAME']);?>"
                                    />
                                </div>
                            <?php endforeach; ?>

                            <a
                                href="<?=htmlspecialcharsbx($arItem['DETAIL_PAGE_URL']);?>"
                                title="Подробнее"
                                class="cases-item__link"
                            >
                                <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/link.svg" alt="Подробнее" />
                            </a>
                        </div>
                    </div>

                    <div class="cases-item__bottom">
                        <div class="cases-item__category-wrap">
                            <?php foreach ((array)($arItem['PROPERTIES']['SUBJECTS']['VALUE'] ?? []) as $subjectId): ?>
                                <?php if (!isset($arResult['SUBJECTS'][(int)$subjectId])) continue; ?>
                                <?php $subject = $arResult['SUBJECTS'][(int)$subjectId]; ?>
                                <a
                                    href="/cases/?case_subjects%5B0%5D=<?=rawurlencode($subject['CODE']);?>"
                                    class="cases-item__category"
                                ><?=htmlspecialcharsbx($subject['NAME']);?></a>
                            <?php endforeach; ?>
                        </div>

                        <a
                            href="<?=htmlspecialcharsbx($arItem['DETAIL_PAGE_URL']);?>"
                            class="cases-item__name"
                        ><?=$arItem['NAME'];?></a>

                        <?php if (trim((string)$arItem['PREVIEW_TEXT']) !== ''): ?>
                            <div class="cases-item__desc"><?=$arItem['PREVIEW_TEXT'];?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="cases-item">
            <img
                src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/10-service-maket.png"
                alt=""
                class="cases-item__bg"
            />
            <div class="cases-item__content">
                <div class="cases-item__t">
                    <div class="cases-item__count">23+</div>
                    <div class="cases-item__project">Других проектов</div>
                </div>
                <div class="cases-item__b">
                    <div class="cases-item__b__photo">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/m4.webp" alt="" />
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/m5.webp" alt="" />
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/m1.webp" alt="" />
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/m2.webp" alt="" />
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/m3.webp" alt="" />
                    </div>
                    <a href="/cases/" class="btn cases-item__btn">
                        <span>Смотреть все</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
