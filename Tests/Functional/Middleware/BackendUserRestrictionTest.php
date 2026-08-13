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

final class BackendUserRestrictionTest extends AbstractFrontendTestCase
{
    #[Test]
    public function unrestrictedSiteIsDelivered(): void
    {
        $this->writeSiteConfiguration('main', $this->buildSiteConfiguration());

        $response = $this->executeRequest();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('the page itself', (string)$response->getBody());
    }

    #[Test]
    public function restrictedSiteIsDenied(): void
    {
        $this->writeSiteConfiguration('main', $this->buildSiteConfiguration(['requireBackendUserLogin' => true]));

        $response = $this->executeRequest();

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('noindex, nofollow', $response->getHeaderLine('X-Robots-Tag'));
        self::assertStringContainsString('Access restricted', (string)$response->getBody());
        self::assertStringContainsString('/typo3/', (string)$response->getBody());
        self::assertStringNotContainsString('the page itself', (string)$response->getBody());
    }

    #[Test]
    public function restrictedSiteIsDeliveredToAnAllowedIpAddress(): void
    {
        $this->writeSiteConfiguration('main', $this->buildSiteConfiguration([
            'requireBackendUserLogin' => true,
            'allowedIpAddresses' => '192.168.0.0/24, 203.0.113.5',
        ]));

        $response = $this->executeRequest('203.0.113.5');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('the page itself', (string)$response->getBody());
    }

    #[Test]
    public function restrictedSiteIsDeniedToAnAddressOutsideTheAllowedRange(): void
    {
        $this->writeSiteConfiguration('main', $this->buildSiteConfiguration([
            'requireBackendUserLogin' => true,
            'allowedIpAddresses' => '192.168.0.0/24',
        ]));

        self::assertSame(403, $this->executeRequest('203.0.113.5')->getStatusCode());
    }

    #[Test]
    public function restrictedBaseVariantIsDenied(): void
    {
        // Functional tests run in the "Testing" application context, so this variant is the active one.
        $this->writeSiteConfiguration('main', $this->buildSiteConfiguration([
            'baseVariants' => [
                [
                    'base' => 'https://www.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                    'requireBackendUserLogin' => true,
                ],
            ],
        ]));

        self::assertSame(403, $this->executeRequest()->getStatusCode());
    }
}
