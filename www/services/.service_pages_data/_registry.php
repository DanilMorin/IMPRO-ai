<?php

// Единый реестр страниц услуг: порядок, разделы, коды и привязка к уже существующим элементам.
// Содержимое страниц лежит в соседних файлах pages_*.php и привязывается по коду услуги.
// Подключается только импортёром после пролога Битрикс (консоль или «Командная PHP-строка»)
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    http_response_code(404);
    exit;
}

return [
    'sections' => [
        // Существующие разделы не изменяются, создаются только новые.
        'bots' => [
            'NAME' => 'Боты и Mini Apps',
            'SORT' => 600,
            'DIRECTION' => 'integrations',
            'DESCRIPTION' => 'Разработаем чат-бота или мини-приложение для консультаций, записи и заказов. Продумаем сценарии и интерфейс, подключим CRM и другие сервисы - клиентам будет проще к вам обратиться, а команде - ответить.',
        ],
        'support' => [
            'NAME' => 'Поддержка и развитие',
            'SORT' => 700,
            'DIRECTION' => 'site',
            'DESCRIPTION' => 'Возьмём сайт на поддержку: исправим ошибки, обновим контент, доработаем функции и интеграции. Поможем с переездом, скоростью загрузки и восстановлением, чтобы сайт спокойно работал и для клиентов, и для вашей команды.',
        ],
    ],

    // section => код раздела; code => символьный код услуги;
    // id => существующий элемент (проверяется по коду); old_code => прежний код при переименовании.
    'services' => [
        // Разработка сайтов
        ['section' => 'web', 'code' => 'landing', 'id' => 73],
        ['section' => 'web', 'code' => 'e-commerce', 'id' => 74],
        ['section' => 'web', 'code' => 'corpoarate', 'id' => 75],
        ['section' => 'web', 'code' => 'quiz', 'id' => 76],
        ['section' => 'web', 'code' => 'site-design', 'id' => 77],
        ['section' => 'web', 'code' => 'redesign'],
        ['section' => 'web', 'code' => 'web-app'],
        ['section' => 'web', 'code' => 'site-audit'],
        ['section' => 'web', 'code' => 'ai-sites'],

        // Дизайн и брендинг
        ['section' => 'design', 'code' => 'firmennyy-stil', 'id' => 50],
        ['section' => 'design', 'code' => 'logotipy', 'id' => 51],
        ['section' => 'design', 'code' => 'ux-ui'],
        ['section' => 'design', 'code' => 'brandbook'],
        ['section' => 'design', 'code' => 'ad-creatives'],

        // Интеграции
        ['section' => 'integrations', 'code' => 'crm', 'id' => 79],
        ['section' => 'integrations', 'code' => 'bitrix24'],
        ['section' => 'integrations', 'code' => 'servisy-veb-analitiki', 'id' => 80],
        ['section' => 'integrations', 'code' => '1c', 'id' => 81],
        ['section' => 'integrations', 'code' => 'booking', 'id' => 82],
        ['section' => 'integrations', 'code' => 'internet-ekvayring', 'id' => 83],

        // Продвижение
        ['section' => 'promotion', 'code' => 'kontekstnaya-reklama', 'id' => 55],
        ['section' => 'promotion', 'code' => 'seo', 'id' => 56],
        ['section' => 'promotion', 'code' => 'smm', 'id' => 57],
        ['section' => 'promotion', 'code' => 'targeted-ads'],
        ['section' => 'promotion', 'code' => 'avito'],
        ['section' => 'promotion', 'code' => 'maps'],
        ['section' => 'promotion', 'code' => 'reputation'],
        ['section' => 'promotion', 'code' => 'marketing-strategy'],
        ['section' => 'promotion', 'code' => 'marketing-audit'],
        ['section' => 'promotion', 'code' => 'marketing-support'],
        ['section' => 'promotion', 'code' => 'copywriting'],

        // Боты и Mini Apps
        ['section' => 'bots', 'code' => 'chat-bots'],
        ['section' => 'bots', 'code' => 'telegram-mini-app'],

        // Поддержка и развитие (id 78 переносится из раздела web)
        ['section' => 'support', 'code' => 'tech-support', 'id' => 78, 'old_code' => 'support'],
        ['section' => 'support', 'code' => 'one-time-work'],
        ['section' => 'support', 'code' => 'subscription-support'],
        ['section' => 'support', 'code' => 'site-refinement'],
        ['section' => 'support', 'code' => 'site-migration'],
        ['section' => 'support', 'code' => 'site-speed'],
        ['section' => 'support', 'code' => 'security-recovery'],
        ['section' => 'support', 'code' => 'site-administration'],
        ['section' => 'support', 'code' => 'tech-seo-audit'],
    ],
];
