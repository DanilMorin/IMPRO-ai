<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$clientLogos = [
    'baggins-coffee',
    'bulochnaya-vse-doma',
    'eurasia',
    'soliday',
    'dom-knigi',
    'inreit',
    'meat-coin',
    'mouse-house',
    'moy-tigr',
    'investa',
    'gosti-lyubyat',
    'anna-verdi',
    'mr-eight',
    'villa-divos',
    '4-life',
    'maz',
    'veles',
    'akvamarin-proyekt',
    'omo',
    'medok',
    'yard',
    'west-nautical-service',
];
?>
<div class="hero__runline">
    <div class="hero__runline-wrap">
        <?php for ($copy = 0; $copy < 2; $copy++): ?>
            <?php foreach ($clientLogos as $logo): ?>
                <div class="hero__runline-item">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/logo/<?=htmlspecialcharsbx($logo);?>.svg" alt="" />
                </div>
            <?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>
