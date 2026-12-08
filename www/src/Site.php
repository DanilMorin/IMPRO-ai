<?php

namespace Alver\Impro;

class Site
{
	
	public static function checkAjaxRequest() {
		return (
			(
				isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
				strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest'
			) ||
			(strtolower($_REQUEST['ajax']) == 'y' || strtolower($_REQUEST['ajax_get']) == 'y')
		);
	}
	
	public static function checkRestartBuffer($bFront = false, $param = '', $reset = false) {
		global $APPLICATION, $isIndex;
		static $bRestarted, $bFrontRestarted;

		if (!$bFront) {
			if ($bRestarted) {
				die();
			}
		}
		else {
			if ($bFrontRestarted && !$reset) {
				die();
			}
		}

		if (static::checkAjaxRequest()) {
			$APPLICATION->RestartBuffer();
			if (!$bFront) {
				if (!$isIndex) {
					$bRestarted = true;
					$bFrontRestarted = false;
				}
			}
			else {
				if ($param) {
					$context = \Bitrix\Main\Context::getCurrent();
					$request = $context->getRequest();

					if ($request->getQuery('BLOCK') == $param) {
						$bRestarted = false;
						$bFrontRestarted = true;
					}
				}
				else {
					$bRestarted = false;
					$bFrontRestarted = true;
				}
			}
		}
	}
	
	public static function getFormID($code = '', $site = SITE_ID)
	{

		return Cache::$arIBlocks[$site]['forms'][$code][0] ?? 0;
		
	}
}