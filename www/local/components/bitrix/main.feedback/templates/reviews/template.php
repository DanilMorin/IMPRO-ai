<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$values = $arResult['VALUES'];
global $APPLICATION;
?>
<section class="review-page">
    <div class="review-page__container">
        <div class="container review-page__breadcrumbs">
            <?php $APPLICATION->IncludeComponent(
                'bitrix:breadcrumb',
                'main',
                [
                    'START_FROM' => '0',
                    'PATH' => '',
                    'SITE_ID' => SITE_ID,
                ],
                $component
            ); ?>
        </div>

        <div class="review-page__grid">
            <div class="review-page__form-col">
                <div class="review-page__head">
                    <h1 class="review-page__title">Оставьте отзыв о нашей работе</h1>
                    <p class="review-page__subtitle">Ваши комментарии помогут сделать сотрудничество с нами ещё приятнее</p>
                </div>

                <?php if (!empty($arResult['OK_MESSAGE'])): ?>
                    <div class="review-page-form review-page-form__status" role="status"><?=htmlspecialcharsbx($arResult['OK_MESSAGE']);?></div>
                <?php else: ?>
                    <?php if (!empty($arResult['ERROR_MESSAGE'])): ?>
                        <div class="review-page-form__errors" role="alert">
                            <?php foreach ($arResult['ERROR_MESSAGE'] as $error): ?>
                                <p><?=htmlspecialcharsbx($error);?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <form action="<?=htmlspecialcharsbx(POST_FORM_ACTION_URI);?>" method="post" enctype="multipart/form-data" class="review-page-form" id="review-form">
                        <?=bitrix_sessid_post();?>
                        <input type="hidden" name="PARAMS_HASH" value="<?=htmlspecialcharsbx($arResult['PARAMS_HASH']);?>">
                        <div class="review-page-form__trap" aria-hidden="true">
                            <label for="review-website">Ваш сайт</label>
                            <input type="text" name="website" id="review-website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="review-page-form__line">
                            <input type="text" name="name" class="review-page-form__input" placeholder="Ваше имя" aria-label="Ваше имя" required maxlength="200" value="<?=htmlspecialcharsbx($values['name']);?>">
                        </div>
                        <div class="review-page-form__line review-page-form__line--half">
                            <input type="text" name="company" class="review-page-form__input" placeholder="Название компании" aria-label="Название компании" required maxlength="200" value="<?=htmlspecialcharsbx($values['company']);?>">
                            <input type="text" name="position" class="review-page-form__input" placeholder="Ваша должность" aria-label="Ваша должность" maxlength="200" value="<?=htmlspecialcharsbx($values['position']);?>">
                        </div>
                        <div class="review-page-form__line">
                            <input type="tel" name="phone" class="review-page-form__input" placeholder="+7 (999) 999-99-99" aria-label="Телефон" required maxlength="40" value="<?=htmlspecialcharsbx($values['phone']);?>">
                        </div>
                        <div class="review-page-form__line">
                            <label class="review-page-form__upload">
                                <input type="file" class="visually-hidden" name="photo[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="review-upload-hint review-file-count">
                                <span class="review-page-form__upload-icon" aria-hidden="true"><img src="<?=SITE_TEMPLATE_PATH;?>/assets/img/domload.svg" alt=""></span>
                                <span>Загрузите ваши фото</span>
                            </label>
                            <span class="review-page-form__upload-hint" id="review-upload-hint">До 5 фото, каждое не больше 2 МБ</span>
                            <div class="review-page-form__selection" id="review-file-selection" hidden>
                                <span class="review-page-form__selection-count" id="review-file-count" aria-live="polite"></span>
                                <div class="review-page-form__previews" id="review-file-previews"></div>
                            </div>
                        </div>
                        <div class="review-page-form__line review-page-form__line--textarea">
                            <textarea name="message" class="review-page-form__textarea" placeholder="Расскажите о своих впечатлениях о работе с нами" aria-label="Текст отзыва" required maxlength="10000"><?=htmlspecialcharsbx($values['message']);?></textarea>
                        </div>
                        <button type="submit" name="submit" value="Y" class="review-page-form__submit btn"><span>Отправить</span></button>
                        <div class="review-page-form__policy">
                            <input type="checkbox" name="policy" value="Y" id="review-policy" class="visually-hidden" required aria-required="true" <?=$values['policy'] ? 'checked' : '';?>>
                            <label for="review-policy" class="footer-form-policy-label">
                                <span class="footer-form-policy-span">Я ознакомлен и согласен с <a href="/policy/" target="_blank" rel="noopener noreferrer">политикой обработки персональных данных</a></span>
                            </label>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <div class="review-page__image-col">
                <img src="<?=SITE_TEMPLATE_PATH;?>/assets/img/review.png" alt="Изображение для формы отзыва" class="review-page__image">
            </div>
        </div>
    </div>
</section>
