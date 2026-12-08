<?php

$template = 'main_compact';

$APPLICATION->IncludeComponent(
	'bitrix:catalog.smart.filter', $template,
	[
		'IBLOCK_TYPE' => $arParams['IBLOCK_TYPE'],
		'IBLOCK_ID' => $arParams['IBLOCK_ID'],
		'SECTION_ID' => '',
		'PREFILTER_NAME' => 'preFilterCatalog',
		'FILTER_NAME' => $arParams['FILTER_NAME'],
		'PRICE_CODE' => '',
		'CACHE_TYPE' => $arParams['CACHE_TYPE'],
		'CACHE_TIME' => $arParams['CACHE_TIME'],
		'CACHE_GROUPS' => $arParams['CACHE_GROUPS'],
		'SAVE_IN_SESSION' => 'N',
		'FILTER_VIEW_MODE' => 'HORIZONTAL',
		'DISPLAY_ELEMENT_COUNT' => 'Y',
		'POPUP_POSITION' => 'left',
		'AJAX' => "N",
		'INSTANT_RELOAD' => 'Y',
		'XML_EXPORT' => 'N',
		'TEMPLATE_THEME' => 'black',
		'SORT_HTML' => '',
		'SHOW_HINTS' => $arParams['SHOW_HINTS'],
		'CONVERT_CURRENCY' => "N",
		'CURRENCY_ID' => "RUB",
		'SEF_MODE' => (strlen($arResult['URL_TEMPLATES']['smart_filter']) ? 'Y' : 'N'),
		'SEF_RULE' => $arResult['FOLDER'].$arResult['URL_TEMPLATES']['smart_filter'],
		'SMART_FILTER_PATH' => $arResult['VARIABLES']['SMART_FILTER_PATH'],
		'HIDE_NOT_AVAILABLE' => "Y",
		'SEF_RULE_FILTER' => $arResult['URL_TEMPLATES']['smart_filter'],
	],
	$component
);