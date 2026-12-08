<?
use Bitrix\Main\Loader,
	Bitrix\Main\Localization\Loc,
	Bitrix\Main\SystemException;

include_once('const.php');
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

$context = \Bitrix\Main\Application::getInstance()->getContext();
$request = $context->getRequest();

try
{
	\Alver\Impro\Extensions::register();
	
	$APPLICATION->ShowAjaxHead();

	$form_id = $request['form_id'] ?? false;
	$type = $request['type'] ?? false;
	$id = $request['id'] ?? false;
	?>
	<span class="jqmClose close top-close" onclick="window.b24form = false;" title="Закрыть"><?=\Alver\Impro\Assets::showSpriteIconSvg(SITE_TEMPLATE_PATH.'/images/svg/header_icons.svg#close-14-14', '', ['WIDTH' => 14,'HEIGHT' => 14]);?></span>
	
	<?
	if(!$id){
		throw new SystemException('Форма не найдена');
	}

	$isCallBack = $id == \Alver\Impro\Site::getFormID('impro_callback');
	$successMessage = ($isCallBack ? '<p>Наш менеджер перезвонит вам в ближайшее время.</p>' : 'Ваше сообщение отправлено!');
	$APPLICATION->IncludeComponent(
        "impro:form", "popup",
        Array(
            "USE_RECAPTCHA" => "N",
            "IBLOCK_TYPE" => "forms",
            "IBLOCK_ID" => $id,
            "AJAX_MODE" => "Y",
            "AJAX_OPTION_JUMP" => "N",
            "AJAX_OPTION_STYLE" => "N",
            "AJAX_OPTION_HISTORY" => "N",
            "CACHE_TYPE" => "N",
            "CACHE_TIME" => "100000",
            "AJAX_OPTION_ADDITIONAL" => "",
            "SUCCESS_MESSAGE" => '<p>Наш менеджер перезвонит вам в ближайшее время.</p>',
            "SEND_BUTTON_NAME" => "Отправить",
            "SEND_BUTTON_CLASS" => "btn btn-default",
            "DISPLAY_CLOSE_BUTTON" => "N",
            "POPUP" => "Y",
            "SHOW_LICENCE" => "Y",
            "CLOSE_BUTTON_NAME" => "",
            "CLOSE_BUTTON_CLASS" => "",
            "IS_PLACEHOLDER" => "Y",
            "INPUT_CLASS" => "footer-form-input",
            "FORM_CLASS" => "popup__form"
        )
    );
}
catch(SystemException $e) {
	?>
	<div style="padding: 35px 32px 15px 32px;">
		<div class="alert alert-danger"><?=$e->getMessage()?></div>
	</div>
	<?
}
