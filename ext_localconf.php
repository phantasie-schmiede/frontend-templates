<?php

declare(strict_types=1);

use PSBits\Foundation\Service\GlobalVariableService;
use PSBits\FrontendTemplates\Domain\Repository\Settings\HeaderButtonRepository;
use PSBits\FrontendTemplates\LinkHandling\ClipboardLinkHandler;
use PSBits\FrontendTemplates\LinkHandling\PaymentLinkHandler;
use PSBits\FrontendTemplates\Service\GlobalVariableProviders\CurrentPageProvider;
use PSBits\FrontendTemplates\Service\GlobalVariableProviders\SettingsProvider;
use PSBits\FrontendTemplates\Typolink\ClipboardLinkBuilder;
use PSBits\FrontendTemplates\Typolink\PaymentLinkBuilder;

defined('TYPO3') or die();

// Register RTE preset for the footer content element
if (empty($GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['footer'])) {
    $GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['footer'] = 'EXT:frontend_templates/Configuration/RTE/Footer.yaml';
}

(static function() {
    GlobalVariableService::registerGlobalVariableProvider(CurrentPageProvider::class);
    GlobalVariableService::registerGlobalVariableProvider(SettingsProvider::class);
    SettingsProvider::registerSource(HeaderButtonRepository::class, 'headerButtons');

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['linkHandler']['psbitsClipboard'] = ClipboardLinkHandler::class;
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['linkHandler']['psbitsPayment']   = PaymentLinkHandler::class;

    $GLOBALS['TYPO3_CONF_VARS']['FE']['typolinkBuilder']['psbitsClipboard'] = ClipboardLinkBuilder::class;
    $GLOBALS['TYPO3_CONF_VARS']['FE']['typolinkBuilder']['psbitsPayment']   = PaymentLinkBuilder::class;
})();
