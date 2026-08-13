<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Tests\Functional;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Configuration\SiteConfiguration;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * A single page under a single site, rendering "the page itself" - enough to tell a delivered
 * page from a denied one.
 */
abstract class AbstractFrontendTestCase extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['restricted_domains'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->setUpFrontendRootPage(1, ['EXT:restricted_domains/Tests/Functional/Fixtures/Frontend.typoscript']);
    }

    /**
     * @param array<string, mixed> $configuration
     * @return array<string, mixed>
     */
    protected function buildSiteConfiguration(array $configuration = []): array
    {
        return array_merge(
            [
                'rootPageId' => 1,
                'base' => 'https://www.example.com/',
                'languages' => [
                    [
                        'title' => 'English',
                        'enabled' => true,
                        'languageId' => 0,
                        'base' => '/',
                        'locale' => 'en_US.UTF-8',
                        'flag' => 'us',
                        'navigationTitle' => 'English',
                    ],
                ],
            ],
            $configuration
        );
    }

    /**
     * TYPO3 v14 writes site configuration through the SiteWriter, before that the
     * SiteConfiguration did it itself.
     *
     * @param array<string, mixed> $configuration
     */
    protected function writeSiteConfiguration(string $identifier, array $configuration): void
    {
        GeneralUtility::rmdir(Environment::getConfigPath() . '/sites/' . $identifier, true);
        if (class_exists(SiteWriter::class)) {
            $this->get(SiteWriter::class)->write($identifier, $configuration);
            return;
        }
        $this->get(SiteConfiguration::class)->write($identifier, $configuration);
    }

    protected function executeRequest(string $clientIp = '198.51.100.1'): ResponseInterface
    {
        $request = (new InternalRequest('https://www.example.com/'))
            ->withServerParams(['REMOTE_ADDR' => $clientIp, 'HTTP_HOST' => 'www.example.com']);

        return $this->executeFrontendSubRequest($request);
    }
}
