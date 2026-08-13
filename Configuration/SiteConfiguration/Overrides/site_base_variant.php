<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Note this is the "fake TCA" of the Sites backend module, so it lives in
// $GLOBALS['SiteConfiguration'] and ExtensionManagementUtility must not be used here.
$GLOBALS['SiteConfiguration']['site_base_variant']['columns']['requireBackendUserLogin'] = [
    'label' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:requireBackendUserLogin',
    'description' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:requireBackendUserLogin.variant.description',
    'config' => [
        'type' => 'check',
        'renderType' => 'checkboxToggle',
        'default' => 0,
    ],
];

$GLOBALS['SiteConfiguration']['site_base_variant']['columns']['allowedIpAddresses'] = [
    'label' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:allowedIpAddresses',
    'description' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:allowedIpAddresses.variant.description',
    'displayCond' => 'FIELD:requireBackendUserLogin:>:0',
    'config' => [
        'type' => 'input',
        'size' => 50,
        'placeholder' => '192.168.0.0/24, 203.0.113.*',
    ],
];

$GLOBALS['SiteConfiguration']['site_base_variant']['types']['1']['showitem'] .= ',requireBackendUserLogin,allowedIpAddresses';
