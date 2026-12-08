<?if( !defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true ) die();?>

<div class="inner inspire-flex__form">
    <div class="form inline <?=$arResult["IBLOCK_CODE"]?><?=($arResult['isFormNote'] == 'Y' ? ' success' : '')?><?=($arResult['isFormErrors'] == 'Y' ? ' error' : '')?>">
        <?=$arResult["FORM_HEADER"]?>
        <?if($arResult['isFormErrors'] == 'Y'):?>
            <div class="alert alert-danger">
                <?=$arResult['FORM_ERRORS_TEXT']?>
            </div>
        <?endif;?>
        <?
        $formRow = 1;
        ?>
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
			if(arSiteOptions['USE_FORMS_GOALS'] !== 'NONE')
			{
				var eventdata = {goal: 'goal_webform_success' + (arSiteOptions['USE_FORMS_GOALS'] === 'COMMON' ? '' : '_<?=$arParams["IBLOCK_ID"]?>'), params: <?=CUtil::PhpToJSObject($arParams, false)?>};
				BX.onCustomEvent('onCounterGoals', [eventdata]);
			}
		</script>
		<?if( $arParams["DISPLAY_CLOSE_BUTTON"] == "Y" ){?>
			<div class="form-footer" style="text-align: center;">
				<?=str_replace('class="', 'class="btn-lg ', $arResult["CLOSE_BUTTON"])?>
			</div>
		<?}
        }else{?>
       <fieldset class="form-body">
            <div class="form-row form-row<?=$formRow;?>">
            <?if(is_array($arResult["QUESTIONS"])):?>
                <?foreach( $arResult["QUESTIONS"] as $FIELD_SID => $arQuestion ){
                    if( $FIELD_SID == "MESSAGE" ) continue;
                    if( $arQuestion['STRUCTURE'][0]['FIELD_TYPE'] == 'hidden' ){
                        echo $arQuestion["HTML_CODE"];
                    }else if($FIELD_SID === "PERIOD"){
                        ?>
                        <div class="form-group form-group-<?=toLower($FIELD_SID);?>">
                            <label for="<?=$FIELD_SID;?>" class="form-label">
                                <?=$arQuestion["NAME"]?>
                                <?if($arQuestion["IS_REQUIRED"] == "Y"):?><span class="required-star">*</span><?endif;?>
                            </label>
                            <div class="types__list">
                                <?
                                $index = 0;
                                foreach($arQuestion['ENUMS'] AS $enumId => $enumTitle):
                                    if($arParams['PERIOD'] && !in_array($enumId, $arParams['PERIOD']))continue;
                                ?>
                                <label class="types__btn" for="period<?=$enumId;?>">
                                    <span><?=$enumTitle;?></span>
                                    <input<?if(!$index):?> checked<?endif;?> data-period="<?=$arResult['PERIODS'][$enumId]['EXTERNAL_ID'];?>" id="period<?=$enumId;?>" value="<?=$enumId;?>" name="<?=$FIELD_SID;?>" type="radio">
                                </label>
                                <?$index++;
                                endforeach;?>
                            </div>
                        </div>
                    <?}else{?>
                        <div class="form-group form-group-<?=toLower($FIELD_SID);?>" style="<?if($arQuestion["HIDE"] === "Y"):?>display:none;<?endif;?>">
                            <label for="<?=$FIELD_SID;?>" class="form-label">
                                <?=$arQuestion["NAME"]?>
                                <?if($arQuestion["IS_REQUIRED"] == "Y"):?><span class="required-star">*</span><?endif;?>
                            </label>
                            <?if( !empty( $arQuestion["HINT"] ) ){?>
                                <p class="form-group-comment__desc"><?=$arQuestion["HINT"]?></p>
                            <?}?>
                            <div class="input">
                                <?if($FIELD_SID === "CAR"):?>
                                <select name="<?=$FIELD_SID;?>" id="<?=$FIELD_SID;?>">
                                    <option value="">Выберите автомобиль</option>
                                    <?foreach($arResult['CARS'] AS $carItem):?>
                                    <option value="<?=(int)$carItem['ID'];?>"><?=$carItem['NAME'];?></option>
                                    <?endforeach;?>
                                </select>
                                <div class="car-preview-price" id="carPrice" style="display:none"></div>
                                <?else:?>
                                <?=$arQuestion["HTML_CODE"]?>
                                <?endif;?>
                            </div>
                        </div>
                    <?}
                    if($FIELD_SID === "EMAIL"||$FIELD_SID === "PERIOD"):$formRow+=1;?></div><div class="form-row form-row<?=$formRow;?>"><?endif;
                }?>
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
});
var subscribeCars = <?=json_encode($arResult['CARS']);?>;
BX.addCustomEvent("inspire.onChangeSubscrinePeriod", function(event, period){
    const enumCode = period.replace('PRICE_', '');
    
    $(`input[data-period=${enumCode}]`).trigger('click');
});
BX.addCustomEvent("inspire.onClickCarBook", function(event, modelId){
    const car = subscribeCars.filter(item => item.XML_ID == modelId)[0] || null;

    if(car)
    {
        $('#CAR').val(car.ID).trigger('change');
    }
});
$('[name=PERIOD]').on('change', fillCarHandler);
$('#CAR').on('change', fillCarHandler)

function fillCarHandler()
{   
    const period = $('[name=PERIOD]:checked').data('period');
    const selectedCar = BX('CAR').value;
    const car = subscribeCars.filter(item => item.ID == selectedCar)[0] || null;
    
    if(car)
    {
        $('#carPrice').html(formatCurreny(parseInt(car[`PROPERTY_PRICE_${period}_VALUE`])) + ' в месяц').show();
        $('form[name="<?=$arResult["IBLOCK_CODE"]?>"]').find('[name=__CAR_NAME]').val(car.NAME);
    }
    else
    {
         $('#carPrice').html('').hide();
         $('form[name="<?=$arResult["IBLOCK_CODE"]?>"]').find('[name=__CAR_NAME]').val("");
    }
    
}
</script>