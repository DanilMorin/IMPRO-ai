<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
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

if(!$arResult['ITEMS'])return;

$arItem = $arResult['ITEMS'][0];
?>
<div class="container">
	<div class="services__head">
		<div class="services__img">
			<script
			src="https://unpkg.com/@lottiefiles/dotlottie-wc@0.6.2/dist/dotlottie-wc.js"
			type="module"
		  ></script>
		  
		  <dotlottie-wc
			src="https://lottie.host/0815c2fa-76aa-4214-861e-4e77ae1672c8/0kexT4deSz.lottie"
			style=""
			speed="1"
			autoplay
			loop
		  ></dotlottie-wc>
		</div>
		<div class="services__text">
			<div class="services__desc  wow fadeInUp">
				<?=$arItem['PREVIEW_TEXT'];?>
			</div>
			<div class="services__sub wow fadeInUp">
				<?=$arItem['DETAIL_TEXT'];?>
			</div>
		</div>
	</div>
</div>