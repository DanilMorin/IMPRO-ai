<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$isWebSection = $serviceSectionCode === 'web';
$sectionDescription = trim((string)($serviceCurrentSection['DESCRIPTION'] ?? ''));
?>
<section class="hero hero--dop" id="hero-block">
    <div class="hero__c container hero__c--subpage">
        <div class="hero__main hero__main--subpage">
            <?php include __DIR__ . '/section_breadcrumbs.php'; ?>

            <?php if ($isWebSection): ?>
            <div class="hero__tags tags hero__tags--subpage">
                <div class="glass-button tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/coin.svg" alt="" class="tag-item-icon" />
                        <span class="tag-item-text">от 70 000 ₽ </span>
                    </div>
                </div>
                <div class="glass-button tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/time.svg" alt="" class="tag-item-icon" />
                        <span class="tag-item-text">от 1 месяца</span>
                    </div>
                </div>
                <!-- <div class="tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/coin.svg" alt="" class="tag-item-icon">
                        <span class="tag-item-text">от 70 000 ₽ </span>
                    </div>
                </div>
                <div class="tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/time.svg" alt="" class="tag-item-icon">
                        <span class="tag-item-text">от 1 месяца</span>
                    </div>
                </div> -->
            </div>
            <?php endif; ?>
            <div class="hero__h1__wrap">
                <h1 class="hero__h1 animate-custom-7 wow"><?php if ($isWebSection): ?>Разработка современных сайтов под&nbsp;ключ<?php else: ?><?=htmlspecialcharsbx($serviceCurrentSection['NAME']);?><?php endif; ?></h1>
            </div>

            <?php if ($isWebSection): ?>
            <div class="hero__features --flex">
                <div class="hero__features-item">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/f1.svg" alt="" class="hero__features-icon" />
                    <div class="hero__features-text">
                        <div class="hero__features-name">25+</div>
                        <div class="hero__features-desc">Федереальных заказов</div>
                    </div>
                </div>
                <div class="hero__features-item">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/f2.svg" alt="" class="hero__features-icon" />
                    <div class="hero__features-text">
                        <div class="hero__features-name">х4</div>
                        <div class="hero__features-desc">Made on Tilda</div>
                    </div>
                </div>
                <div class="hero__features-item">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/f3.svg" alt="" class="hero__features-icon" />
                    <div class="hero__features-text">
                        <div class="hero__features-name">Премия</div>
                        <div class="hero__features-desc">«Cеребряный Меркурий»</div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <div class="hero__txt">
            <?php if ($isWebSection): ?>
            <p>
                Уделяем большое внимание маркетинговому анализу и пользовательскому опыту, чтобы превратить посетителей
                в клиентов и выделить ваш бренд в цифровом пространстве.
            </p>
            <?php elseif ($sectionDescription !== ''): ?>
                <?php if (($serviceCurrentSection['DESCRIPTION_TYPE'] ?? '') === 'html'): ?>
                    <?=$sectionDescription;?>
                <?php else: ?>
                    <p><?=nl2br(htmlspecialcharsbx($sectionDescription));?></p>
                <?php endif; ?>
            <?php endif; ?>
            <a href="#form" class="btn"><span>Обсудить проект</span></a>
        </div>
        <?php include __DIR__ . '/section_client_marquee.php'; ?>
    </div>
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/zag_2.png" alt="" class="hero__zag hero__zag-2" />
</section>

<?php if ($isWebSection): ?>
<section class="dev" id="block-2">
    <div class="dev__c" id="pinned">
        <div class="dev-head container">
            <div class="dev-text animate-custom-7 wow">
                Решаем задачи от продажи одного небольшого продукта&nbsp;или услуги, до разработки сложных порталов
                и&nbsp;e‑commerce
            </div>
            <div class="dev-icons wow fadeInRight">
                <div class="services__item-method icon --min">
                    <div class="icon-inner"><img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/method-1.svg" alt="" /></div>
                </div>
                <div class="services__item-method icon --min">
                    <div class="icon-inner"><img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/method-2.svg" alt="" /></div>
                </div>
                <div class="dev-icons-ph"></div>
                <div class="services__item-method icon --min">
                    <div class="icon-inner"><img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/method-6.svg" alt="" /></div>
                </div>
                <div class="dev-icons-ph"></div>
                <div class="services__item-method icon --min">
                    <div class="icon-inner"><img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/method-4.svg" alt="" /></div>
                </div>

                <div class="services__item-method icon --min">
                    <div class="icon-inner"><img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/method-5.svg" alt="" /></div>
                </div>
                <div class="dev-icons-ph"></div>
                <div class="services__item-method icon --min">
                    <div class="icon-inner"><img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/method-7.svg" alt="" /></div>
                </div>
                <div class="dev-icons-ph"></div>
                <div class="services__item-method icon --min">
                    <div class="icon-inner"><img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/method-3.svg" alt="" /></div>
                </div>
                <div class="dev-icons-ph"></div>
            </div>
        </div>
        <!-- Специальный контейнер для залипания -->
        <div class="dev-sticky-container">
            <div class="dev-content-wrapper">
                <div class="dec">
                    <div class="dec-1"></div>
                    <div class="dec-2"></div>
                </div>
                <div class="dev-content container" id="animated">
                    <div class="dev-content-item">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/c1.jpg" alt="" />
                    </div>
                    <div class="dev-content-item">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/c2.jpg" alt="" />
                    </div>
                    <div class="dev-content-item">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/c5.jpg" alt="" />
                    </div>
                    <div class="dev-content-item">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/c4.jpg" alt="" />
                    </div>
                    <div class="dev-content-item">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/c7.jpg" alt="" />
                    </div>
                    <div class="dev-content-item">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/c8.jpg" alt="" />
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Spacer для обеспечения достаточной высоты скролла -->
    <div class="dev-scroll-spacer"></div>
</section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/ScrollMagic/2.0.8/ScrollMagic.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/ScrollMagic/2.0.8/plugins/animation.gsap.min.js"></script>
<script src="<?=SITE_TEMPLATE_PATH?>/assets/js/service-section-scroll.js"></script>
<?php endif; ?>

<?php include __DIR__ . '/section_dynamic_services.php'; ?>

<?php
$showEmptyCasesFooter = $isWebSection;
include __DIR__ . '/section_dynamic_cases.php';
?>

<?php if ($isWebSection): ?>
<section class="digital digital--inner">
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/t1.png" alt="" class="digital-t --1" />
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/t2.png" alt="" class="digital-t --2" />
    <div class="digital-t --3 wow fadeInRight" data-wow-duration="1.2s"
        style="visibility: visible; animation-duration: 1.2s; animation-name: fadeInRight">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/t3.png" alt="" class="digital-t --3 --img" />
    </div>
    <div class="digital-t --4 wow fadeInLeft" data-wow-duration="1.5s"
        style="visibility: visible; animation-duration: 1.5s; animation-name: fadeInLeft">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/t4.png" alt="" class="digital-t --4 --img" />
    </div>
    <div class="container digital__c">
        <div class="digital__wrap">
            <div class="digital__text">
                Создаём сайты, которые впечатляют и&nbsp;продают. Уникальный дизайн, фирменный стиль и&nbsp;полное
                погружение в&nbsp;ваш&nbsp;бренд.<br />
                Ваш сайт станет инструментом, который привлекает, убеждает и&nbsp;конвертирует клиентов
            </div>
            <div class="digital__sub">
                Создадим сайт и активируем продвижение <span>за 6-8 недель.</span> <br />
                Давайте начнем сейчас!
            </div>
        </div>
        <a href="#form" class="digital__btn btn">
            <span> Обсудить проект </span>
        </a>
    </div>
</section>

<section class="dev-features">
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d1.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Создаём <br />
                и&nbsp;оптимизируем
            </div>
            <div class="dev-features-desc">
                Динамичная анимация, понятная навигация&nbsp;и маркетинговая логика — так&nbsp;мы&nbsp;превращаем
                обычные сайты в&nbsp;мощные инструменты продаж.
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d2.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Работаем <br />
                со&nbsp;структурой
            </div>
            <div class="dev-features-desc">
                Создаем структуру с точки зрения маркетинга, чтобы посетители как можно дольше оставались на сайте
                и&nbsp;легко находили нужную инфомацию.
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d3.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Оптимизируем <br />
                под&nbsp;SEO
            </div>
            <div class="dev-features-desc">
                Настраиваем сайт для эффективного поиска и привлечения целевой аудитории, повышая видимость вашего
                бизнеса в&nbsp;интернете
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d4.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Работаем <br />
                на&nbsp;результат
            </div>
            <div class="dev-features-desc">
                Мы ориентированы на результат, который&nbsp;способствует росту вашего бизнеса — только тогда считаем
                свою работу успешной.
            </div>
        </div>
    </div>
</section>

<section class="how">
    <div class="how-title container">
        Как мы будем <br />
        решать Вашу задачу
    </div>
    <div class="how-content">
        <div class="how-item wow fadeInRight">
            <div class="container">
                <div class="how-item-lottie">
                    <dotlottie-wc src="https://lottie.host/cd8a06e4-7bb6-4da9-af19-0b52988e2b3c/QwseSr14Hj.lottie"
                        style="width: 300px; height: 300px" speed="1" autoplay loop>
                    </dotlottie-wc>
                </div>
                <div class="how-item__text-wrap">
                    <div class="how-item-title">Стратегия и анализ</div>
                    <div class="how-item-text">
                        Изучаем конкурентов, находим преимущества и&nbsp;недостатки, закрываем возражения
                        и&nbsp;формируем&nbsp;сильное предложение
                    </div>
                </div>
            </div>
        </div>
        <div class="how-item wow fadeInRight">
            <div class="container">
                <div class="how-item-lottie">
                    <dotlottie-wc src="https://lottie.host/f0a17b8a-f8af-4ee4-992e-6ecd799c0b6f/5jbOBYpYUZ.lottie"
                        style="width: 300px; height: 300px" speed="1" autoplay loop></dotlottie-wc>
                </div>
                <div class="how-item__text-wrap">
                    <div class="how-item-title">Brain Storm</div>
                    <div class="how-item-text">
                        Проводим мозговой штурм: продумываем структуру, определяем характер и&nbsp;визуальную подачу,
                        исходя
                        из задач бизнеса.
                    </div>
                </div>
            </div>
        </div>
        <div class="how-item wow fadeInRight">
            <div class="container">
                <div class="how-item-lottie">
                    <dotlottie-wc src="https://lottie.host/0815c2fa-76aa-4214-861e-4e77ae1672c8/0kexT4deSz.lottie"
                        style="width: 300px; height: 300px" speed="1" autoplay loop></dotlottie-wc>
                </div>
                <div class="how-item__text-wrap">
                    <div class="how-item-title">WOW дизайн и&nbsp;верстка</div>
                    <div class="how-item-text">
                        Управляем вниманием с&nbsp;помощью продуманной анимации и&nbsp;усиливаем интерес к&nbsp;продукту
                        благодаря удобной навигации и&nbsp;стильному дизайну.
                    </div>
                </div>
            </div>
        </div>
        <div class="how-item wow fadeInRight">
            <div class="container">
                <div class="how-item-lottie">
                    <dotlottie-wc src="https://lottie.host/0f651a8a-32d9-41e3-bd76-0ef68687a079/onKsbPX8RT.lottie"
                        style="width: 300px; height: 300px" speed="1" autoplay loop></dotlottie-wc>
                </div>
                <div class="how-item__text-wrap">
                    <div class="how-item-title">Дизайн взаимодействия</div>
                    <div class="how-item-text">
                        Создаем эффект присутствия и&nbsp;ведем пользователя к&nbsp;целевому действию
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stages">
    <div class="stages-title container">
        Этапы нашей <br />
        с вами работы
    </div>
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/t5.png" alt="" class="stages-dec" />
    <div class="stages-content">
        <div class="stages-item">
            <div class="container stages-item__c">
                <div class="stages-item-num">[1]</div>
                <div class="stages-item-text">
                    <div class="stages-item-title">Аналитика</div>
                    <div class="stages-item-desc">
                        Проводим глубинное интервью, чтобы выявить ваши сильные стороны и&nbsp;предложить лучшие
                        варианты решения вашей задачи. Изучаем целевую аудиторию и конкурентов компании.
                    </div>
                </div>
            </div>
        </div>
        <div class="stages-item">
            <div class="container stages-item__c">
                <div class="stages-item-num">[2]</div>
                <div class="stages-item-text">
                    <div class="stages-item-title">Дизайн-макет</div>
                    <div class="stages-item-desc">
                        Создаем несколько дизайн-концептов первого экрана, чтобы вы могли выбрать наилучший. После
                        согласования отрисовываем главную и&nbsp;внутренние страницы.
                    </div>
                </div>
            </div>
        </div>
        <div class="stages-item">
            <div class="container stages-item__c">
                <div class="stages-item-num">[3]</div>
                <div class="stages-item-text">
                    <div class="stages-item-title">Разработка</div>
                    <div class="stages-item-desc">
                        Делаем верстку на соответствующей платформе, пишем код и&nbsp;адаптируем под мобильные
                        устройства. Подключаем аналитику и&nbsp;необходимые сервисы.
                    </div>
                </div>
            </div>
        </div>
        <div class="stages-item">
            <div class="container stages-item__c">
                <div class="stages-item-num">[4]</div>
                <div class="stages-item-text">
                    <div class="stages-item-title">Запуск</div>
                    <div class="stages-item-desc">
                        Тестируем cайт и подключаем домен. Представляем готовый проект по видеосвязи или записываем для
                        вас видео. При необходимости вносим финальные правки и передаем вам.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<script src="<?=CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/components/bitrix/news.list/service_work_stages/scroll.js');?>"></script>

<section class="more-service">
    <div class="more-service-title container">
        Чем можем <br class="pc-hidden" />
        помочь еще?
    </div>

    <div class="more-service-content">
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Перенос сайта</div>
                <div class="more-service-item-desc">
                    Быстрый и безболезненный перенос сайта на&nbsp;удобную платформу
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Контекстная реклама</div>
                <div class="more-service-item-desc">
                    Привлечем новых клиентов <br />
                    через поисковик
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">SEO-продвижение</div>
                <div class="more-service-item-desc">
                    Комплексная проработка сайта для&nbsp;привлечения клиентов из топа выдачи
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Аналитика</div>
                <div class="more-service-item-desc">
                    Получите ценные данные для принятия обоснованных стратегических решений
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Интернет-эквайринг</div>
                <div class="more-service-item-desc">
                    Обеспечим удобную и безопасную <br />
                    онлайн-оплату для пользователей
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">CRM</div>
                <div class="more-service-item-desc">
                    Оптимизируем процессы продаж с помощью улучшения взаимодействия с клиентами
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Сервисы бронирования</div>
                <div class="more-service-item-desc">Расширим возможности для улучшения обслуживания клиентов</div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">1С</div>
                <div class="more-service-item-desc">
                    Оптимизируем и автоматизируем <br />
                    бизнес-процессы
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
    </div>
</section>

<?php include __DIR__ . '/section_dynamic_reviews.php'; ?>
<?php endif; ?>
