<?php

use Bitrix\Main\EventManager;
EventManager::getInstance()->addEventHandler(
	"main",
	"onProlog",
	function(){
		global $APPLICATION;
		if($APPLICATION->GetCurPage(false) !== strtolower($APPLICATION->GetCurPage(false)))
		{
			LocalRedirect(strtolower($APPLICATION->GetCurPage(false)));
		}
	}
);

EventManager::getInstance()->addEventHandler("main", "OnEndBufferContent", "OnEndBufferContentHandler");

function OnEndBufferContentHandler(&$content)
{	
	if(!checkIndexBot())
	{
		return;
	}
	
	global $USER, $APPLICATION;

	
   if((is_object($USER) && $USER->IsAuthorized()) || strpos($APPLICATION->GetCurDir(), "/bitrix/")!==false) return;
   if($APPLICATION->GetProperty("save_kernel") == "Y") return;
   if($APPLICATION->GetCurPage(false) !== "/") return;

   $arPatternsToRemove = Array(
      '/<script.+?src=".+?js\/main\/jquery\/jquery\-3\.6\.0\.min\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?js\/main\/core\/core\.min\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?bquadro\/cookienoties\/src\/script\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?main\/popup\/dist\/main\.popup\.bundle\.min\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?pull\/protobuf\/model\.min\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?pull\/protobuf\/protobuf\.min\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?rest\/client\/rest\.client\.min\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?pull\/client\/pull\.client\.min\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?kernel_main\/kernel_main\.js\?\d+"><\/script\>/',
      '/<script.+?src=".+?kernel_main\/kernel_main_v1\.js\?\d+"><\/script\>/',
      // '/<script.+?src=".+?bitrix\/js\/main\/core\/core[^"]+"><\/script\>/',
      '/<script.+?>BX\.(setCSSList|setJSList)\(\[.+?\]\).*?<\/script>/',
      '/<script.+?>if\(\!window\.BX\)window\.BX.+?<\/script>/',
      '/<script[^>]+?>\(window\.BX\|\|top\.BX\)\.message[^<]+<\/script>/',
	  
	  '/<link.+?href=".+?kernel_main\/kernel_main\.css\?\d+"[^>]+>/',
	  '/<link.+?href=".+?main\/popup\.min\.css\?\d+"[^>]+>/',
	  '/<link.+?href=".+?dist\/ui\.design\-tokens\.min\.css\?\d+"[^>]+>/',
	  '/<link.+?href=".+?cookienoties\/styles\/style\.css\?\d+"[^>]+>/',
   );

   $content = preg_replace($arPatternsToRemove, "", $content);
   $content = preg_replace("/\n{2,}/", "\n\n", $content);
}

EventManager::getInstance()->addEventHandler("main", "OnAfterUserUpdate", "\Alver\Impro\Cache::ClearTagByUser");
EventManager::getInstance()->addEventHandler("iblock", "OnAfterIBlockAdd", "\Alver\Impro\Cache::ClearTagIBlock");
EventManager::getInstance()->addEventHandler("iblock", "OnAfterIBlockUpdate", "\Alver\Impro\Cache::ClearTagIBlock");
EventManager::getInstance()->addEventHandler("iblock", "OnBeforeIBlockDelete", "\Alver\Impro\Cache::ClearTagIBlockBeforeDelete");
EventManager::getInstance()->addEventHandler("iblock", "OnAfterIBlockElementAdd", "\Alver\Impro\Cache::ClearTagIBlockElement");
EventManager::getInstance()->addEventHandler("iblock", "OnAfterIBlockElementUpdate", "\Alver\Impro\Cache::ClearTagIBlockElement");
EventManager::getInstance()->addEventHandler("iblock", "OnAfterIBlockElementDelete", "\Alver\Impro\Cache::ClearTagIBlockElement");
EventManager::getInstance()->addEventHandler("iblock", "OnAfterIBlockSectionAdd", "\Alver\Impro\Cache::ClearTagIBlockSection");
EventManager::getInstance()->addEventHandler("iblock", "OnAfterIBlockSectionUpdate", "\Alver\Impro\Cache::ClearTagIBlockSection");
EventManager::getInstance()->addEventHandler("iblock", "OnBeforeIBlockSectionDelete", "\Alver\Impro\Cache::ClearTagIBlockSectionBeforeDelete");