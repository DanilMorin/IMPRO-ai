<?php

use Alver\Impro\Cache;
use Bitrix\Iblock;

$arResult['CLIENTS'] = [];

$res = \CIBlockElement::GetList([], [
	'IBLOCK_ID' => Cache::$arIBlocks[SITE_ID]['content']['clients'][0]
], false, false, ['ID', 'NAME', 'PREVIEW_PICTURE']);
while($item = $res->Fetch()){
	$ipropValues = new Iblock\InheritedProperty\ElementValues($item["IBLOCK_ID"], $item["ID"]);
	$item["IPROPERTY_VALUES"] = $ipropValues->getValues();

	Iblock\Component\Tools::getFieldImageData(
		$item,
		array('PREVIEW_PICTURE'),
		Iblock\Component\Tools::IPROPERTY_ENTITY_ELEMENT,
		'IPROPERTY_VALUES'
	);
	
	$arResult['CLIENTS'][$item['ID']] = $item;
}