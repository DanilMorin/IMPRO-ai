<?
if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Alver\Impro\Cache;

$aMenuLinksExt = array();
if (Loader::includeModule("iblock")) {
	$res = \CIBlockElement::GetList([], [
		'IBLOCK_ID' => Cache::$arIBlocks[SITE_ID]['products']['services'][0],
		'ACTIVE'	=> 'Y'
	], false, false, ['ID','NAME','DETAIL_PAGE_URL']);
	while($item = $res->GetNext())
	{
		$aMenuLinksExt[] = [
			htmlspecialcharsbx($item["~NAME"]),
			$item["~DETAIL_PAGE_URL"],
			$item["~DETAIL_PAGE_URL"],
			array(
				"FROM_IBLOCK" => true,
				"IS_PARENT" => false,
				"DEPTH_LEVEL" => 1,
			),
		];
	}
}

$aMenuLinks = array_merge($aMenuLinks, $aMenuLinksExt);
?>