<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Контакты");
?>
<section class="contacts" style="padding-top: 7rem;">
    <div class="container">

        <div class="contacts__content">
            <div class="hero__h1__wrap">
                <h1 class="contacts__title animate-custom-7 wow">Свяжитесь с нами</h1>
            </div>
            <div class="contacts-info">
                <div class="contacts-info__col contacts-info__col--manager">
                    <h2 class="contacts-info__title">
                        С радостью ответит<br />
                        на ваши вопросы
                    </h2>

                    <div class="contacts-manager">
                        <img src="/local/templates/impro/assets/img/team/2.png" alt="Анастасия" class="contacts-manager__photo" />

                        <div class="contacts-manager__body">
                            <?$APPLICATION->IncludeFile(SITE_DIR."include/contacts/manager.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>
                        </div>
                    </div>
                </div>

                <div class="contacts-info__col contacts-info__col--communication">
                    <h2 class="contacts-info__title">Для клиентов и партнеров</h2>

                    <div class="contacts-social">
                        <!--добавить изображения соц сетей -->
						<?$APPLICATION->IncludeFile(SITE_DIR."include/contacts/social.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>
                    </div>

                    <div class="contacts-communication">
                        <?$APPLICATION->IncludeFile(SITE_DIR."include/contacts/email.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>

                       	<?$APPLICATION->IncludeFile(SITE_DIR."include/contacts/phone.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>
                    </div>
                </div>

                <div class="contacts-info__col contacts-info__col--details">
                    <h2 class="contacts-info__title">Реквизиты</h2>

                    	<?$APPLICATION->IncludeFile(SITE_DIR."include/contacts/requisites.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="features contacts-features" style="margin-bottom: 7rem;">
    <div class="features__list">
       <?$APPLICATION->IncludeFile(SITE_DIR."include/contacts/features.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>
    </div>
</section>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>