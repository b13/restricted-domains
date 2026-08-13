<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Tests\Unit\Middleware;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\RestrictedDomains\Configuration\RestrictionResolver;
use B13\RestrictedDomains\Http\ClientIpMatcher;
use B13\RestrictedDomains\Middleware\BackendUserRestriction;
use B13\RestrictedDomains\View\TemplateRenderer;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Routing\BackendEntryPointResolver;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class BackendUserRestrictionTest extends UnitTestCase
{
    public const HANDLED = 'handled by the rest of the stack';

    #[Test]
    public function requestOfALoggedInBackendUserIsHandled(): void
    {
        $subject = $this->buildSubject(backendUserLoggedIn: true, restricted: true);

        self::assertSame(self::HANDLED, (string)$subject->process($this->buildRequest(), $this->buildHandler())->getBody());
    }

    #[Test]
    public function requestWithoutASiteIsHandled(): void
    {
        $subject = $this->buildSubject(backendUserLoggedIn: false, restricted: true);
        $request = new ServerRequest('https://cms.example.com/');

        self::assertSame(self::HANDLED, (string)$subject->process($request, $this->buildHandler())->getBody());
    }

    #[Test]
    public function requestToAnUnrestrictedSiteIsHandled(): void
    {
        $subject = $this->buildSubject(backendUserLoggedIn: false, restricted: false);

        self::assertSame(self::HANDLED, (string)$subject->process($this->buildRequest(), $this->buildHandler())->getBody());
    }

    #[Test]
    public function requestFromAnAllowedIpAddressIsHandled(): void
    {
        $subject = $this->buildSubject(backendUserLoggedIn: false, restricted: true, ipAddressAllowed: true);

        self::assertSame(self::HANDLED, (string)$subject->process($this->buildRequest(), $this->buildHandler())->getBody());
    }

    #[Test]
    public function requestToARestrictedSiteIsDenied(): void
    {
        $subject = $this->buildSubject(backendUserLoggedIn: false, restricted: true);

        $response = $subject->process($this->buildRequest(), $this->buildHandler());

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('noindex, nofollow', $response->getHeaderLine('X-Robots-Tag'));
        self::assertStringContainsString('access denied', (string)$response->getBody());
    }

    #[Test]
    public function statusCodeOfTheExtensionConfigurationIsUsed(): void
    {
        $subject = $this->buildSubject(backendUserLoggedIn: false, restricted: true, extensionConfiguration: ['statusCode' => '404']);

        self::assertSame(404, $subject->process($this->buildRequest(), $this->buildHandler())->getStatusCode());
    }

    /**
     * @param array<string, string> $extensionConfiguration
     */
    private function buildSubject(
        bool $backendUserLoggedIn,
        bool $restricted,
        bool $ipAddressAllowed = false,
        array $extensionConfiguration = []
    ): BackendUserRestriction {
        $backendUser = null;
        if ($backendUserLoggedIn) {
            $backendUser = self::createStub(BackendUserAuthentication::class);
            $backendUser->user = ['uid' => 13];
        }
        $context = self::createStub(Context::class);
        $context->method('getAspect')->willReturn(new UserAspect($backendUser));

        $restrictionResolver = self::createStub(RestrictionResolver::class);
        $restrictionResolver->method('requiresBackendUserLogin')->willReturn($restricted);
        $restrictionResolver->method('getAllowedIpAddresses')->willReturn('192.168.0.0/24');

        $clientIpMatcher = self::createStub(ClientIpMatcher::class);
        $clientIpMatcher->method('matches')->willReturn($ipAddressAllowed);

        $backendEntryPointResolver = self::createStub(BackendEntryPointResolver::class);
        $backendEntryPointResolver->method('getUriFromRequest')->willReturn(new Uri('https://cms.example.com/typo3/'));

        $templateRenderer = self::createStub(TemplateRenderer::class);
        $templateRenderer->method('render')->willReturn('<h1>access denied</h1>');

        $extensionConfigurationStub = self::createStub(ExtensionConfiguration::class);
        $extensionConfigurationStub->method('get')->willReturnCallback(
            static fn(string $extension, string $path): string => $extensionConfiguration[$path] ?? ''
        );

        return new BackendUserRestriction(
            $context,
            $restrictionResolver,
            $clientIpMatcher,
            $backendEntryPointResolver,
            $templateRenderer,
            $extensionConfigurationStub
        );
    }

    private function buildRequest(): ServerRequestInterface
    {
        $site = new Site('main', 1, [
            'base' => 'https://cms.example.com/',
            'languages' => [['languageId' => 0, 'locale' => 'en_US.UTF-8', 'base' => '/']],
        ]);
        return (new ServerRequest('https://cms.example.com/'))->withAttribute('site', $site);
    }

    private function buildHandler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new HtmlResponse(BackendUserRestrictionTest::HANDLED);
            }
        };
    }
}
