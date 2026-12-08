<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$this->setFrameMode(true);

if (empty($arResult['ITEMS'])) {
    return;
}
?>

<section class="stages">
    <div class="stages-title container">
        Этапы нашей <br />
        с вами работы
    </div>
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/t5.png" alt="" class="stages-dec" />

    <div class="stages-content">
        <?php foreach ($arResult['ITEMS'] as $index => $item): ?>
            <div class="stages-item">
                <div class="container stages-item__c">
                    <div class="stages-item-num">[<?=$index + 1;?>]</div>

                    <div class="stages-item-text">
                        <?php if ($item['STAGE_TITLE']['TEXT'] !== ''): ?>
                            <div class="stages-item-title">
                                <?php if ($item['STAGE_TITLE']['TYPE'] === 'HTML'): ?>
                                    <?=$item['STAGE_TITLE']['TEXT'];?>
                                <?php else: ?>
                                    <?=nl2br(htmlspecialcharsbx($item['STAGE_TITLE']['TEXT']));?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($item['STAGE_DESC']['TEXT'] !== ''): ?>
                            <div class="stages-item-desc">
                                <?php if ($item['STAGE_DESC']['TYPE'] === 'HTML'): ?>
                                    <?=$item['STAGE_DESC']['TEXT'];?>
                                <?php else: ?>
                                    <?=nl2br(htmlspecialcharsbx($item['STAGE_DESC']['TEXT']));?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
