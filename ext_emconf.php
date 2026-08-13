<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Restricted Domains',
    'description' => 'Restrict single domains of a TYPO3 site to logged-in backend users.',
    'category' => 'fe',
    'state' => 'stable',
    'author' => 'Benni Mack',
    'author_email' => 'typo3@b13.com',
    'author_company' => 'b13 GmbH',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '12.4.0-15.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
