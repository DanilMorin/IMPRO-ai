<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$this->setFrameMode(true);

$lottieSources = [
    'https://lottie.host/cd8a06e4-7bb6-4da9-af19-0b52988e2b3c/QwseSr14Hj.lottie',
    'https://lottie.host/f0a17b8a-f8af-4ee4-992e-6ecd799c0b6f/5jbOBYpYUZ.lottie',
    'https://lottie.host/0815c2fa-76aa-4214-861e-4e77ae1672c8/0kexT4deSz.lottie',
    'https://lottie.host/0f651a8a-32d9-41e3-bd76-0ef68687a079/onKsbPX8RT.lottie',
];

$howTitleText = trim((string)(
    $arParams['~HOW_TITLE_TEXT']
    ?? $arParams['HOW_TITLE_TEXT']
    ?? ''
));
$howTitleType = strtoupper((string)($arParams['HOW_TITLE_TYPE'] ?? 'TEXT'));
?>

<?php if (!empty($arResult['ITEMS'])): ?>
<section class="how">
    <?php if ($howTitleText !== ''): ?>
        <div class="how-title container">
            <?php if ($howTitleType === 'HTML'): ?>
                <?=$howTitleText;?>
            <?php else: ?>
                <?=nl2br(htmlspecialcharsbx($howTitleText));?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="how-content">
        <?php foreach ($arResult['ITEMS'] as $index => $item): ?>
            <?php $lottieSource = $lottieSources[$index % count($lottieSources)]; ?>
            <div class="how-item wow fadeInRight">
                <div class="container">
                    <div class="how-item-lottie">
                        <dotlottie-wc
                            src="<?=htmlspecialcharsbx($lottieSource);?>"
                            style="width: 300px; height: 300px"
                            speed="1"
                            autoplay
                            loop
                        ></dotlottie-wc>
                    </div>

                    <div class="how-item__text-wrap">
                        <?php if ($item['STEP_TITLE']['TEXT'] !== ''): ?>
                            <div class="how-item-title">
                                <?php if ($item['STEP_TITLE']['TYPE'] === 'HTML'): ?>
                                    <?=$item['STEP_TITLE']['TEXT'];?>
                                <?php else: ?>
                                    <?=nl2br(htmlspecialcharsbx($item['STEP_TITLE']['TEXT']));?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($item['STEP_TEXT']['TEXT'] !== ''): ?>
                            <div class="how-item-text">
                                <?php if ($item['STEP_TEXT']['TYPE'] === 'HTML'): ?>
                                    <?=$item['STEP_TEXT']['TEXT'];?>
                                <?php else: ?>
                                    <?=nl2br(htmlspecialcharsbx($item['STEP_TEXT']['TEXT']));?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
