<?php

use Alver\Impro\AiAssistant\Assistant;
use Alver\Impro\AiAssistant\Usage;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}
?>
<link rel="stylesheet" href="<?= SITE_TEMPLATE_PATH ?>/assets/css/impro-ai.css">
<div class="impro-ai" data-impro-ai>
    <button class="impro-ai-open" type="button" aria-controls="impro-ai-panel" aria-expanded="false">
        Открыть чат
    </button>
    <section class="impro-ai-panel" id="impro-ai-panel" role="dialog" aria-labelledby="impro-ai-title" hidden>
        <div class="impro-ai-heading">
            <h2 id="impro-ai-title">Помощник IMPRO</h2>
            <button type="button" data-impro-ai-close aria-label="Закрыть чат">×</button>
        </div>
        <?php if (Assistant::isDemo()): ?>
            <p class="impro-ai-note">Демо-режим. Сообщения не отправляются в Yandex AI Studio.</p>
        <?php else: ?>
            <p class="impro-ai-note">Сообщения передаются в Yandex AI Studio. Не вводите личные данные.</p>
            <?php $usageTotals = Usage::totals(); ?>
            <div class="impro-ai-note" role="status">
                <p class="impro-ai-note" data-impro-ai-usage-last hidden></p>
                <p class="impro-ai-note" data-impro-ai-usage-total>
                    <strong>Всего с начала учёта:</strong>
                    <?= $usageTotals['total'] ?> токенов
                    (вход <?= $usageTotals['input'] ?>, выход <?= $usageTotals['output'] ?>)
                </p>
            </div>
        <?php endif; ?>
        <div class="impro-ai-messages" role="log" aria-label="Сообщения"></div>
        <p class="impro-ai-status" role="status" hidden></p>
        <form class="impro-ai-form" action="/ajax/impro-ai.php" method="post">
            <?= bitrix_sessid_post() ?>
            <label for="impro-ai-message">Ваш вопрос</label>
            <textarea id="impro-ai-message" name="message" rows="2"
                maxlength="<?= Assistant::MAX_MESSAGE_LENGTH ?>" required></textarea>
            <button type="submit">Отправить</button>
        </form>
    </section>
</div>
<script src="<?= CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/assets/js/impro-ai.js') ?>" defer></script>
