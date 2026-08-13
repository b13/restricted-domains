<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Tests\Functional\Middleware;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\RestrictedDomains\Tests\Functional\AbstractFrontendTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The extension configuration has to be written into the test instance, a request executed by
 * the testing framework does not see changes made to $GLOBALS of the test itself.
 */
final class AccessDeniedResponseTest extends AbstractFrontendTestCase
{
    protected array $configurationToUseInTestInstance = [
        'EXTENSIONS' => [
            'restricted_domains' => [
                'statusCode' => '404',
                'templateRootPath' => 'EXT:restricted_domains/Tests/Functional/Fixtures/Templates/',
            ],
        ],
    ];

    #[Test]
    public function configuredStatusCodeAndTemplateAreUsed(): void
    {
        $this->writeSiteConfiguration('main', $this->buildSiteConfiguration(['requireBackendUserLogin' => true]));

        $response = $this->executeRequest();

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('noindex, nofollow', $response->getHeaderLine('X-Robots-Tag'));
        self::assertStringContainsString('nothing to see here', (string)$response->getBody());
        self::assertStringContainsString('www.example.com/typo3/', (string)$response->getBody());
    }
}
