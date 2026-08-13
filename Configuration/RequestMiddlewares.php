<?php

declare(strict_types=1);

use B13\RestrictedDomains\Middleware\BackendUserRestriction;

return [
    'frontend' => [
        'b13/restricted-domains/backend-user-restriction' => [
            'target' => BackendUserRestriction::class,
            'after' => [
                'typo3/cms-frontend/site',
                'typo3/cms-frontend/backend-user-authentication',
            ],
            // deny before anything renders, redirects or serves a static route for that domain
            'before' => [
                'typo3/cms-redirects/redirecthandler',
                'typo3/cms-frontend/static-route-resolver',
                'typo3/cms-frontend/page-resolver',
            ],
        ],
    ],
];
