<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
    die();


use Bitrix\Main\Page\Asset;
use Bitrix\Main\Localization\Loc;

global $USER;
global $is404;

CAjax::Init();
CJSCore::Init([
    'core',
    'currency',
    'ajax',
    'fx',
	'jquery',
]);

Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . "/assets/js/jquery-1.11.0.js");

\Alver\Impro\Extensions::register();

$curPage = $APPLICATION->GetCurPage(false);
$isHomePage = $APPLICATION->GetCurPage(false) === "/";
$isBlogPage = strpos($curPage, "/blog/") !== false;
$isCasesPage = strpos($curPage, "/cases/") !== false;
$isServiceDetailPage = defined('IS_SERVICE_DETAIL_PAGE') && IS_SERVICE_DETAIL_PAGE;
$isServiceSectionPage = !empty($GLOBALS['serviceCurrentSection']);
$isHomeBlogPage = $APPLICATION->GetCurPage(false) === "/blog/";
$isReviewsPage = $APPLICATION->GetCurPage(false) === "/reviews/";
$hideH1 = $APPLICATION->GetDirProperty('HIDE_H1') === "Y";
$textPage = $APPLICATION->GetDirProperty('TEXT_PAGE') === "Y";
$isAuth = $USER->IsAuthorized();
Loc::loadMessages(__FILE__);

$is404 = defined('ERROR_404') && ERROR_404 === 'Y';


Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . "/assets/css/animate.css");
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . "/assets/css/slick.css");
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . "/assets/css/suggestions.min.css");
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . "/assets/css/jquery-ui.css");
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . "/assets/css/app.min.css?v=1.55");
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . "/assets/css/custom.css");
Asset::getInstance()->addCss("/local/templates/impro/styles.css");

if(!checkIndexBot())
{
}


$arSiteOptions = include("site_options.php");
$canonicalUrl = "https://" . SITE_SERVER_NAME . ($APPLICATION->GetCurPage(false) !== '/' ? $APPLICATION->GetCurPage(false) : '');
?>
<!DOCTYPE html>
<html lang="<?= LANGUAGE_ID ?>" data-impro-map-key="<?= htmlspecialcharsbx((string) getenv('IMPRO_MAPS_PUBLIC_KEY')) ?>" data-impro-map-key="<?= htmlspecialcharsbx((string) getenv('IMPRO_MAPS_PUBLIC_KEY')) ?>">
<head>
	<? global $APPLICATION; ?>
	<? IncludeTemplateLangFile(__FILE__); ?>
	<meta charset="UTF-8" />
	<meta
		name="viewport"
		content="width=device-width, initial-scale=1.0"
	/>
	<title><? $APPLICATION->ShowTitle(); ?></title>
	<? Asset::getInstance()->addString('<script>BX.message(' . CUtil::PhpToJSObject($MESS, false) . ')</script>', true); ?>
	<script data-skip-moving="true">
		var arSiteOptions = <?= CUtil::PhpToJSObject($arSiteOptions, false); ?>;
	</script>
	<link rel="canonical" href="<?=$canonicalUrl;?>" />
	<link rel="icon" type="image/png" href="<?=SITE_TEMPLATE_PATH;?>/favicon-96x96.png" sizes="96x96" />
	<link rel="icon" type="image/svg+xml" href="<?=SITE_TEMPLATE_PATH;?>/favicon.svg" />
	<link rel="shortcut icon" href="<?=SITE_TEMPLATE_PATH;?>/favicon.ico" />
	<link rel="apple-touch-icon" sizes="180x180" href="<?=SITE_TEMPLATE_PATH;?>/apple-touch-icon.png" />
	<link rel="manifest" href="<?=SITE_TEMPLATE_PATH;?>/site.webmanifest" />
	<?
	// Alver\Impro\Site::Start();
	$APPLICATION->ShowCSS();
	$APPLICATION->ShowHeadStrings();
	$APPLICATION->ShowHeadScripts();
	$APPLICATION->ShowMeta('description');
	?>
</head>
<body>
	<div>
		<div id="adminPanel"><? $APPLICATION->ShowPanel(); ?></div>
		<header class="header">
			<div class="header-container container">
				<div class="header-left">
					<?if($isHomePage):?>
					<div class="header-logo">
					<?else:?>
					<a href="/" class="header-logo">
					<?endif;?>
						<?$APPLICATION->IncludeFile(SITE_DIR."include/logo.php", Array(), Array(
							"MODE" => "php",
							"NAME" => "",
							"TEMPLATE" => "include_area.php",
						));?>
					<?if($isHomePage):?>
					</div>
					<?else:?>
					</a>
					<?endif;?>
					<?$APPLICATION->IncludeComponent(
						"bitrix:menu",
						"main",
						Array(
							"ALLOW_MULTI_SELECT" => "N",
							"CHILD_MENU_TYPE" => "",
							"DELAY" => "N",
							"MAX_LEVEL" => "1",
							"MENU_CACHE_GET_VARS" => array(""),
							"MENU_CACHE_TIME" => "86400",
							"MENU_CACHE_TYPE" => "A",
							"MENU_CACHE_USE_GROUPS" => "Y",
							"ROOT_MENU_TYPE" => "main",
							"USE_EXT" => "N"
						)
					);?>
				
				   </div>
				   <?$APPLICATION->IncludeComponent(
						"bitrix:news.list",
						"header_contacts",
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
		</header>
		<div class="menu-bottom">
			<?$APPLICATION->IncludeComponent(
				"bitrix:menu",
				"main_mobile",
				Array(
					"ALLOW_MULTI_SELECT" => "N",
					"CHILD_MENU_TYPE" => "",
					"DELAY" => "N",
					"MAX_LEVEL" => "1",
					"MENU_CACHE_GET_VARS" => array(""),
					"MENU_CACHE_TIME" => "86400",
					"MENU_CACHE_TYPE" => "A",
					"MENU_CACHE_USE_GROUPS" => "Y",
					"ROOT_MENU_TYPE" => "main",
					"USE_EXT" => "N"
				)
			);?>
			<div class="menu-bottom__main">
				<button class="btn btn-menu-bottom">
					<span>
						Обсудить проект
					</span>
				</button>
				<div class="menu-bottom-burger">
					<div class="dash"></div>
				</div>
			</div>
		</div>
		<?if(!$isHomePage && !$isBlogPage && !$isCasesPage && !$isServiceDetailPage && !$isServiceSectionPage && !$isReviewsPage && !$is404):?>
		<div class="page-wrapper">
		<section class="page_header">
			<? $APPLICATION->IncludeComponent("bitrix:breadcrumb", "main", array(
				"START_FROM" => "0",
				"PATH" => "",
				"SITE_ID" => "s1"
			)); ?>
			<?$APPLICATION->IncludeComponent(
				"bitrix:main.include",
				"",
				Array(
					"AREA_FILE_RECURSIVE" => "Y",
					"AREA_FILE_SHOW" => "sect",
					"AREA_FILE_SUFFIX" => "top",
					"EDIT_TEMPLATE" => ""
				)
			);?>
		</section>
		<?endif;?>
		<?if($isHomeBlogPage):?>
			<?endif;?>
		<? Alver\Impro\Site::checkRestartBuffer();?>
