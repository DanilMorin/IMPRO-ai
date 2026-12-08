<?php

use Alver\Impro\Cache;
use Bitrix\Iblock;

$arResult['AREAS'] = [];
$arResult['SUBJECTS'] = [];
$arResult['ACHIEVEMENTS'] = [];
$arResult['TOTAL'] = \CIBlockElement::GetList([], [
	'IBLOCK_ID' => $arParams['IBLOCK_ID'],
	'ACTIVE' => "Y",
	'ACTIVE_DATE' => "Y",
], []);

$res = \CIBlockElement::GetList([], [
	'IBLOCK_ID' => Cache::$arIBlocks[SITE_ID]['products']['service_areas'][0]
], false, false, ['ID', 'CODE', 'NAME']);
while($arItem = $res->Fetch())
{
	$arResult['AREAS'][$arItem['ID']] = [
		'ID' => $arItem['NAME'],
		'CODE' => $arItem['CODE'],
		'NAME' => $arItem['NAME'],
	];
}

$res = \CIBlockElement::GetList([], [
	'IBLOCK_ID' => Cache::$arIBlocks[SITE_ID]['content']['achievements'][0]
], false, false, ['ID', 'CODE', 'NAME', 'PROPERTY_ICON']);
while($arItem = $res->Fetch())
{
	$arResult['ACHIEVEMENTS'][$arItem['ID']] = [
		'ID' => $arItem['ID'],
		'CODE' => $arItem['CODE'],
		'NAME' => $arItem['NAME'],
		'ICON' => $arItem['PROPERTY_ICON_VALUE'] ? \CFile::GetPath($arItem['PROPERTY_ICON_VALUE']) : null
	];
}


$res = \CIBlockElement::GetList([], [
	'IBLOCK_ID' => Cache::$arIBlocks[SITE_ID]['products']['case_theme'][0]
], false, false, ['ID', 'CODE', 'NAME']);
while($arItem = $res->Fetch())
{
	$arResult['SUBJECTS'][$arItem['ID']] = [
		'ID' => $arItem['NAME'],
		'CODE' => $arItem['CODE'],
		'NAME' => $arItem['NAME'],
	];
}