<?php
if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();

/**
 * @global CMain $APPLICATION
 */

global $APPLICATION;

//delayed function must return a string
if(empty($arResult))
	return "";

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

if (!empty($GLOBALS['serviceCurrentSection']))
{
	foreach (($GLOBALS['serviceBreadcrumbSections'] ?? []) as $sectionBreadcrumb)
	{
		$alreadyInChain = false;
		foreach ($arResult as $item)
		{
			if ($item['LINK'] === $sectionBreadcrumb['LINK'])
			{
				$alreadyInChain = true;
				break;
			}
		}
		if (!$alreadyInChain)
		{
			$arResult[] = $sectionBreadcrumb;
		}
	}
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
$strReturn .= '<ul class="breadcrumbs container" itemscope itemtype="http://schema.org/BreadcrumbList">';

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
