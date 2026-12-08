<?php

namespace Alver\Impro;

class Assets
{
	public static function showSpriteIconSvg($fullPath, $class = '', $arOptions = []) {
		$width = ($arOptions['WIDTH'] ? 'width="'.$arOptions['WIDTH'].'"' : '');
		$height = ($arOptions['HEIGHT'] ? 'height="'.$arOptions['HEIGHT'].'"' : '');
		$viewbox = (isset($arOptions['VIEWBOX']) && $arOptions['VIEWBOX'] ? 'viewbox="'.$arOptions['VIEWBOX'].'"' : '');
		if (!isset($arOptions['INLINE']) || $arOptions['INLINE'] !== 'N') {
			$class .= ' inline ';
		}

		$path = $fullPath;
		if(strpos($fullPath, '#') && $hash = substr($fullPath, strpos($fullPath, '#'))) {
			$path = str_replace($hash, '', $fullPath);
		}

		$fileChangeTime = filemtime($_SERVER["DOCUMENT_ROOT"].$path);

		return '<i class="svg inline '.$class.'" aria-hidden="true"><svg '.$width.' '.$height.' '.$viewbox.'><use xlink:href="'.$path.'?'.$fileChangeTime.$hash.'"></use></svg></i>';
	}
}