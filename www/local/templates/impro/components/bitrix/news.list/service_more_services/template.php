<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$this->setFrameMode(true);

if (empty($arResult['ITEMS'])) {
    return;
}
?>

<section class="more-service">
    <div class="more-service-title container">
        Чем можем <br class="pc-hidden" />
        помочь еще?
    </div>

    <div class="more-service-content">
        <?php foreach ($arResult['ITEMS'] as $item): ?>
            <a
                href="<?=htmlspecialcharsbx($item['ITEM_LINK']);?>"
                class="more-service-item wow fadeInRight"
            >
                <div class="container">
                    <?php if ($item['ITEM_TITLE']['TEXT'] !== ''): ?>
                        <div class="more-service-item-title">
                            <?php if ($item['ITEM_TITLE']['TYPE'] === 'HTML'): ?>
                                <?=$item['ITEM_TITLE']['TEXT'];?>
                            <?php else: ?>
                                <?=nl2br(htmlspecialcharsbx($item['ITEM_TITLE']['TEXT']));?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($item['ITEM_DESC']['TEXT'] !== ''): ?>
                        <div class="more-service-item-desc">
                            <?php if ($item['ITEM_DESC']['TYPE'] === 'HTML'): ?>
                                <?=$item['ITEM_DESC']['TEXT'];?>
                            <?php else: ?>
                                <?=nl2br(htmlspecialcharsbx($item['ITEM_DESC']['TEXT']));?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <button class="more-service-item-btn" type="button" tabindex="-1" aria-hidden="true"></button>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
