<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Restricts the site as a whole. A base variant that carries the flag itself wins over this one,
// so a single domain can opt in or out independently.
$GLOBALS['SiteConfiguration']['site']['columns']['requireBackendUserLogin'] = [
    'label' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:requireBackendUserLogin',
    'description' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:requireBackendUserLogin.site.description',
    'config' => [
        'type' => 'check',
        'renderType' => 'checkboxToggle',
        'default' => 0,
    ],
];

// Lets requests from these addresses pass without a backend login, for example the office network,
// a VPN or an uptime monitor.
$GLOBALS['SiteConfiguration']['site']['columns']['allowedIpAddresses'] = [
    'label' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:allowedIpAddresses',
    'description' => 'LLL:EXT:restricted_domains/Resources/Private/Language/locallang_db.xlf:allowedIpAddresses.site.description',
    'displayCond' => 'FIELD:requireBackendUserLogin:>:0',
    'config' => [
        'type' => 'input',
        'size' => 50,
        'placeholder' => '192.168.0.0/24, 203.0.113.*',
    ],
];

$GLOBALS['SiteConfiguration']['site']['palettes']['base']['showitem'] .= ',--linebreak--,requireBackendUserLogin,--linebreak--,allowedIpAddresses';
