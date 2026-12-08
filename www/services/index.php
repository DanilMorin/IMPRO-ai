<?
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if (!defined('ERROR_404') && class_exists('\Bitrix\Main\Loader') && \Bitrix\Main\Loader::includeModule('iblock')) {
	$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
	$requestPath = '/' . trim(urldecode((string)$requestPath), '/') . '/';
	$servicesPrefix = '/services/';

	if (strpos($requestPath, $servicesPrefix) === 0 && $requestPath !== $servicesPrefix) {
		$relativePath = trim(substr($requestPath, strlen($servicesPrefix)), '/');

		if ($relativePath !== '') {
			$pathParts = array_values(array_filter(explode('/', $relativePath), static fn($part) => $part !== ''));
			$isIntegrationAlias = ($pathParts[0] ?? '') === 'integration';
			if ($isIntegrationAlias) {
				$pathParts[0] = 'integrations';
				$relativePath = implode('/', $pathParts);
			}
			$exists = false;
			$breadcrumbSectionId = 0;

			if ($pathParts) {
				$lastPart = array_pop($pathParts);
				$sectionCodePath = implode('/', $pathParts);
				$currentSectionId = CIBlockFindTools::GetSectionIDByCodePath(10, $relativePath);

				if ($currentSectionId > 0) {
					$GLOBALS['serviceCurrentSection'] = CIBlockSection::GetList(
						[],
						['IBLOCK_ID' => 10, 'ID' => $currentSectionId],
						false,
						['ID', 'NAME', 'CODE', 'DESCRIPTION', 'DESCRIPTION_TYPE', 'IBLOCK_SECTION_ID', 'UF_CASE_AREAS']
					)->Fetch();
					$exists = (bool)$GLOBALS['serviceCurrentSection'];
					$breadcrumbSectionId = $currentSectionId;
				} elseif ($sectionCodePath !== '' && $lastPart !== '') {
					$sectionId = CIBlockFindTools::GetSectionIDByCodePath(10, $sectionCodePath);
					if ($sectionId > 0) {
						$element = CIBlockElement::GetList(
							array(),
							array(
								'IBLOCK_ID' => 10,
								'ACTIVE' => 'Y',
								'CHECK_PERMISSIONS' => 'Y',
								'CODE' => $lastPart,
								'SECTION_ID' => $sectionId,
								'INCLUDE_SUBSECTIONS' => 'N',
							),
							false,
							array('nTopCount' => 1),
							array('ID')
						)->Fetch();
						$exists = (bool)$element;
						if ($exists) {
							define('IS_SERVICE_DETAIL_PAGE', true);
							$breadcrumbSectionId = $sectionId;
						}
					}
				}
			}

			if ($exists && $breadcrumbSectionId > 0) {
				$GLOBALS['serviceBreadcrumbSections'] = [];
				$sectionPath = '/services/';
				$sectionChain = CIBlockSection::GetNavChain(10, $breadcrumbSectionId, ['ID', 'NAME', 'CODE']);
				while ($section = $sectionChain->Fetch()) {
					$sectionPath .= rawurlencode($section['CODE']) . '/';
					$GLOBALS['serviceBreadcrumbSections'][] = [
						'TITLE' => $section['NAME'],
						'LINK' => $sectionPath,
					];
				}
			}

			if (!$exists) {
				CHTTP::SetStatus('404 Not Found');
				define('ERROR_404', 'Y');
			} elseif ($isIntegrationAlias) {
				$redirectUrl = '/services/' . $relativePath . '/';
				$queryString = trim((string)($_SERVER['QUERY_STRING'] ?? ''));
				if ($queryString !== '') {
					$redirectUrl .= '?' . $queryString;
				}
				LocalRedirect($redirectUrl, false, '301 Moved Permanently');
				exit;
			}
		}
	}
}

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle(!empty($GLOBALS['serviceCurrentSection']['NAME'])
	? $GLOBALS['serviceCurrentSection']['NAME']
	: "Услуги");
?><?$APPLICATION->IncludeComponent(
	"bitrix:news", 
	"services", 
	[
		"ADD_ELEMENT_CHAIN" => "Y",
		"ADD_SECTIONS_CHAIN" => "Y",
		"AJAX_MODE" => "N",
		"AJAX_OPTION_ADDITIONAL" => "",
		"AJAX_OPTION_HISTORY" => "N",
		"AJAX_OPTION_JUMP" => "N",
		"AJAX_OPTION_STYLE" => "Y",
		"BROWSER_TITLE" => "-",
		"CACHE_FILTER" => "N",
		"CACHE_GROUPS" => "Y",
		"CACHE_TIME" => "36000000",
		"CACHE_TYPE" => "A",
		"CHECK_DATES" => "Y",
		"DETAIL_ACTIVE_DATE_FORMAT" => "d.m.Y",
		"DETAIL_DISPLAY_BOTTOM_PAGER" => "N",
		"DETAIL_DISPLAY_TOP_PAGER" => "N",
		"DETAIL_FIELD_CODE" => [
			0 => "",
			1 => "",
		],
		"DETAIL_PAGER_SHOW_ALL" => "Y",
		"DETAIL_PAGER_TEMPLATE" => "",
		"DETAIL_PAGER_TITLE" => "Страница",
		"DETAIL_PROPERTY_CODE" => [
			0 => "MIN_PRICE",
			1 => "MIN_TIME",
			2 => "DOP_TEXT_TITLE",
			3 => "DIGITAL_MAIN_TEXT",
			4 => "DIGITAL_DOP_TEXT",
			5 => "HOW_TITLE",
			6 => "CASE_AREAS",
			7 => "MOCAP_TITLE",
			8 => "MOCAP_IMAGES",
			9 => "SERVICE_MAKET_CONTENT",
			10 => "SERVICE_MAKET_ACTIVE",
			11 => "PRICE_SERVICE_TITLE",
			12 => "PRICE_SERVICE_DESC",
			13 => "PRICE_SERVICE_COST_VALUE",
			14 => "HERO_ACHIEVEMENTS",
		],
		"DETAIL_SET_CANONICAL_URL" => "N",
		"DISPLAY_BOTTOM_PAGER" => "Y",
		"DISPLAY_DATE" => "Y",
		"DISPLAY_NAME" => "Y",
		"DISPLAY_PICTURE" => "Y",
		"DISPLAY_PREVIEW_TEXT" => "Y",
		"DISPLAY_TOP_PAGER" => "N",
		"FILE_404" => "",
		"FILTER_FIELD_CODE" => [
			0 => "",
			1 => "",
		],
		"FILTER_NAME" => "arServicesFilter",
		"FILTER_PROPERTY_CODE" => [
			0 => "",
			1 => "",
		],
		"HIDE_LINK_WHEN_NO_DETAIL" => "N",
		"IBLOCK_ID" => "10",
		"IBLOCK_TYPE" => "products",
		"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
		"LIST_ACTIVE_DATE_FORMAT" => "d.m.Y",
		"LIST_FIELD_CODE" => [
			0 => "",
			1 => "",
		],
		"LIST_PROPERTY_CODE" => [
			0 => "",
			1 => "",
		],
		"MESSAGE_404" => "",
		"META_DESCRIPTION" => "-",
		"META_KEYWORDS" => "-",
		"NEWS_COUNT" => "10",
		"PAGER_BASE_LINK_ENABLE" => "N",
		"PAGER_DESC_NUMBERING" => "N",
		"PAGER_DESC_NUMBERING_CACHE_TIME" => "36000",
		"PAGER_SHOW_ALL" => "N",
		"PAGER_SHOW_ALWAYS" => "N",
		"PAGER_TEMPLATE" => ".default",
		"PAGER_TITLE" => "Новости",
		"PREVIEW_TRUNCATE_LEN" => "",
		"SEF_FOLDER" => "/services/",
		"SEF_MODE" => "Y",
		"SET_LAST_MODIFIED" => "Y",
		"SET_STATUS_404" => "Y",
		"SET_TITLE" => "Y",
		"SHOW_404" => "Y",
		"SORT_BY1" => "ACTIVE_FROM",
		"SORT_BY2" => "SORT",
		"SORT_ORDER1" => "DESC",
		"SORT_ORDER2" => "ASC",
		"STRICT_SECTION_CHECK" => "Y",
		"USE_CATEGORIES" => "N",
		"USE_FILTER" => "Y",
		"USE_PERMISSIONS" => "N",
		"USE_RATING" => "N",
		"USE_RSS" => "N",
		"USE_SEARCH" => "N",
		"USE_SHARE" => "N",
		"COMPONENT_TEMPLATE" => "services",
		"SEF_URL_TEMPLATES" => [
			"news" => "",
			"section" => "#SECTION_CODE_PATH#/",
			"detail" => "#SECTION_CODE_PATH#/#ELEMENT_CODE#/",
		]
	],
	false
);?><br><?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
