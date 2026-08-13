<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Tests\Functional\Configuration;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\RestrictedDomains\Configuration\RestrictionResolver;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Base variants are resolved by the expression language, which needs the container - hence a
 * functional test. Functional tests run in the "Testing" application context, so a condition of
 * 'applicationContext == "Testing"' is the matching one, and "Production" the non-matching one.
 */
final class RestrictionResolverTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['restricted_domains'];

    private RestrictionResolver $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new RestrictionResolver();
    }

    #[Test]
    public function siteWithoutConfigurationIsNotRestricted(): void
    {
        self::assertFalse($this->subject->requiresBackendUserLogin($this->buildSite()));
    }

    #[Test]
    public function flagOfTheSiteIsUsed(): void
    {
        self::assertTrue($this->subject->requiresBackendUserLogin($this->buildSite(['requireBackendUserLogin' => true])));
        self::assertFalse($this->subject->requiresBackendUserLogin($this->buildSite(['requireBackendUserLogin' => false])));
    }

    #[Test]
    public function flagOfTheActiveBaseVariantWinsOverTheSite(): void
    {
        $site = $this->buildSite([
            'requireBackendUserLogin' => false,
            'baseVariants' => [
                [
                    'base' => 'https://cms.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                    'requireBackendUserLogin' => true,
                ],
            ],
        ]);

        self::assertTrue($this->subject->requiresBackendUserLogin($site));
    }

    #[Test]
    public function activeBaseVariantCanOptOutOfTheFlagOfTheSite(): void
    {
        $site = $this->buildSite([
            'requireBackendUserLogin' => true,
            'baseVariants' => [
                [
                    'base' => 'https://cms.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                    'requireBackendUserLogin' => false,
                ],
            ],
        ]);

        self::assertFalse($this->subject->requiresBackendUserLogin($site));
    }

    #[Test]
    public function flagOfTheSiteAppliesIfTheActiveBaseVariantDoesNotCarryIt(): void
    {
        $site = $this->buildSite([
            'requireBackendUserLogin' => true,
            'baseVariants' => [
                [
                    'base' => 'https://cms.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                ],
            ],
        ]);

        self::assertTrue($this->subject->requiresBackendUserLogin($site));
    }

    #[Test]
    public function flagOfANonMatchingBaseVariantIsIgnored(): void
    {
        $site = $this->buildSite([
            'requireBackendUserLogin' => false,
            'baseVariants' => [
                [
                    'base' => 'https://cms.example.com/',
                    'condition' => 'applicationContext == "Production"',
                    'requireBackendUserLogin' => true,
                ],
            ],
        ]);

        self::assertFalse($this->subject->requiresBackendUserLogin($site));
    }

    #[Test]
    public function baseVariantsOfTheSameHostAreKeptApartByTheirScheme(): void
    {
        $site = $this->buildSite([
            'requireBackendUserLogin' => true,
            'baseVariants' => [
                // The first matching variant wins, so this one is the active one.
                [
                    'base' => 'http://cms.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                    'requireBackendUserLogin' => false,
                ],
                [
                    'base' => 'https://cms.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                    'requireBackendUserLogin' => true,
                ],
            ],
        ]);

        self::assertSame('http', $site->getBase()->getScheme());
        self::assertFalse($this->subject->requiresBackendUserLogin($site));
    }

    #[Test]
    public function siteWithoutAllowedIpAddressesReturnsAnEmptyList(): void
    {
        self::assertSame('', $this->subject->getAllowedIpAddresses($this->buildSite()));
    }

    #[Test]
    public function allowedIpAddressesOfTheSiteAreUsed(): void
    {
        $site = $this->buildSite(['allowedIpAddresses' => ' 192.168.0.0/24 ']);

        self::assertSame('192.168.0.0/24', $this->subject->getAllowedIpAddresses($site));
    }

    #[Test]
    public function allowedIpAddressesMayBeWrittenAsAList(): void
    {
        $site = $this->buildSite(['allowedIpAddresses' => ['192.168.0.1', '203.0.113.5']]);

        self::assertSame('192.168.0.1,203.0.113.5', $this->subject->getAllowedIpAddresses($site));
    }

    #[Test]
    public function allowedIpAddressesOfTheActiveBaseVariantWinOverTheSite(): void
    {
        $site = $this->buildSite([
            'allowedIpAddresses' => '192.168.0.0/24',
            'baseVariants' => [
                [
                    'base' => 'https://cms.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                    'allowedIpAddresses' => '203.0.113.5',
                ],
            ],
        ]);

        self::assertSame('203.0.113.5', $this->subject->getAllowedIpAddresses($site));
    }

    #[Test]
    public function emptyAllowedIpAddressesOfTheActiveBaseVariantFallBackToTheSite(): void
    {
        $site = $this->buildSite([
            'allowedIpAddresses' => '192.168.0.0/24',
            'baseVariants' => [
                [
                    'base' => 'https://cms.example.com/',
                    'condition' => 'applicationContext == "Testing"',
                    'allowedIpAddresses' => '',
                ],
            ],
        ]);

        self::assertSame('192.168.0.0/24', $this->subject->getAllowedIpAddresses($site));
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function buildSite(array $configuration = []): Site
    {
        return new Site('main', 1, array_merge(
            [
                'base' => 'https://www.example.com/',
                'languages' => [['languageId' => 0, 'locale' => 'en_US.UTF-8', 'base' => '/']],
            ],
            $configuration
        ));
    }
}
