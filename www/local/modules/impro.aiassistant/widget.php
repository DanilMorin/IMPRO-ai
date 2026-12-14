<?php

use Alver\Impro\AiAssistant\Assistant;
use Alver\Impro\AiAssistant\Settings;
use Alver\Impro\AiAssistant\Usage;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}
?>
<link rel="stylesheet" href="<?= CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/assets/css/impro-ai.css') ?>">
<div class="impro-ai" data-impro-ai="<?= (int) $USER->GetID() ?>-<?= Assistant::isDemo() ? 'demo' : 'live' ?>">
    <button class="impro-ai-open" type="button" aria-controls="impro-ai-panel" aria-expanded="false"
        aria-label="Открыть чат" title="Открыть чат">
        <span class="impro-ai-chat-icon" aria-hidden="true"></span>
        <span class="impro-ai-open-label">Открыть чат</span>
    </button>
    <section class="impro-ai-panel" id="impro-ai-panel" role="dialog" aria-labelledby="impro-ai-title" tabindex="-1" hidden>
        <div class="impro-ai-heading">
            <span class="impro-ai-brand">
                <img src="<?= SITE_TEMPLATE_PATH ?>/assets/img/logo-new.svg" alt="" width="90" height="36">
            </span>
            <h2 id="impro-ai-title">Помощник IMPRO</h2>
            <button type="button" class="impro-ai-expand" data-impro-ai-expand aria-label="Увеличенное окно"
                aria-controls="impro-ai-panel" aria-pressed="false" title="Увеличенное окно">
                <span aria-hidden="true"></span>
            </button>
            <button type="button" data-impro-ai-close aria-label="Закрыть чат">×</button>
        </div>
        <?php if (Assistant::isDemo()): ?>
            <p class="impro-ai-note">Демо-режим. Сообщения не отправляются в Yandex AI Studio.</p>
        <?php endif; ?>
        <?php if (!Assistant::isDemo() && $USER->IsAdmin()): ?>
            <?php $usageTotals = Usage::totals(); ?>
            <details class="impro-ai-usage">
                <summary>Расход токенов</summary>
                <div role="status">
                    <p class="impro-ai-note" data-impro-ai-usage-last hidden></p>
                    <p class="impro-ai-note" data-impro-ai-usage-total>
                        <strong>Всего с начала учёта:</strong>
                        <?= $usageTotals['total'] ?> токенов
                        (вход <?= $usageTotals['input'] ?>, выход <?= $usageTotals['output'] ?>)
                    </p>
                </div>
            </details>
        <?php endif; ?>
        <div class="impro-ai-messages" role="log" aria-label="Сообщения" tabindex="0">
            <div class="impro-ai-empty">
                <span class="impro-ai-chat-icon" aria-hidden="true"></span>
                <p><strong>Чем помочь?</strong></p>
                <p>Спросите об услугах, стоимости или сроках проекта.</p>
            </div>
        </div>
        <p class="impro-ai-status" role="status" hidden></p>
        <form class="impro-ai-form" action="/ajax/impro-ai.php" method="post">
            <?= bitrix_sessid_post() ?>
            <label for="impro-ai-message">Ваш вопрос</label>
            <textarea id="impro-ai-message" name="message" rows="2" enterkeyhint="send"
                aria-keyshortcuts="Enter Shift+Enter"
                placeholder="Напишите сообщение" maxlength="<?= Settings::MAX_MESSAGE_LENGTH ?>" required></textarea>
            <button type="submit">Отправить <span class="impro-ai-send-icon" aria-hidden="true"></span></button>
        </form>
    </section>
</div>
<script src="<?= CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/assets/js/impro-ai.js') ?>" defer></script>
