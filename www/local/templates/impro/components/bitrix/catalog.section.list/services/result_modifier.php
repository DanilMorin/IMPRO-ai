<?php

use Alver\Impro\Cache;
use Bitrix\Iblock;

global $DB;

$targetSectionId = (int)($arParams['TARGET_SECTION_ID'] ?? 0);
if ($targetSectionId > 0) {
	$arResult['SECTIONS'] = array_values(array_filter(
		$arResult['SECTIONS'] ?? [],
		static fn($section) => (int)$section['ID'] === $targetSectionId
	));
	$arResult['ITEMS'] = [$targetSectionId => []];

	$items = \CIBlockElement::GetList(
		['SORT' => 'ASC', 'ID' => 'ASC'],
		[
			'IBLOCK_ID' => (int)$arParams['IBLOCK_ID'],
			'ACTIVE' => 'Y',
			'ACTIVE_DATE' => 'Y',
			'SECTION_ID' => $targetSectionId,
			'INCLUDE_SUBSECTIONS' => 'N',
		],
		false,
		false,
		['ID', 'NAME', 'DETAIL_PAGE_URL', 'PROPERTY_MIN_PRICE']
	);
	while ($item = $items->GetNext()) {
		$arResult['ITEMS'][$targetSectionId][] = $item;
	}

	return;
}

$arResult['ITEMS'] = $arResult['BENEFITS'] = $arResult['DIRECTIONS'] = [];

$res = \CIBlockElement::GetList([], [
	'IBLOCK_ID' 			=> Cache::$arIBlocks[SITE_ID]['products']['service_areas'][0],
	'ACTIVE'				=> 'Y',
	'ACTIVE_DATE'			=> 'Y',
], false, false, ['ID', 'NAME', 'PROPERTY_NAME', 'PROPERTY_PRICE']);
while($arItem = $res->Fetch())
{
	$arResult['DIRECTIONS'][$arItem['ID']] = $arItem;
}

$res = \CIBlockElement::GetList([], [
	'IBLOCK_ID' 			=> $arParmas['IBLOCK_ID'],
	'ACTIVE'				=> 'Y',
	'ACTIVE_DATE'			=> 'Y',
	'!IBLOCK_SECTION_ID' 	=> false,
], false, false, ['ID', 'NAME', 'DETAIL_PAGE_URL', 'IBLOCK_SECTION_ID', 'PROPERTY_MIN_PRICE']);
while($arItem = $res->GetNext())
{
	$arResult['ITEMS'][$arItem['IBLOCK_SECTION_ID']][] = $arItem;
}

$res = $DB->Query('SELECT * FROM `impro_service_benefits`');
while($item = $res->Fetch())
{
	$arResult['BENEFITS'][$item['ID']] = [
		'ID' => (int)$item['ID'],
		'NAME' => $item['UF_NAME'],
		'ICON' => $item['UF_ICON'] ? [
			'SRC' => \CFile::GetPath($item['UF_ICON']),
			'ALT' => $item['UF_NAME']
		]: null
	];
}

if($arResult['SECTIONS'])
{
	foreach($arResult['SECTIONS'] AS $index => $arSection)
	{
		$arSection['ICONS'] = [];
		
		if($arSection['UF_ICONS'])
		{
			if($arIcons = explode(",", $arSection['UF_ICONS']))
			{
				foreach($arIcons AS $iconName)
				{
					$path = SITE_TEMPLATE_PATH . '/assets/img/icon/' . $iconName;
					if(file_exists($_SERVER['DOCUMENT_ROOT'] . $path))
					{
						$arSection['ICONS'][] = [
							'SRC' 	=> $path,
							'NAME' 	=> $iconName,
							'ALT' 	=> $iconName,
						];
					}
				}
			}
		}
		
		$arResult['SECTIONS'][$index] = $arSection;
	}
}
