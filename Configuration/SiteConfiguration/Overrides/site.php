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

$GLOBALS['SiteConfiguration']['site']['palettes']['base']['showitem'] .= ',--linebreak--,requireBackendUserLogin';
