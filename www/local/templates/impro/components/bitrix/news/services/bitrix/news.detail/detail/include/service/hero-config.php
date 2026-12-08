<?php

return [
    'default' => [
        'classes' => ['hero', 'hero--dop'],
        'attributes' => [],
        'image' => '/assets/img/zag_2.png',
        'image_classes' => ['hero__zag', 'hero__zag-2'],
        'glow' => false,
        'features_position' => 'inside-main',
        'breadcrumbs_nav' => false,
    ],
    'web' => [
        'extends' => 'default',
    ],
    'design' => [
        'extends' => 'default',
        'classes' => ['hero', 'hero--dop', 'hero--design'],
        'image' => '/assets/img/zag_design.png',
        'image_classes' => ['hero__zag', 'hero__zag-design'],
    ],
    'integrations' => [
        'extends' => 'default',
        'classes' => ['hero', 'hero--dop', 'hero--integration'],
        'image' => '/assets/img/integration/Rings.png',
        'glow' => true,
        'breadcrumbs_nav' => true,
    ],
    'promotion' => [
        'extends' => 'default',
        'classes' => ['hero', 'hero--dop', 'hero--integration'],
        'attributes' => ['data-bx-block' => 'promo-hero'],
        'image' => '/assets/img/promotion/Group 1321315483.png',
        'glow' => true,
        'features_position' => 'outside-main',
        'breadcrumbs_nav' => true,
    ],
];
