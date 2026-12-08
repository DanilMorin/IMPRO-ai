<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<section class="hero hero--dop hero--design" id="hero-block">
    <div class="hero__c container hero__c--subpage">
        <div class="hero__main hero__main--subpage">
            <?php include __DIR__ . '/section_breadcrumbs.php'; ?>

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
                        <span class="tag-item-text">от 2 недель</span>
                    </div>
                </div>
            </div>
            <div class="hero__h1__wrap">
                <h1 class="hero__h1 animate-custom-7 wow">Разработка дизайна сайта и&nbsp;брендинг</h1>
            </div>

            <div class="hero__features --flex"></div>
        </div>
        <div class="hero__txt">
            <p>
                Разработаем дизайн, который станет эффективным решением ваших задач в&nbsp;области маркетинга
                и&nbsp;позиционирования.
            </p>
            <a href="#form" class="btn"><span>Обсудить проект</span></a>
        </div>
        <?php include __DIR__ . '/section_client_marquee.php'; ?>
    </div>
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/zag_design.png" alt="" class="hero__zag hero__zag-design" />
</section>

<section class="dev" id="block-2">
    <div class="dev__c" id="pinned">
        <div class="dev-head container">
            <div class="dev-text animate-custom-7 wow">
                Превращаем ваши идеи в&nbsp;яркие, уникальные и&nbsp;функциональные цифровые решения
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

<?php include __DIR__ . '/section_dynamic_services.php'; ?>

<section class="digital digital--inner digital--design">
    <!-- <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/digital-design-img.png" alt="" class="digital-t --1"> -->
    <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/digital-design-img.png" alt="" class="digital-t --2" />
    <div class="digital-t --3 wow fadeInRight" data-wow-duration="1.2s"
        style="visibility: visible; animation-duration: 1.2s; animation-name: fadeInRight">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/digital-design-img.png" alt="" class="digital-t --3 --img" />
    </div>
    <div class="digital-t --4 wow fadeInLeft" data-wow-duration="1.5s"
        style="visibility: visible; animation-duration: 1.5s; animation-name: fadeInLeft">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/digital-design-img.png" alt="" class="digital-t --4 --img" />
    </div>
    <div class="container digital__c">
        <div class="digital__wrap">
            <div class="digital__text">
                Дизайн от&nbsp;нашего агенства — это не&nbsp;просто красивая картинка. Это стратегия, которая работает
                на&nbsp;ваш бизнес
            </div>
            <div class="digital__sub">
                Богатый опыт в&nbsp;области маркетинга позволяет нам разрабатывать дизайн, который отражает концепцию
                бренда, его дух, эстетику и&nbsp;визуальную уникальность.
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
            <div class="dev-features-title">Создаем не просто картинку</div>
            <div class="dev-features-desc">
                Логотип, цветовая палитра, типографика. элементы фирменного стиля — всё будет работать на ваш бренд,
                повышая доверие клиентов.
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d2.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">Дизайн, созданный для&nbsp;вас</div>
            <div class="dev-features-desc">
                Мы не следуем за трендами, мы их создаем, чтобы ваш проект выделялся на фоне конкурентов и запоминался
            </div>
        </div>
    </div>
    <div class="dev-features-item">
        <img src="<?=SITE_TEMPLATE_PATH?>/assets/img/icon/d3.svg" alt="" class="dev-features-icon" />
        <div class="dev-features-text">
            <div class="dev-features-title">
                Согласование<br />
                всех нюансов
            </div>
            <div class="dev-features-desc">
                Вы получите продуманный и качественный продукт с учетом всех пожеланий. Работаем с вами на равных для
                достижения общих целей.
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
