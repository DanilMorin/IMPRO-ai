<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$this->setFrameMode(true);
?>

<?php if (!empty($arResult['ITEMS'])): ?>
<section class="dev-features">
    <?php foreach ($arResult['ITEMS'] as $item): ?>
        <div class="dev-features-item">
            <?php if ($item['ICON_SRC'] !== ''): ?>
                <img
                    src="<?=htmlspecialcharsbx($item['ICON_SRC']);?>"
                    alt=""
                    class="dev-features-icon"
                />
            <?php endif; ?>

            <div class="dev-features-text">
                <?php if ($item['FEATURE_TITLE']['TEXT'] !== ''): ?>
                    <div class="dev-features-title">
                        <?php if ($item['FEATURE_TITLE']['TYPE'] === 'HTML'): ?>
                            <?=$item['FEATURE_TITLE']['TEXT'];?>
                        <?php else: ?>
                            <?=nl2br(htmlspecialcharsbx($item['FEATURE_TITLE']['TEXT']));?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($item['FEATURE_TEXT']['TEXT'] !== ''): ?>
                    <div class="dev-features-desc">
                        <?php if ($item['FEATURE_TEXT']['TYPE'] === 'HTML'): ?>
                            <?=$item['FEATURE_TEXT']['TEXT'];?>
                        <?php else: ?>
                            <?=nl2br(htmlspecialcharsbx($item['FEATURE_TEXT']['TEXT']));?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>
