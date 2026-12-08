<?php

if (php_sapi_name() !== "cli")
{
    // \Bitrix\Main\Loader::includeModule('shestpa.lastmodified');
}

// define("IBLOCK_ID_CATALOG", 1);
// define("IBLOCK_ID_VENDORS", 2);

// if (!function_exists('custom_mail') && COption::GetOptionString("webprostor.smtp", "USE_MODULE") == "Y")
// {
   // function custom_mail($to, $subject, $message, $additional_headers='', $additional_parameters='')
   // {
      // if(CModule::IncludeModule("webprostor.smtp"))
      // {
         // $smtp = new CWebprostorSmtp("s1");
         // $result = $smtp->SendMail($to, $subject, $message, $additional_headers, $additional_parameters);

         // if($result)
            // return true;
         // else
            // return false;
      // }
   // }
// }

include __DIR__ . "/../../vendor/autoload.php";
include "functions.php";
include "events.php";