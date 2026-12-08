<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<section class="hero hero--dop hero--integration" id="hero-block">
    <div class="booking-hero__glow booking-hero__glow--bottom"></div>

    <div class="hero__c container hero__c--subpage">
        <div class="hero__main hero__main--subpage">
            <nav aria-label="breadcrumbs">
                <?php include __DIR__ . '/section_breadcrumbs.php'; ?>
            </nav>

            <div class="hero__tags tags hero__tags--subpage">
                <div class="glass-button tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/coin.svg" alt="" class="tag-item-icon" />
                        <span class="tag-item-text">от 50 000 ₽ </span>
                    </div>
                </div>
                <div class="glass-button tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/time.svg" alt="" class="tag-item-icon" />
                        <span class="tag-item-text">от 1 месяца</span>
                    </div>
                </div>
            </div>
            <div class="hero__h1__wrap">
                <h1 class="hero__h1 animate-custom-7 wow">
                    Настраиваем<br />
                    интеграции
                </h1>
            </div>

            <div class="hero__features --flex"></div>
        </div>
        <div class="hero__txt">
            <p>
                Подключаем ваш сайт к&nbsp;внутренним CRM, системам аналитики и&nbsp;другим важным инструментам для
                эффективного управления и&nbsp;анализа
            </p>
            <a href="#form" class="btn"><span>Обсудить проект</span></a>
        </div>
        <?php include __DIR__ . '/section_client_marquee.php'; ?>
    </div>
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/integration/Rings.png" alt="" class="hero__zag hero__zag-2" />
</section>

<?php include __DIR__ . '/section_dynamic_services.php'; ?>

<section class="booking-hero booking-hero--compact booking-hero--integration">
    <div class="booking-hero__glow booking-hero__glow--left"></div>
    <div class="booking-hero__glow booking-hero__glow--center"></div>
    <div class="booking-hero__glow booking-hero__glow--bottom"></div>

    <div class="booking-hero__container">
        <div class="booking-hero__content">
            <h2 class="booking-hero__title t-title-section-small">
                Подключение интеграций на сайт — это ключ <span>к&nbsp;эффективной автоматизации</span> вашего бизнеса
            </h2>

            <p class="booking-hero__text t-text">
                Простой процесс подключения, мгновенный обмен данными, повышение функциональности и удобства для
                пользователей — сделаем всё, чтобы ваш сайт стал ещё более мощным инструментом для бизнеса.
            </p>

            <a href="#" class="booking-hero__button t-caption">Обсудить проект
                <svg width="13" height="15" viewBox="0 0 13 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M2.92322 5.63466C3.51361 5.92168 4.11858 6.193 4.73813 6.44638C5.53747 6.77152 5.52532 7.81644 4.72355 8.13933C4.11615 8.38599 3.5209 8.64834 2.9378 8.92638C2.03156 9.35691 1.30512 10.0543 0.901804 10.9176C0.530076 11.7113 0.240954 12.541 0.0295799 13.355C-0.201231 14.2429 0.972262 14.8618 1.68899 14.2339C4.47816 11.7921 7.77026 9.65738 11.5386 8.1326C12.3403 7.80747 12.3403 6.76928 11.5386 6.44414C7.78241 4.91937 4.56563 2.68602 1.71329 0.248622C0.998987 -0.36353 -0.152639 0.241895 0.0660242 1.11864C0.277399 1.97072 0.561661 2.82504 0.935818 3.64573C1.32455 4.5023 2.03399 5.19966 2.92322 5.63466Z"
                        fill="white" />
                </svg>
            </a>
        </div>

        <div class="booking-hero__visual">
            <div class="booking-hero__all">
                <div class="booking-hero__widget--settings">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/integration/Filter.svg" alt="" />
                </div>

                <div class="booking-hero__widget--docs">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/integration/Report.svg" alt="" />
                </div>

                <div class="booking-hero__chart-circle">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/chart-circle.svg" alt="Круг для визуального акцента" />
                </div>
                <!--круг для визуального акцента, не несет функциональной нагрузки-->
                <div class="booking-hero__chart-lines">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/chart-lines.svg" alt="Линии для визуального акцента" />
                </div>
                <!-- линии для визуального акцента, не несут функциональной нагрузки -->

                <div class="booking-hero__phone">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/integration/iPhone-14-Pro.png" alt="Экран бронирования" />
                </div>

                <div class="booking-hero__tablet">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/integration/tablet.png" alt="Графики" />
                </div>

                <div class="booking-hero__widget--stats">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/integration/SG-2.png" alt="" />
                </div>
            </div>
        </div>
    </div>
</section>

<section class="dev-features">
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d1.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Вы всегда<br />
                в&nbsp;курсе событий
            </div>
            <div class="dev-features-desc">
                Полная отчетность и персональный менеджер на всех этапах. После каждого этапа рассказываем о своих
                решениях.
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d2.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">Согласование<br />всех&nbsp; нюансов&nbsp;</div>
            <div class="dev-features-desc">
                Вы получите продуманный и качественный продукт с учетом всех пожеланий. Работаем с вами на равных для
                достижения&nbsp; общих целей.&nbsp;
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d3.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Работать<br />
                с&nbsp; нами легко&nbsp;
            </div>
            <div class="dev-features-desc">
                Постоянно обновляем наши инструменты и подходы, чтобы предоставить вам лучший сервис.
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
                Мы ориентированы на результат, который способствует росту вашего бизнеса — только тогда считаем свою
                работу успешной.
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
            <!--дать значение этим блокам     height: auto;
    min-height: 15rem;-->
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
                    <div class="how-item-title">WOW дизайн и верстка</div>
                    <div class="how-item-text">
                        Управляем вниманием с помощью продуманной анимации и усиливаем интерес к продукту благодаря
                        удобной
                        навигации и стильному дизайну.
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
                    <div class="how-item-text">Создаем эффект присутствия и ведем пользователя к целевому действию</div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/section_dynamic_cases.php'; ?>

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
                <div class="more-service-item-title">Таргетированная реклама</div>
                <div class="more-service-item-desc">Привлечем новых клиентов в мессенджере</div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Лендинг</div>
                <div class="more-service-item-desc">
                    Одностраничный сайт-магнит для продажи одного продукта или услуги
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">E-commerce</div>
                <div class="more-service-item-desc">
                    Интернет-магазин для масштабирования вашего бизнеса без лишних затрат
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Корпоративный сайт</div>
                <div class="more-service-item-desc">Элегантное онлайн-пространство для вашего бизнеса</div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Техническая поддержка</div>
                <div class="more-service-item-desc">
                    Надежная поддержка и развитие вашего веб-проекта для бесперебойной работы онлайн&#8209;бизнеса
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
    </div>
</section>

<?php include __DIR__ . '/section_dynamic_reviews.php'; ?>

