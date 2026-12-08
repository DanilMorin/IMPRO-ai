<?$serviceCurrentSection = $GLOBALS['serviceCurrentSection'] ?? null;?>
<div class="container page_header__main">
	<div class="hero__slug">
		10 лет помогаем бизнесу
	</div>
	<div class="page_header__text">
		<h1 class="page_header__title">
			<?if($serviceCurrentSection):?><?=htmlspecialcharsbx($serviceCurrentSection['NAME']);?><?else:?>Полный цикл маркетинговых услуг для вашего бизнеса<?endif;?>
		</h1>
		<div class="page_header__subtitle">
			<?if($serviceCurrentSection):?><?if($serviceCurrentSection['DESCRIPTION_TYPE'] === 'html'):?><?=$serviceCurrentSection['DESCRIPTION'];?><?else:?><?=nl2br(htmlspecialcharsbx($serviceCurrentSection['DESCRIPTION']));?><?endif;?><?else:?>Разработаем сайт, обновим фирменный стиль, запустим рекламу и привлечём новых клиентов.<?endif;?>
		</div>
	</div>
</div>
<img src="<?=SITE_TEMPLATE_PATH;?>/assets/img/b0.png" alt="" class="blur blur--1">
