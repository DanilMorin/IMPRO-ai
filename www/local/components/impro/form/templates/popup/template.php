<?if( !defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true ) die();?>
<?$this->setFrameMode(false);
?>

<div class="flexbox">
	<div class="form popup<?=($arResult['isFormNote'] == 'Y' ? ' success' : '')?><?=($arResult['isFormErrors'] == 'Y' ? ' form-error' : '')?>">
		<div class="form-header">
			<div class="text">
			<?if( $arResult["isIblockTitle"] ){?>
				<div class="title switcher-title"><?=$arResult["IBLOCK_TITLE"]?></div>
			<?}?>
			<?if( $arResult["isIblockDescription"] ):?>
			<div class="form_desc">
				<?=$arResult["IBLOCK_DESCRIPTION"]?>
			</div><?
			endif;?>
			</div>
		</div>
		<?if($arResult["isFormNote"] == "Y"):?>
		<script>$('.jqmWindow').addClass('compact')</script>
		<div class="form-body">
			<div class="form-inner form-inner--popup">
				<div class="form-send">
					<div class="flexbox flexbox--direction-column flexbox--align-center">
						<div class="form-send__icon">
							<i class="svg inline fill-more-theme" aria-hidden="true"><svg width="80" height="80"><use xlink:href="<?=SITE_TEMPLATE_PATH;?>/assets/svg/form_icons.svg#success-80-80"></use></svg></i>
						</div>
						<div class="form-send__info">
							<div class="form-send__info-title">Спасибо!</div>
							<div class="form-send__info-text">
								<p><?=Nne\Inspire\Tools\Form::successMessage($arResult['IBLOCK_CODE']);?></p>
							</div>
						</div>
					</div>
				</div>
			</div>		
		</div>
		<div class="form-footer">
			<div class="btn btn-standart jqmClose btn-wide">Закрыть</div>
		</div>
		<script>
			if(arSiteOptions['USE_FORMS_GOALS'] !== 'NONE')
			{
				var eventdata = {goal: 'goal_webform_success' + (arSiteOptions['USE_FORMS_GOALS'] === 'COMMON' ? '' : '_<?=$arParams["IBLOCK_ID"]?>'), params: <?=CUtil::PhpToJSObject($arParams, false)?>};
				BX.onCustomEvent('onCounterGoals', [eventdata]);
			}
		</script>
		<?else:?>
			<?=$arResult["FORM_HEADER"]?>
			<?if($arResult['isFormErrors'] == 'Y'):?>
				<div class="alert alert-danger">
					<?=$arResult['FORM_ERRORS_TEXT']?>
				</div>
			<?endif;?>
			<fieldset class="form-body">
				<?if(is_array($arResult["QUESTIONS"])):?>
					<?foreach( $arResult["QUESTIONS"] as $FIELD_SID => $arQuestion ):
						if( $arQuestion['STRUCTURE'][0]['FIELD_TYPE'] == 'hidden' || $arQuestion['FIELD_TYPE'] === 'hidden'){
							echo $arQuestion["HTML_CODE"];
						}else{?>
							<div class="form-group form-group-<?=toLower($FIELD_SID);?>" style="<?if($arQuestion["HIDE"] === "Y"):?>display:none;<?endif;?>">
								<label for="<?=$FIELD_SID;?>" class="form-label">
									<?if( !empty( $arQuestion["HINT"] ) ){?>
										<div class="hint"><?=$arQuestion["HINT"]?></div>
									<?}?>
									<?=$arQuestion["NAME"]?>
									<?if($arQuestion["IS_REQUIRED"] == "Y"):?><span class="required-star">*</span><?endif;?>
								</label>
								<div class="input">
									<?=$arQuestion["HTML_CODE"]?>
								</div>
							</div>
						<?}
					endforeach;?>
				<?endif;?>
			</fieldset>
			<div class="form-footer">
				<div><?=$arResult["SUBMIT_BUTTON"]?></div>
				<?if($arParams["SHOW_LICENCE"] === "Y"):?>
				<div class="licence_block">
					<label for="licenses_auth_<?=$arResult["RND"]?>">
						<?$APPLICATION->IncludeFile(SITE_DIR."local/include/licenses_text.php", Array(), Array("MODE" => "html", "NAME" => "LICENSES")); ?>
					</label>
					<input type="checkbox" id="licenses_auth_<?=$arResult["RND"]?>" name="licenses_popup" checked required value="Y" class="form-checkbox__input">
				</div>
				<?endif;?>
			</div>
			<?=$arResult["FORM_FOOTER"]?>
		<?php
		endif;
		?>
	</div>
</div>
<script>
	$('.popup form[name="<?=$arResult["IBLOCK_CODE"]?>"]').validate({
		ignore: ".ignore",
		errorElement: "span",
		errorClass: "error-msg",
		highlight: function( element ){
			$(element).parent().addClass('error');
		},
		unhighlight: function( element ){
			$(element).parent().removeClass('error');
		},
		submitHandler: function( form ){
			if( $('form[name="<?=$arResult["IBLOCK_CODE"]?>"]').valid() ){
				
				$(form).find('button[type="submit"]').attr('disabled', 'disabled');
				var eventdata = {type: 'form_submit', form: form, form_name: '<?=$arResult["IBLOCK_CODE"]?>'};
				BX.onCustomEvent('onSubmitForm', [eventdata]);
				
			}
		},
		errorPlacement: function( error, element ){
			$(element).parent().append(error);
		},
		messages:{
		  licenses_popup: {
			required : 'Согласитесь с условиями'
		  }
		}
	});
	if(arSiteOptions['PHONE_MASK'].length){
		var base_mask = arSiteOptions['PHONE_MASK'].replace( /(\d)/g, '_' );
		$('.popup form[name="<?=$arResult["IBLOCK_CODE"]?>"] input.phone').inputmask('mask', {'mask': arSiteOptions['PHONE_MASK'], 'showMaskOnHover': false });
		$('.popup form[name="<?=$arResult["IBLOCK_CODE"]?>"] input.phone').blur(function(){
			if( $(this).val() == base_mask || $(this).val() == '' ){
				if( $(this).hasClass('required') ){
					$(this).parent().find('div.error').html(BX.message('JS_REQUIRED'));
				}
			}
		});
	}
		
	$('.jqmClose').closest('.jqmWindow').jqmAddClose('.jqmClose');
</script>