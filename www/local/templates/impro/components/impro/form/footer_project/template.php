<?

?>
<div data-form-wrap class="form inline <?=$arResult["IBLOCK_CODE"]?><?=($arResult['isFormNote'] == 'Y' ? ' success' : '')?><?=($arResult['isFormErrors'] == 'Y' ? ' error' : '')?>">
	<?if($arResult["isFormNote"] == "Y"):?>
	<div class="footer-form-thx" style="display:block;">
		<div class="footer-form-title footer-form-thx-title">Спасибо! Мы уже на связи 
			и&nbsp;скоро напишем или позвоним
		</div>
		<div class="footer-form-subtitle">
			Вот как будет строиться наша работа:
		</div>
		<div class="footer-form-st">
			<div class="footer-form-st-item">Свяжемся с вами для уточнения деталей и предварительной оценки стоимости</div>
			<div class="footer-form-st-item">Проведём брифинг или отправим бриф на заполнение</div>
			<div class="footer-form-st-item">Подготовим индивидуальное предложение и презентуем его</div>
			<div class="footer-form-st-item">Согласуем сроки, подпишем документы и стартуем</div>
		</div>
	</div>
	<?else:?>
	<?=$arResult["FORM_HEADER"]?>
		<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
			<label for="footer-form-website-<?=$arResult["RND"]?>">Не заполняйте это поле</label>
			<input type="text" id="footer-form-website-<?=$arResult["RND"]?>" name="website" value="" tabindex="-1" autocomplete="off">
		</div>
		<div class="footer-form-title">Давайте обсудим <br>
			Ваш проект
		</div>
		<?if( $arResult["isIblockDescription"] ):?>
		<div class="footer-form-subtitle">
			<?=$arResult['IBLOCK_DESCRIPTION'];?>
		</div>
		<?endif;?>
		<?if($arResult['isFormErrors'] == 'Y'):?>
			<div class="form-error alert alert-danger">
				<?=$arResult['FORM_ERRORS_TEXT']?>
			</div>
		<?endif;?>
		<div class="footer-form-content">
			<?
			$input = $arResult["QUESTIONS"]['NAME'];
			?>
			<input type="text"<?if($input['IS_REQUIRED'] === "Y"):?> required<?endif;?> name="<?=$input['CODE'];?>" placeholder="<?=$input['NAME'];?>" class="footer-form-input">
			<?
			$input = $arResult["QUESTIONS"]['PHONE'];
			?>
			<input type="tel"<?if($input['IS_REQUIRED'] === "Y"):?> required<?endif;?> name="<?=$input['CODE'];?>" placeholder="+ 7 (999) 999-99-99" class="footer-form-input phone">
			<?
			$input = $arResult["QUESTIONS"]['CONTACT'];
			?>
			<div class="footer-form-select">
				<div class="footer-form-select-head"><?=$input['NAME'];?></div>
				<div class="footer-form-select-options">
					<?foreach($input['ENUMS'] AS $enum_id => $enum_value):?>
					<label class="footer-form-select-option">
						<input<?if($input['IS_REQUIRED'] === "Y"):?> required<?endif;?> type="radio" name="<?=$input['CODE'];?>" value="<?=$enum_id;?>" class="visually-hidden">
						<span class="footer-form-select-option-span"><?=$enum_value;?></span>
					</label>
					<?endforeach;?>
				</div>
			</div>
			<?
			$input = $arResult["QUESTIONS"]['SECTION'];
			?>
			<div class="footer-form-choose">
				<?foreach($input['ENUMS'] AS $enum_id => $enum_value):?>
				<label class="footer-form-choose-label active">
					<input<?if($input['IS_REQUIRED'] === "Y"):?> required<?endif;?> type="radio" name="<?=$input['CODE'];?>" value="<?=$enum_id;?>" class="visually-hidden">
					<span class="footer-form-choose-span"><?=$enum_value;?></span>
				</label>
				<?endforeach;?>
			</div>
			<?
			$input = $arResult["QUESTIONS"]['MESSAGE'];
			?>
			<textarea<?if($input['IS_REQUIRED'] === "Y"):?> required<?endif;?> name="<?=$input['CODE'];?>" class="footer-form-textarea" placeholder="<?=$input['NAME'];?>"></textarea>
			<button type="submit" value="Оставить заявку" class="footer-form-button btn">
				<span>
					Оставить заявку
				</span>
			</button>
			<?if($arParams["SHOW_LICENCE"] === "Y"):?>
			<div class="footer-form-policy">
				<input type="checkbox" id="licenses_auth_<?=$arResult["RND"]?>" name="licenses_popup" required value="Y" class="visually-hidden">
				<label for="licenses_auth_<?=$arResult["RND"]?>" class="footer-form-policy-label">
					<span class="footer-form-policy-span">
						<?$APPLICATION->IncludeFile(SITE_DIR."include/licenses_text.php", Array(), Array("MODE" => "html", "NAME" => "LICENSES")); ?>
					</span>
				</label>
				<span class="footer-form-policy-hint" role="alert" style="display:none;color:#ff6b6b;font-size:14px;margin-top:12px;">Поставьте галочку, чтобы отправить заявку.</span>
			</div>
			<?endif;?>
		</div>
		<input type="hidden" name="form_submit" value="Оставить заявку">
		<?=$arResult["FORM_FOOTER"]?>
	<?endif;?>
</div>
<script>
	$(function(){
		$('.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"]').validate({
			ignore: ".ignore",
			errorElement: "span",
			errorClass: "error-msg",
			highlight: function( element ){
				if(element.type === "radio")
				{
					$(element).parents('.footer-form-select').addClass('error');
				}
				else
				{
					$(element).addClass('error');
				}
			},
			unhighlight: function( element ){
				if(element.name === "licenses_popup")
				{
					$(element).closest('.footer-form-policy').find('.footer-form-policy-hint').hide();
				}
				else if(element.type === "radio")
				{
					$(element).parents('.footer-form-select').removeClass('error');
				}
				else
				{
					$(element).removeClass('error');
				}
			},
			submitHandler: function( form ){
				$(form).find('button[type="submit"]').prop('disabled', true);
				HTMLFormElement.prototype.submit.call(form);
				return false;
			},
			errorPlacement: function( error, element ){
				if(element.attr('name') === 'licenses_popup')
				{
					$(element).closest('.footer-form-policy').find('.footer-form-policy-hint').show();
				}
			},
			messages:{
			  licenses_popup: {
				required : 'Поставьте галочку, чтобы отправить заявку.'
			  }
			}
		});

		if(arSiteOptions['PHONE_MASK'].length){
			var base_mask = arSiteOptions['PHONE_MASK'].replace( /(\d)/g, '_' );
			$('.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"] input.phone').mask(arSiteOptions['PHONE_MASK']);
			$('.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"] input.phone').blur(function(){
				if( $(this).val() == base_mask || $(this).val() == '' ){
					if( $(this).hasClass('required') ){
						$(this).parent().find('div.error').html(BX.message('JS_REQUIRED'));
					}
				}
			});
		}
	});
</script>
