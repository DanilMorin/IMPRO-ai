<?if( !defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true ) die();?>
<?

$this->addExternalCss(SITE_TEMPLATE_PATH . "/assets/css/air-datepicker.css");
$this->addExternalJs(SITE_TEMPLATE_PATH . "/assets/js/air-datepicker.js");

?>
<div class="form inline <?=$arResult["IBLOCK_CODE"]?><?=($arResult['isFormNote'] == 'Y' ? ' success' : '')?><?=($arResult['isFormErrors'] == 'Y' ? ' error' : '')?>">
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
	<?if($arResult["isFormNote"] == "Y"){?>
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
		<script>
			if(arSiteOptions['THEME']['USE_FORMS_GOALS'] !== 'NONE')
			{
				var eventdata = {goal: 'goal_webform_success' + (arSiteOptions['THEME']['USE_FORMS_GOALS'] === 'COMMON' ? '' : '_<?=$arParams["IBLOCK_ID"]?>'), params: <?=CUtil::PhpToJSObject($arParams, false)?>};
				BX.onCustomEvent('onCounterGoals', [eventdata]);
			}
		</script>
		<?if( $arParams["DISPLAY_CLOSE_BUTTON"] == "Y" ){?>
			<div class="form-footer" style="text-align: center;">
				<?=str_replace('class="', 'class="btn-lg ', $arResult["CLOSE_BUTTON"])?>
			</div>
		<?}
	}else{?>
	<?=$arResult["FORM_HEADER"]?>
	<?if($arResult['isFormErrors'] == 'Y'):?>
		<div class="alert alert-danger">
			<?=$arResult['FORM_ERRORS_TEXT']?>
		</div>
	<?endif;?>
	<?
	$formRow = 1;
	?>
	<fieldset class="form-body">
		<?if(is_array($arResult["QUESTIONS"])):?>
			<?foreach( $arResult["QUESTIONS"] as $FIELD_SID => $arQuestion ){
				if( $FIELD_SID == "MESSAGE" ) continue;
				if( $arQuestion['STRUCTURE'][0]['FIELD_TYPE'] == 'hidden' ){
					echo $arQuestion["HTML_CODE"];
				}else{?>
					<?if($FIELD_SID === 'BOOK_DATE_START'):?><div class="flexbox flexbox--direction-row"><?endif;?>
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
					<?if($FIELD_SID === 'BOOK_DATE_END'):?></div><?endif;?>
				<?}?>
				<?if($FIELD_SID === 'FILE_DESCRIPTION'):?><div class="form-group form-group-text"><p>Благодарим за обращение в «Инспайр».  Оно будет рассмотрено в течение 14 рабочих дней. В сложных случаях период рассмотрения претензии может увеличиться. Спасибо за понимание.</p></div><?endif;?>
			<?}?>
		<?endif;?>
		<?
		$frame = $this->createFrame()->begin('');
		$frame->setBrowserStorage(true);
		?>
		<?if( $arResult["isUseCaptcha"] == "Y" ){?>
			<div class="g-row captcha-row">
				<div class="g-col-md-6 g-col-sm-6 g-col-xs-6">
					<div class="form-group animated-labels">
						<?=$arResult["CAPTCHA_CAPTION"]?>
						<div class="input <?=$arResult["CAPTCHA_ERROR"] == "Y" ? "error" : ""?>">
							<?=$arResult["CAPTCHA_FIELD"]?>
						</div>
					</div>
				</div>
				<div class="g-col-md-6 g-col-sm-6 g-col-xs-6">
					<div class="form-group">
						<div class="captcha-img">
							<?=$arResult["CAPTCHA_IMAGE"]?>
							<span class="refresh"><a href="javascript:;" rel="nofollow"><?=GetMessage("REFRESH")?></a></span>
						</div>
					</div>
				</div>
			</div>
		<?}else{?>
			<div style="display:none;"></div>
		<?}?>
		<?$frame->end();?>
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
	<?}?>
</div>

<script>
	$(function(){
		$('.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"]').validate({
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
				let uploader = element.closest('.uploader');
				if (uploader.length) {
					error.insertAfter(uploader);
				}
				else {
					$(element).parent().append(error);
				}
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
		
		$('.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"] input[type=file]').uniform({fileButtonHtml: BX.message('JS_FILE_BUTTON_NAME'), fileDefaultHtml: BX.message('FORM_FILE_DEFAULT')});
		$(document).on('change', '.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"] input[type=file]', function(){
			if($(this).val())
			{
				$(this).closest('.uploader').addClass('files_add');
				$(this).valid();
			}
			else
			{
				$(this).closest('.uploader').removeClass('files_add');
			}
		});

		$('.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"] .add_file').on('click', function(){
			var container = $(this).closest('.input'),
				index = container.find('input[type=file]').length+1,
				name = container.find('input[type=file]:first').attr('name');
			$('<input type="file" id="POPUP_FILE'+index+'" name="'+name.replace('n0', 'n'+index)+'"   class="inputfile" value="" />').insertBefore($(this));
			$('.inline form[name="<?=$arResult["IBLOCK_CODE"]?>"] input[type=file]').uniform({fileButtonHtml: BX.message('JS_FILE_BUTTON_NAME'), fileDefaultHtml: BX.message('FORM_FILE_DEFAULT')});
		});
		
		const airOptions = {
			autoClose: true
		};
		new AirDatepicker('#BOOK_DATE_START', airOptions)
		new AirDatepicker('#BOOK_DATE_END', airOptions)
	});
</script>