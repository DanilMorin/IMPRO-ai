<?php

namespace Alver\Impro;

class Extensions
{
    public static function register($templatePath = '')
    {
        $path = $templatePath ? $templatePath : SITE_TEMPLATE_PATH;

        $arConfig = [
            'hint' => [
                'css' => $path.'/assets/css/hint.min.css',
                'js' => $path.'/assets/js/hint.min.js',
            ],
            'input_numeric' => [
                'js' => $path.'/assets/js/input_numeric.js',
            ]
        ];

        foreach ($arConfig as $ext => $arExt) {
            \CJSCore::RegisterExt('impro_'.$ext, array_merge($arExt, ['skip_core' => true]));
        }
    }

    public static function init($arExtensions)
    {
        $arExtensions = is_array($arExtensions) ? $arExtensions : (array) $arExtensions;

        if ($arExtensions) {
            $arExtensions = array_map(function ($ext) {
                return strpos($ext, 'impro') !== false ? $ext : 'impro_'.$ext;
            }, $arExtensions);

            \CJSCore::Init($arExtensions);
        }
    }
}
