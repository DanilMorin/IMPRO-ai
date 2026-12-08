<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<section class="hero hero--dop hero--integration" id="hero-block" data-bx-block="promo-hero">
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
                        <span class="tag-item-text">от 50 000 ₽</span>
                    </div>
                </div>
                <div class="glass-button tag-item">
                    <div class="tag-item-inner">
                        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/time.svg" alt="" class="tag-item-icon" />
                        <span class="tag-item-text">от 1 недели</span>
                    </div>
                </div>
            </div>
            <div class="hero__h1__wrap">
                <h1 class="hero__h1 animate-custom-7 wow">Продвигаем бизнес в&nbsp;интернете</h1>
            </div>
        </div>
        <div class="hero__txt">
            <p>
                Занимаемся комплексным SEO, контекстной рекламой, таргетированными кампаниями и настройкой
                Яндекс.Бизнес, чтобы ваш бренд был на виду и привлекал клиентов.
            </p>
            <a href="#form" class="btn"><span>Обсудить проект</span></a>
        </div>
        <div class="hero__features --flex">
            <div class="hero__features-item">
                <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/f1.svg" alt="" class="hero__features-icon" />
                <div class="hero__features-text">
                    <div class="hero__features-name">25+</div>
                    <div class="hero__features-desc">Федеральных заказов</div>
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
                    <div class="hero__features-desc">«Серебряный Меркурий»</div>
                </div>
            </div>
        </div>
        <?php include __DIR__ . '/section_client_marquee.php'; ?>
    </div>
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/promotion/Group 1321315483.png" alt="" class="hero__zag hero__zag-2" />
</section>

<section class="project__image project__image--promo">
    <img class="project__img" src="<?=SITE_TEMPLATE_PATH?>/assets/img/promo-main.png"
        alt="Ноутбук с открытым сайтом на экране, окруженный элементами дизайна и маркетинга, символизирующими продвижение бизнеса в интернете." />
</section>

<?php include __DIR__ . '/section_dynamic_services.php'; ?>

<section class="booking-hero booking-hero--compact booking-hero--promo" id="promo-booking"
    data-bx-block="promo-booking-hero">
    <div class="booking-hero__glow booking-hero__glow--left"></div>
    <div class="booking-hero__glow booking-hero__glow--center"></div>
    <div class="booking-hero__glow booking-hero__glow--bottom"></div>

    <div class="booking-hero__container">
        <div class="booking-hero__content">
            <h2 class="booking-hero__title t-title-section-small">
                Наша команда специалистов имеет большой&nbsp;опыт работы с различными нишами и&nbsp;знает, как добиться
                успеха в&nbsp;любой сфере
            </h2>

            <p class="booking-hero__text t-text">
                Наши менеджеры помогут разработать <span>индивидуальную стратегию</span> и&nbsp;реализовать
                её&nbsp;в&nbsp;кратчайшие
                сроки.
            </p>

            <a href="#form" class="booking-hero__button t-caption">Обсудить проект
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
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/promotion/filter.svg" alt="" />
                </div>

                <div class=" booking-hero__widget--docs">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/promotion/report.svg" alt="" />
                </div>

                <div class="booking-hero__chart-circle">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/chart-circle.svg" alt="Круг для визуального акцента" />
                </div>
                <!--круг для визуального акцента, не несет функциональной нагрузки-->

                <div class="booking-hero__phone">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/promotion/phone-2.png" alt="Экран бронирования" />
                </div>

                <div class="booking-hero__tablet">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/cases/tablet-2.png" alt="Графики" />
                </div>

                <div class="booking-hero__widget--stats">
                    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/promotion/SG-2.png" alt="" />
                </div>
            </div>
        </div>
    </div>
</section>

<section class="dev-features" data-bx-block="promo-features">
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d1.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Клиенты здесь<br />
                и сейчас
            </div>
            <div class="dev-features-desc">
                Находим только заинтересованных клиентов, которые находятся в поисках решения своей проблемы и готовы
                купить.
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d2.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Гибкость <br />
                и контроль
            </div>
            <div class="dev-features-desc">
                Оперативно вносим изменения в стратегию и настраиваем рекламу так, чтобы платить только за реальные
                заявки.
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d3.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Конкурентное<br />
                преимущество
            </div>
            <div class="dev-features-desc">
                Реклама не только продает, но и делает бренд узнаваемым, повышая доверие клиентов.
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d4.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">Целевая<br />аудитория</div>
            <div class="dev-features-desc">
                Вас будут видеть только потенциальные клиенты, которые уже проявили интерес к вашему продукту или
                услуге.
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/section_dynamic_cases.php'; ?>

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

<section class="more-service">
    <div class="more-service-title container">
        Чем можем <br class="pc-hidden" />
        помочь еще?
    </div>

    <div class="more-service-content">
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
                <div class="more-service-item-title">Техническая поддержка</div>
                <div class="more-service-item-desc">
                    Надежная поддержка и развитие вашего веб-проекта для бесперебойной работы онлайн-бизнеса
                </div>
                <button class="more-service-item-btn"></button>
            </div>
        </a>
        <a href="" class="more-service-item wow fadeInRight">
            <div class="container">
                <div class="more-service-item-title">Перенос сайта</div>
                <div class="more-service-item-desc">Быстрый и безболезненный перенос сайта на удобную платформу</div>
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

