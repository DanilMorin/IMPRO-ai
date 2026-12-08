<?php

use \Nne\Inspire\Tools\Cache;

$arResult['PERIODS'] = [];

$arResult['CARS'] = Cache::CIBlockElement_GetList([
	'SORT' => 'asc',
	'CACHE' => [
		'TAG'   => Cache::GetIBlockCacheTag(Cache::$arIBlocks[SITE_ID]['content']['subscribe'][0]),
		'MULTI' => 'Y'
	]
], [
	'IBLOCK_ID' 	=> Cache::$arIBlocks[SITE_ID]['content']['subscribe'][0],
	'ACTIVE'		=> 'Y',
	'SECTION_CODE'	=> SITE_ID,
	'ACTIVE_DATE'	=> 'Y',
], false, false, ['ID', 'XML_ID', 'NAME', 'PROPERTY_PRICE_3M', 'PROPERTY_PRICE_9M']);


$res = \CIBlockPropertyEnum::GetList([], [
	"IBLOCK_ID"	=> $arParams['IBLOCK_ID'],
	"CODE"		=> "PERIOD"
]);
while($item = $res->Fetch())
{
	$arResult['PERIODS'][$item['ID']] = $item;
}