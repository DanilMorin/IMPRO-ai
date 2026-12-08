<?if( !defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true ) die();?>
<?
if( $arResult["isFormNote"] == "Y" ){?>
<script>
$(function(){$.fancybox.open({
    src: "#companySelectionSuccessPopup"
});})
</script>
<div style="display:none;">
	<div class="popup popup-registration-success" id="companySelectionSuccessPopup">
		 <section class="banner--short">
            <article class="banner-popup-after" id="formSendConfirm">
                    <img src="<?=SITE_TEMPLATE_PATH;?>/assets/register-mail.svg">
                    <h1><?=GetMessage("SUCCESS_TITLE")?></h1>
                    <p class="banner-popup-after-descr"><?=$arResult["FORM_NOTE"]?></p>
                    <div class="row banner__btns">
                       <?if( $arParams["DISPLAY_CLOSE_BUTTON"] ){?>
							<?=str_replace('class="', 'data-fancybox-close class="btn-lg ', $arResult["CLOSE_BUTTON"])?>
						<?}?>
                    </div>
            </article>
        </section>
	</div>
</div>
<?}?>
<div class="n-container">
	<div class="g-row">
	<div class="styled-block">
		<div class="maxwidth-theme">
			<div class="g-col-md-12">
				<div class="form contacts inline<?=($arResult['isFormErrors'] == 'Y' ? ' error' : '')?>">
					<?=$arResult["FORM_HEADER"]?>
						<div class="g-row">
							<div class="g-col-md-12 form-title">
								<?if( $arParams['SHOW_TITLE'] && $arResult["isIblockTitle"] ){?>
									<div class="title"><?=$arParams['TITLE'] ?: arResult["IBLOCK_TITLE"]?></div>
								<?}?>
								<?if( $arResult["isIblockDescription"] ){
									if( $arResult["IBLOCK_DESCRIPTION_TYPE"] == "text" ){?>
										<div class="description"><?=$arResult["IBLOCK_DESCRIPTION"]?></div>
									<?}else{?>
										<div class="description"><?=$arResult["IBLOCK_DESCRIPTION"]?></div>
									<?}
								}?>
							</div>
							<div class="g-col-md-12 g-col-sm-12">
								<div class="form-body ">
									<div class="g-row">
										<?if($arResult['isFormErrors'] == 'Y'):?>
											<div class="g-col-md-12">
												<div class="form-error alert alert-danger">
													<?=$arResult['FORM_ERRORS_TEXT']?>
												</div>
											</div>
										<?endif;?>
										<div class="g-col-md-12 g-col-sm-12">
											<?if(is_array($arResult["QUESTIONS"])):?>
												<div class="g-row" >
													<?foreach( $arResult["QUESTIONS"] as $FIELD_SID => $arQuestion ){
														if( $FIELD_SID == "MESSAGE" ) continue;
														if( $arQuestion['STRUCTURE'][0]['FIELD_TYPE'] == 'hidden' ){
															echo $arQuestion["HTML_CODE"];
														}else{?>
															<div class="g-col-md-6 g-col-sm-6" data-SID="<?=$FIELD_SID?>">
																<div class="form-group">
																	<label class="inp">
																		<span><?=$arQuestion["NAME"]?></span>
																		<?=$arQuestion["HTML_CODE"]?>
																	</label>
																</div>
															</div>
														<?}
													}?>
												</div>
											<?endif;?>
										</div>
										<?if($arResult["QUESTIONS"]["MESSAGE"]):?>
											<div class="g-col-md-12 g-col-sm-12">
												<div class="g-row" data-SID="MESSAGE">
													<div class="g-col-md-12">
														<div class="form-group">
															<label class="inp">
																<span><?=$arResult["QUESTIONS"]["MESSAGE"]["NAME"]?></span>
																<?=$arResult["QUESTIONS"]["MESSAGE"]["HTML_CODE"]?>
															</label>
														</div>
													</div>
												</div>
											</div>
										<?endif;?>
									</div>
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
									<div class="g-row">
										<div class="g-col-md-12 g-col-sm-12">
											<?if($arParams["SHOW_LICENCE"] === "Y"):?><div class="adv__checkbox text_confirmation">
												<input  tabindex="5" type="checkbox" required class="checkbox" id="offerAgreement" name="agreement" value="Y" />
												<label for="offerAgreement"><span></span><p class="sell__inline"><? $APPLICATION->IncludeFile(
													"/include/offer_agreement.php",
													array(),
													array("MODE" => "html")
												); ?></p></label>
											</div><?endif;?>
											<div class="">
												<?=str_replace('class="', 'class="btn-lg ', $arResult["SUBMIT_BUTTON"])?>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					<?=$arResult["FORM_FOOTER"]?>
				</div>
			</div>
		</div>
	</div>
</div>
</div>

<script>
	$(document).ready(function(){
		$('.contacts form[name="<?=$arResult["IBLOCK_CODE"]?>"]').validate({
			highlight: function( element ){
				$(element).parent().addClass('error');
			},
			unhighlight: function( element ){
				$(element).parent().removeClass('error');
			},
			submitHandler: function( form ){
				if( $('.contacts form[name="<?=$arResult["IBLOCK_CODE"]?>"]').valid() ){
					$(form).find('button[type="submit"]').attr("disabled", "disabled");
					form.submit();
				}
			},
			errorElement: "div",
			errorClass: "error-msg",
			errorPlacement: function( error, element ){
				$(element).parent().append(error);
			},
			messages:{
		      licenses: {
		        required : BX.message('JS_REQUIRED_LICENSES')
		      }
			}
		});

		if(arSiteOptions['PHONE_MASK'].length){
			var base_mask = arSiteOptions['PHONE_MASK'].replace( /(\d)/g, '_' );
			$('.contacts form[name="<?=$arResult["IBLOCK_CODE"]?>"] input.phone').mask(arSiteOptions['PHONE_MASK']);
			$('.contacts form[name="<?=$arResult["IBLOCK_CODE"]?>"] input.phone').blur(function(){
				if( $(this).val() == base_mask || $(this).val() == '' ){
					if( $(this).hasClass('required') ){
						$(this).parent().find('div.error').html(BX.message("JS_REQUIRED"));
					}
				}
			});
		}
	});
</script>