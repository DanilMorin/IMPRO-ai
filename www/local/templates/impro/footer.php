	<?$is404 = defined('ERROR_404') && ERROR_404 === 'Y';?>
	<?if(!$isHomePage && !$isBlogPage && !$is404):?>
	<?Alver\Impro\Site::checkRestartBuffer();?>
	<?endif;?>
	<?if(!$isHomePage && !$isBlogPage && !$isReviewsPage && !(defined('IS_SERVICE_DETAIL_PAGE') && IS_SERVICE_DETAIL_PAGE) && empty($GLOBALS['serviceCurrentSection']) && !$is404):?>
	</div>
	<?endif;?>
	<footer class="footer">
	    <div class="container footer__c">
	        <div class="footer__top">
	            <div class="footer-left">
	                <a href="/" class="footer-logo">
	                    <?$APPLICATION->IncludeFile(SITE_DIR."include/logo.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>
	                </a>
	                <?$APPLICATION->IncludeComponent(
						"bitrix:news.list",
						"footer_block",
						Array(
							"BLOCK_TITLE" => "Делимся многолетним <br>опытом в <span>полезных статьях</span>",
							"ACTIVE_DATE_FORMAT" => "d.m.Y",
							"ADD_SECTIONS_CHAIN" => "N",
							"AJAX_MODE" => "N",
							"AJAX_OPTION_ADDITIONAL" => "",
							"AJAX_OPTION_HISTORY" => "N",
							"AJAX_OPTION_JUMP" => "N",
							"AJAX_OPTION_STYLE" => "N",
							"CACHE_FILTER" => "Y",
							"CACHE_GROUPS" => "Y",
							"CACHE_TIME" => "36000000",
							"CACHE_TYPE" => "A",
							"CHECK_DATES" => "Y",
							"DETAIL_URL" => "",
							"DISPLAY_BOTTOM_PAGER" => "N",
							"DISPLAY_DATE" => "N",
							"DISPLAY_NAME" => "N",
							"DISPLAY_PICTURE" => "Y",
							"DISPLAY_PREVIEW_TEXT" => "Y",
							"DISPLAY_TOP_PAGER" => "N",
							"FIELD_CODE" => array("ID", "CODE", "NAME", "PREVIEW_TEXT", "PREVIEW_PICTURE", "DETAIL_PICTURE"),
							"FILTER_NAME" => "",
							"HIDE_LINK_WHEN_NO_DETAIL" => "N",
							"IBLOCK_ID" => "9",
							"IBLOCK_TYPE" => "blocks",
							"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
							"INCLUDE_SUBSECTIONS" => "N",
							"MESSAGE_404" => "",
							"NEWS_COUNT" => "1",
							"PAGER_BASE_LINK_ENABLE" => "N",
							"PAGER_DESC_NUMBERING" => "N",
							"PAGER_DESC_NUMBERING_CACHE_TIME" => "36000",
							"PAGER_SHOW_ALL" => "N",
							"PAGER_SHOW_ALWAYS" => "N",
							"PAGER_TEMPLATE" => ".default",
							"PAGER_TITLE" => "Новости",
							"PARENT_SECTION" => "",
							"PARENT_SECTION_CODE" => "",
							"PREVIEW_TRUNCATE_LEN" => "",
							"PROPERTY_CODE" => array("NAME"),
							"SET_BROWSER_TITLE" => "N",
							"SET_LAST_MODIFIED" => "N",
							"SET_META_DESCRIPTION" => "N",
							"SET_META_KEYWORDS" => "N",
							"SET_STATUS_404" => "N",
							"SET_TITLE" => "N",
							"SHOW_404" => "N",
							"SORT_BY1" => "SORT",
							"SORT_BY2" => "ID",
							"SORT_ORDER1" => "ASC",
							"SORT_ORDER2" => "ASC",
							"STRICT_SECTION_CHECK" => "N"
						)
					);?>
	                <div class="footer-menu">
	                    <div class="footer-menu-block">
	                        <div class="footer-menu-title">
	                            Услуги
	                        </div>
	                        <?$APPLICATION->IncludeComponent(
								"bitrix:menu",
								"footer",
								Array(
									"ALLOW_MULTI_SELECT" => "N",
									"CHILD_MENU_TYPE" => "",
									"DELAY" => "N",
									"MAX_LEVEL" => "1",
									"MENU_CACHE_GET_VARS" => array(""),
									"MENU_CACHE_TIME" => "86400",
									"MENU_CACHE_TYPE" => "A",
									"MENU_CACHE_USE_GROUPS" => "Y",
									"ROOT_MENU_TYPE" => "services",
									"USE_EXT" => "Y"
								)
							);?>
	                    </div>
	                    <div class="footer-menu-block">
	                        <div class="footer-menu-title">
	                            Навигация
	                        </div>
	                        <?$APPLICATION->IncludeComponent(
								"bitrix:menu",
								"footer",
								Array(
									"ALLOW_MULTI_SELECT" => "N",
									"CHILD_MENU_TYPE" => "",
									"DELAY" => "N",
									"MAX_LEVEL" => "1",
									"MENU_CACHE_GET_VARS" => array(""),
									"MENU_CACHE_TIME" => "86400",
									"MENU_CACHE_TYPE" => "A",
									"MENU_CACHE_USE_GROUPS" => "Y",
									"ROOT_MENU_TYPE" => "footer",
									"USE_EXT" => "Y"
								)
							);?>
	                    </div>
	                </div>
	                <?$APPLICATION->IncludeComponent(
						"bitrix:news.list",
						"footer_contacts",
						Array(
							"BLOCK_TITLE" => "Будем на связи",
							"ACTIVE_DATE_FORMAT" => "d.m.Y",
							"ADD_SECTIONS_CHAIN" => "N",
							"AJAX_MODE" => "N",
							"AJAX_OPTION_ADDITIONAL" => "",
							"AJAX_OPTION_HISTORY" => "N",
							"AJAX_OPTION_JUMP" => "N",
							"AJAX_OPTION_STYLE" => "N",
							"CACHE_FILTER" => "Y",
							"CACHE_GROUPS" => "Y",
							"CACHE_TIME" => "36000000",
							"CACHE_TYPE" => "A",
							"CHECK_DATES" => "Y",
							"DETAIL_URL" => "",
							"DISPLAY_BOTTOM_PAGER" => "N",
							"DISPLAY_DATE" => "N",
							"DISPLAY_NAME" => "N",
							"DISPLAY_PICTURE" => "Y",
							"DISPLAY_PREVIEW_TEXT" => "Y",
							"DISPLAY_TOP_PAGER" => "N",
							"FIELD_CODE" => array(),
							"FILTER_NAME" => "",
							"HIDE_LINK_WHEN_NO_DETAIL" => "N",
							"IBLOCK_ID" => "11",
							"IBLOCK_TYPE" => "blocks",
							"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
							"INCLUDE_SUBSECTIONS" => "N",
							"MESSAGE_404" => "",
							"NEWS_COUNT" => "1",
							"PAGER_BASE_LINK_ENABLE" => "N",
							"PAGER_DESC_NUMBERING" => "N",
							"PAGER_DESC_NUMBERING_CACHE_TIME" => "36000",
							"PAGER_SHOW_ALL" => "N",
							"PAGER_SHOW_ALWAYS" => "N",
							"PAGER_TEMPLATE" => ".default",
							"PAGER_TITLE" => "Новости",
							"PARENT_SECTION" => "",
							"PARENT_SECTION_CODE" => "",
							"PREVIEW_TRUNCATE_LEN" => "",
							"PROPERTY_CODE" => array("LINK_VK", "LINK_TG", "LINK_WA", "LINK_BE", "LINK_DF", "LINK_YT", "EMAIL", "PHONE"),
							"SET_BROWSER_TITLE" => "N",
							"SET_LAST_MODIFIED" => "N",
							"SET_META_DESCRIPTION" => "N",
							"SET_META_KEYWORDS" => "N",
							"SET_STATUS_404" => "N",
							"SET_TITLE" => "N",
							"SHOW_404" => "N",
							"SORT_BY1" => "SORT",
							"SORT_BY2" => "ID",
							"SORT_ORDER1" => "ASC",
							"SORT_ORDER2" => "ASC",
							"STRICT_SECTION_CHECK" => "N"
						)
					);?>
	            </div>
	            <div class="footer-form" id="project_form">
	                <?$APPLICATION->IncludeComponent(
					"impro:form", "footer_project",
					Array(
						"USE_RECAPTCHA" => "N",
						"ENABLE_ANTI_SPAM" => "Y",
						"IBLOCK_TYPE" => "forms",
						"IBLOCK_ID" => 5,
						"AJAX_MODE" => "N",
						"AJAX_OPTION_JUMP" => "N",
						"AJAX_OPTION_STYLE" => "N",
						"AJAX_OPTION_HISTORY" => "N",
						"CACHE_TYPE" => "N",
						"CACHE_TIME" => "100000",
						"AJAX_OPTION_ADDITIONAL" => "",
						"SUCCESS_MESSAGE" => '<p>Наш менеджер перезвонит вам в ближайшее время.</p>',
						"SEND_BUTTON_NAME" => "Отправить",
						"SEND_BUTTON_CLASS" => "btn btn-default",
						"DISPLAY_CLOSE_BUTTON" => "N",
						"POPUP" => "N",
						"SHOW_LICENCE" => "Y",
						"CLOSE_BUTTON_NAME" => "",
						"CLOSE_BUTTON_CLASS" => "",
						"IS_PLACEHOLDER" => "Y",
						"INPUT_CLASS" => "footer-form-input",
						"FORM_CLASS" => "footer-form-form"
					)
				);?>
	            </div>
	        </div>
	    </div>
	    <div class="footer-bottom">
	        <div class="footer-bt container">
	            <?$APPLICATION->IncludeComponent(
					"bitrix:news.list",
					"footer_address",
					Array(
						"ACTIVE_DATE_FORMAT" => "d.m.Y",
						"ADD_SECTIONS_CHAIN" => "N",
						"AJAX_MODE" => "N",
						"AJAX_OPTION_ADDITIONAL" => "",
						"AJAX_OPTION_HISTORY" => "N",
						"AJAX_OPTION_JUMP" => "N",
						"AJAX_OPTION_STYLE" => "N",
						"CACHE_FILTER" => "Y",
						"CACHE_GROUPS" => "Y",
						"CACHE_TIME" => "36000000",
						"CACHE_TYPE" => "A",
						"CHECK_DATES" => "Y",
						"DETAIL_URL" => "",
						"DISPLAY_BOTTOM_PAGER" => "N",
						"DISPLAY_DATE" => "N",
						"DISPLAY_NAME" => "N",
						"DISPLAY_PICTURE" => "Y",
						"DISPLAY_PREVIEW_TEXT" => "Y",
						"DISPLAY_TOP_PAGER" => "N",
						"FIELD_CODE" => array(),
						"FILTER_NAME" => "",
						"HIDE_LINK_WHEN_NO_DETAIL" => "N",
						"IBLOCK_ID" => "11",
						"IBLOCK_TYPE" => "blocks",
						"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
						"INCLUDE_SUBSECTIONS" => "N",
						"MESSAGE_404" => "",
						"NEWS_COUNT" => "1",
						"PAGER_BASE_LINK_ENABLE" => "N",
						"PAGER_DESC_NUMBERING" => "N",
						"PAGER_DESC_NUMBERING_CACHE_TIME" => "36000",
						"PAGER_SHOW_ALL" => "N",
						"PAGER_SHOW_ALWAYS" => "N",
						"PAGER_TEMPLATE" => ".default",
						"PAGER_TITLE" => "Новости",
						"PARENT_SECTION" => "",
						"PARENT_SECTION_CODE" => "",
						"PREVIEW_TRUNCATE_LEN" => "",
						"PROPERTY_CODE" => array("ADDRESS", "CITY", "PHONE"),
						"SET_BROWSER_TITLE" => "N",
						"SET_LAST_MODIFIED" => "N",
						"SET_META_DESCRIPTION" => "N",
						"SET_META_KEYWORDS" => "N",
						"SET_STATUS_404" => "N",
						"SET_TITLE" => "N",
						"SHOW_404" => "N",
						"SORT_BY1" => "SORT",
						"SORT_BY2" => "ID",
						"SORT_ORDER1" => "ASC",
						"SORT_ORDER2" => "ASC",
						"STRICT_SECTION_CHECK" => "N"
					)
				);?>
	            <div class="footer-bt-right">
	                <?$APPLICATION->IncludeComponent(
						"bitrix:menu",
						"bottom",
						Array(
							"ALLOW_MULTI_SELECT" => "N",
							"CHILD_MENU_TYPE" => "",
							"DELAY" => "N",
							"MAX_LEVEL" => "1",
							"MENU_CACHE_GET_VARS" => array(""),
							"MENU_CACHE_TIME" => "86400",
							"MENU_CACHE_TYPE" => "A",
							"MENU_CACHE_USE_GROUPS" => "Y",
							"ROOT_MENU_TYPE" => "bottom",
							"USE_EXT" => "N"
						)
					);?>
	                <div class="footer-copy">
	                    <?$APPLICATION->IncludeFile(SITE_DIR."include/copyright.php", Array(), Array(
						"MODE" => "php",
						"NAME" => "",
						"TEMPLATE" => "include_area.php",
					)
					);?>
	                </div>
	            </div>
	        </div>
	    </div>
	</footer>
	</div>
	<div id="popup_iframe_wrapper"></div>
	<?$APPLICATION->IncludeComponent(
		"impro:form", "popup",
		Array(
			"USE_RECAPTCHA" => "N",
			"IBLOCK_TYPE" => "forms",
			"IBLOCK_ID" => 19,
			"AJAX_MODE" => "Y",
			"AJAX_OPTION_JUMP" => "N",
			"AJAX_OPTION_STYLE" => "N",
			"AJAX_OPTION_HISTORY" => "N",
			"CACHE_TYPE" => "N",
			"CACHE_TIME" => "100000",
			"AJAX_OPTION_ADDITIONAL" => "",
			"SUCCESS_MESSAGE" => '<p>Ваше сообщение отправлено!</p>',
			"SEND_BUTTON_NAME" => "Отправить",
			"SEND_BUTTON_CLASS" => "btn btn-default",
			"DISPLAY_CLOSE_BUTTON" => "N",
			"POPUP" => "Y",
			"SHOW_LICENCE" => "Y",
			"CLOSE_BUTTON_NAME" => "",
			"CLOSE_BUTTON_CLASS" => "",
			"IS_PLACEHOLDER" => "Y",
			"INPUT_CLASS" => "footer-form-input",
			"FORM_CLASS" => "popup__form"
		)
	);?>
	<script src="<?=SITE_TEMPLATE_PATH;?>/assets/js/jquery-1.11.0.js"></script>
	<script src="<?=SITE_TEMPLATE_PATH;?>/assets/js/jquery.validate.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.js"
	    integrity="sha512-HGOnQO9+SP1V92SrtZfjqxxtLmVzqZpjFFekvzZVWoiASSQgSr4cw9Kqd2+l8Llp4Gm0G8GIFJ4ddwZilcdb8A=="
	    crossorigin="anonymous" referrerpolicy="no-referrer"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/wow/1.1.2/wow.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.10.2/lottie.min.js"></script>
	<script src="https://unpkg.com/@lottiefiles/lottie-player@1/dist/lottie-player.js"></script>
	<script src="https://unpkg.com/typed.js@2.1.0/dist/typed.umd.js"></script>
	<script src="<?=SITE_TEMPLATE_PATH;?>/assets/js/vendor/jquery.maskedinput.min.js"></script>
	<script src="https://unpkg.com/@lottiefiles/lottie-interactivity@latest/dist/lottie-interactivity.min.js"></script>
	<script src="https://unpkg.com/@lottiefiles/dotlottie-wc@0.6.2/dist/dotlottie-wc.js" type="module"></script>
	<?if(defined('IS_SERVICE_DETAIL_PAGE') && IS_SERVICE_DETAIL_PAGE):?>
	<script
	    src="<?=CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/components/bitrix/news.list/service_work_stages/scroll.js');?>">
	</script>
	<?endif;?>
	<script src="<?= CUtil::GetAdditionalFileURL(SITE_TEMPLATE_PATH . '/assets/js/app.min.js') ?>"></script>
	<?php
	global $USER;
	if ($USER->IsAuthorized() && $USER->IsAdmin()
		&& \Bitrix\Main\Loader::includeModule('impro.aiassistant')
		&& \Alver\Impro\AiAssistant\Assistant::canUse()) {
		\Bitrix\Main\Composite\Page::getInstance()->markNonCacheable();
		require $_SERVER['DOCUMENT_ROOT'] . '/local/modules/impro.aiassistant/widget.php';
	}
	?>
	</body>

	</html>
