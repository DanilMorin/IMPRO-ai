<?php
if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();

/**
 * @global CMain $APPLICATION
 */

global $APPLICATION;

//delayed function must return a string
if(empty($arResult))
{
	$arResult = array(
		array(
			"TITLE" => "Главная",
			"LINK" => "/",
		),
		array(
			"TITLE" => $APPLICATION->GetTitle(false) ?: "Блог",
			"LINK" => "",
		),
	);
}

$firstItem = reset($arResult);

if($firstItem && $firstItem["LINK"] === "/")
{
	$arResult[0]["TITLE"] = "Главная";
}
else
{
	array_unshift($arResult, array(
		"TITLE" => "Главная",
		"LINK" => "/",
	));
}

$normalizedResult = array();
foreach($arResult as $item)
{
	$lastItem = end($normalizedResult);

	if(
		$lastItem
		&& trim($lastItem["TITLE"]) === trim($item["TITLE"])
	)
	{
		continue;
	}

	$normalizedResult[] = $item;
}

$arResult = $normalizedResult;

$strReturn = '';
$strReturn .= '<ul class="breadcrumbs" itemscope itemtype="http://schema.org/BreadcrumbList">';

$itemSize = count($arResult);
for($index = 0; $index < $itemSize; $index++)
{
	$title = htmlspecialcharsex($arResult[$index]["TITLE"]);

	if($arResult[$index]["LINK"] <> "" && $index != $itemSize-1)
	{
		$strReturn .= '
			<li class="bx-breadcrumb-item" id="bx_breadcrumb_'.$index.'" itemprop="itemListElement" itemscope itemtype="http://schema.org/ListItem">
				<a href="'.$arResult[$index]["LINK"].'" title="'.$title.'" itemprop="item">
					<span itemprop="name">'.$title.'</span>
				</a>
				<meta itemprop="position" content="'.($index + 1).'" />
			</li>';
	}
	else
	{
		$strReturn .= '
			<li class="bx-breadcrumb-item">
				<span>'.$title.'</span>
			</li>';
	}
}

$strReturn .= '</ul>';

return $strReturn;
