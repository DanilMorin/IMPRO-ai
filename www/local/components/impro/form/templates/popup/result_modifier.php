<?
if( !defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true ) die();
if($arResult['QUESTIONS']['SPECIALIST']){
	$propertyCode = $arResult['QUESTIONS']['SPECIALIST']['CODE'];
	
	$arProperty = CIBlockProperty::GetList(array(), array('IBLOCK_ID' => $arParams['IBLOCK_ID'], 'CODE' => $propertyCode))->Fetch();
	
	if($arProperty){
		$arElements = CCache::CIBLockElement_GetList(array('SORT' => 'ASC', 'NAME' => 'ASC', 'CACHE' => array('TAG' => CCache::GetIBlockCacheTag($arProperty['LINK_IBLOCK_ID']), 'GROUP' => array('ID'), 'MULTI' => 'N')), array('IBLOCK_ID' => $arProperty['LINK_IBLOCK_ID'], 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y'), false, false, array('ID', 'NAME',  'PROPERTY_SPECIALIZATION'));
	}

	if($arElements){
		$strValues = '<option data-id="all" value=""></option>';
		
		if(is_array($arElements)){
			foreach($arElements as $arElement){
				if($arElement['NAME']){
					$arResult['ELEMENTS'][] = $arElement;
					$strValues .= '<option data-id="'.$arElement['ID'].'" value="'.$arElement['ID'].'">'.$arElement['NAME'].'</option>';
				}
			}
		}
		else{
			if($arElements['NAME']){
				$arResult['ELEMENTS'][] = $arElements;
				$strValues .= '<option data-id="'.$arElements['ID'].'" value="'.$arElements['ID'].'">'.$arElements['NAME'].'</option>';
			}
		}
		
		$arResult['QUESTIONS']['SPECIALIST']['HTML_CODE'] = '<div class="wrap"><select id="'.$arResult['QUESTIONS']['SPECIALIST']['CODE'].'" class="form-control '.$required.'" name="'.$arResult['QUESTIONS']['SPECIALIST']['CODE'].'">'.$strValues.'</select></div>';
	}
}

if(isset($arResult['QUESTIONS']['SPECIALIZATION']) && isset($arResult['ELEMENTS']) && $arResult['ELEMENTS']){
	$arSpecializations = array();
	foreach($arResult['ELEMENTS'] as $arElement){
		if($arElement['PROPERTY_SPECIALIZATION_VALUE']){
			if(is_array($arElement['PROPERTY_SPECIALIZATION_VALUE'])){
				foreach($arElement['PROPERTY_SPECIALIZATION_VALUE'] as $value){
					$arSpecializations[$value]['VALUE'] = $value;
					$arSpecializations[$value]['ELEMENTS_ID'][] = $arElement['ID'];
				}
			}
			else{
				$arSpecializations[$arElement['PROPERTY_SPECIALIZATION_VALUE']]['VALUE'] = $arElement['PROPERTY_SPECIALIZATION_VALUE'];
				$arSpecializations[$arElement['PROPERTY_SPECIALIZATION_VALUE']]['ELEMENTS_ID'][] = $arElement['ID'];
			}
		}
	}
	
	if($arSpecializations){
		$strValues = '<option data-id="all" value=""></option>';
		
		foreach($arSpecializations as $arSpecialization){
			$strValues .= '<option value="'.$arSpecialization['VALUE'].'" data-id="'.implode(',', $arSpecialization['ELEMENTS_ID']).'">'.$arSpecialization['VALUE'].'</option>';
		}
	}
	
	$arResult['QUESTIONS']['SPECIALIZATION']['HTML_CODE'] = '<div class="wrap"><select id="SPECIALIZATION" class="form-control'.($arResult['QUESTIONS']['SPECIALIZATION']['IS_REQUIRED'] == 'Y' ? ' required' : '').'" name="SPECIALIZATION">'.$strValues.'</select></div>';
}
else{
	unset($arResult['QUESTIONS']['SPECIALIZATION']);
}


if($arParams['PARAMS'] && (int)$arParams['PARAMS']['data-flat']){
	$flatId = (int)$arParams['PARAMS']['data-flat'];
	$obEl = CIBlockElement::GetLIst([], [
		'IBLOCK_ID' => 9,
		'ID' => $flatId,
	])->GetNextElement();
	if($obEl->GetFields()){
		$arResult['FLAT'] = $obEl->GetFields();
		if($arResult['FLAT']['IBLOCK_SECTION_ID']){
			$nav = CIBlockSection::GetNavChain($arResult['FLAT']['IBLOCK_ID'], $arResult['FLAT']['IBLOCK_SECTION_ID'], ['NAME']);
			while($arSection = $nav->Fetch()){
				$arResult['FLAT']['PATH'][] = $arSection;
			}
		}
		$arResult['FLAT']['PICTURE'] = SITE_TEMPLATE_PATH . '/static/theme/img/drawing.svg';
		if($arResult['FLAT']['PREVIEW_PICTURE']){
			$arPic = CFile::ResizeImageGet((int)$arResult['FLAT']['PREVIEW_PICTURE'], ['width'=>200,'height'=>200], BX_RESIZE_IMAGE_PROPORTIONAL, false);
			$arResult['FLAT']['PICTURE'] = $arPic['src'];
		}
		if($arResult['FLAT']['DETAIL_PICTURE']){
			$arPic = CFile::ResizeImageGet((int)$arResult['FLAT']['DETAIL_PICTURE'], ['width'=>200,'height'=>200], BX_RESIZE_IMAGE_PROPORTIONAL, false);
			$arResult['FLAT']['PICTURE'] = $arPic['src'];
		}
		$arResult['FLAT']['PROPS'] = $obEl->GetProperties();
	}
}