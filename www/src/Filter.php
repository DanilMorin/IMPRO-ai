<?php

namespace Alver\Impro;

class Filter
{
	public static function checkActiveFilterPage($arOptions = ['SEF_URL' => '', 'GLOBAL_FILTER' => ''])
	{
		$sefUrl = is_array($arOptions) ? $arOptions['SEF_URL'] : $arOptions;
		if ($sefUrl) {
			global $APPLICATION;
			$arParseStr = [];
			if (isset($sefUrl) && strripos($sefUrl, "#SMART_FILTER_PATH#")) {

				$isSmartFilter = str_replace("#SMART_FILTER_PATH#", "(.*?)", $sefUrl);
				$isSmartFilter = preg_replace('/^#[a-zA-Z_]+#/i', "", $isSmartFilter);
				$isSmartFilter = str_replace("/", "\/", $isSmartFilter);
				preg_match("/".$isSmartFilter."/i", $APPLICATION->GetCurPage(), $arParseStr);
			}
			return $arParseStr;
		}

		if (is_array($arOptions) && $arOptions['GLOBAL_FILTER']) {
			$uri = new \Bitrix\Main\Web\Uri(\Bitrix\Main\Context::getCurrent()->getRequest()->getRequestUri());
			$uri->deleteParams(\Bitrix\Main\HttpRequest::getSystemParameters());
			$pageURL = $uri->GetUri();
			return strpos($pageURL, 'set_filter') !== false && strpos($pageURL, $arOptions['GLOBAL_FILTER']) !== false;
		}
		return false;
	}
}