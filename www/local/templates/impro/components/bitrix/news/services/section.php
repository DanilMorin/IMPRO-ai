<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)
{
	die();
}
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);
$serviceCurrentSection = $GLOBALS['serviceCurrentSection'] ?? null;
$targetSectionId = (int)($serviceCurrentSection['ID'] ?? 0);
$parentSectionId = (int)($serviceCurrentSection['IBLOCK_SECTION_ID'] ?? 0);
$serviceSectionCode = (string)($serviceCurrentSection['CODE'] ?? '');
$serviceSectionLayout = $serviceSectionCode === 'integrations' ? 'integration' : $serviceSectionCode;
$serviceSectionTemplateName = in_array($serviceSectionLayout, ['bots', 'support'], true) ? 'web' : $serviceSectionLayout;
$serviceSectionTemplate = __DIR__ . '/section_' . $serviceSectionTemplateName . '.php';

if (in_array($serviceSectionTemplateName, ['web', 'design', 'integration', 'promotion'], true) && is_file($serviceSectionTemplate)) {
    include $serviceSectionTemplate;
    return;
}
?>
<script
  src="https://unpkg.com/@lottiefiles/dotlottie-wc@0.6.2/dist/dotlottie-wc.js"
  type="module"
></script>
<?$APPLICATION->IncludeComponent(
	"bitrix:catalog.section.list",
	"services",
	Array(
		"ADDITIONAL_COUNT_ELEMENTS_FILTER" => "additionalCountFilter",
		"ADD_SECTIONS_CHAIN" => "N",
		"CACHE_FILTER" => "Y",
		"CACHE_GROUPS" => "Y",
		"CACHE_TIME" => "36000000",
		"CACHE_TYPE" => "A",
		"COUNT_ELEMENTS" => "N",
		"COUNT_ELEMENTS_FILTER" => "CNT_ACTIVE",
		"FILTER_NAME" => "sectionsFilter",
		"HIDE_SECTIONS_WITH_ZERO_COUNT_ELEMENTS" => "N",
		"HIDE_SECTION_NAME" => "Y",
		"IBLOCK_ID" => "10",
		"IBLOCK_TYPE" => "products",
		"SECTION_CODE" => "",
		"SECTION_FIELDS" => array("ID", "NAME", "DESCRIPTION", ""),
		"SECTION_ID" => $parentSectionId,
		"SECTION_URL" => "",
		"SECTION_USER_FIELDS" => array("UF_DIRECTION", "UF_BENEFITS", "UF_ICONS", "UF_LOTTIE"),
		"TARGET_SECTION_ID" => $targetSectionId,
		"SHOW_PARENT_NAME" => "Y",
		"TOP_DEPTH" => "1",
		"VIEW_MODE" => "TILE"
	)
);?>
