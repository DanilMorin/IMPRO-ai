<?php

use Alver\Impro\AiAssistant\Usage;
use Bitrix\Main\ModuleManager;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

class impro_aiassistant extends CModule
{
    public $MODULE_ID = 'impro.aiassistant';
    public $MODULE_VERSION = '0.1.0';
    public $MODULE_VERSION_DATE = '2026-12-07 00:00:00';
    public $MODULE_NAME = 'Помощник IMPRO';
    public $MODULE_DESCRIPTION = 'Чат с ИИ-помощником на сайте IMPRO.';
    public $PARTNER_NAME = 'IMPRO';

    public function DoInstall()
    {
        require_once dirname(__DIR__) . '/src/Usage.php';
        Usage::install();
        ModuleManager::registerModule($this->MODULE_ID);
    }

    public function DoUninstall()
    {
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }
}
