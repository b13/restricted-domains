<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Middleware;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\RestrictedDomains\Configuration\RestrictionResolver;
use B13\RestrictedDomains\Http\ClientIpMatcher;
use B13\RestrictedDomains\View\TemplateRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Routing\BackendEntryPointResolver;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Denies frontend requests to a restricted domain unless a backend user is logged in, or the
 * request comes from an explicitly allowed IP address.
 *
 * An editing domain serves the very same page tree as the public one, so everything reachable
 * there is duplicate content for crawlers and an unintended second entry point for visitors.
 * Marking that domain as restricted in the site configuration closes it for everybody but
 * logged-in backend users and the office, VPN or monitoring addresses listed alongside.
 *
 * The TYPO3 backend itself is unaffected - it runs in the "backend" middleware stack - so the
 * backend entry point stays reachable to log in.
 */
class BackendUserRestriction implements MiddlewareInterface
{
    protected const DEFAULT_STATUS_CODE = 403;
    protected const DEFAULT_TEMPLATE_ROOT_PATH = 'EXT:restricted_domains/Resources/Private/Templates/';

    public function __construct(
        protected readonly Context $context,
        protected readonly RestrictionResolver $restrictionResolver,
        protected readonly ClientIpMatcher $clientIpMatcher,
        protected readonly BackendEntryPointResolver $backendEntryPointResolver,
        protected readonly TemplateRenderer $templateRenderer,
        protected readonly ExtensionConfiguration $extensionConfiguration
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // The backend user is not exposed as a request attribute in the frontend stack, the
        // BackendUserAuthenticator only registers it as a Context aspect.
        if ($this->context->getAspect('backend.user')->isLoggedIn()) {
            return $handler->handle($request);
        }
        $site = $request->getAttribute('site');
        if (!$site instanceof Site || !$this->restrictionResolver->requiresBackendUserLogin($site)) {
            return $handler->handle($request);
        }
        // A backend login is one way in, coming from an allowed address is the other.
        if ($this->clientIpMatcher->matches($request, $this->restrictionResolver->getAllowedIpAddresses($site))) {
            return $handler->handle($request);
        }
        return $this->accessDeniedResponse($request);
    }

    protected function accessDeniedResponse(ServerRequestInterface $request): ResponseInterface
    {
        $content = $this->templateRenderer->render(
            'AccessDenied',
            (string)$this->getConfiguredValue('templateRootPath', self::DEFAULT_TEMPLATE_ROOT_PATH),
            ['backendUri' => (string)$this->backendEntryPointResolver->getUriFromRequest($request)],
            $request
        );

        return new HtmlResponse(
            $content,
            (int)$this->getConfiguredValue('statusCode', self::DEFAULT_STATUS_CODE),
            ['X-Robots-Tag' => 'noindex, nofollow']
        );
    }

    protected function getConfiguredValue(string $path, string|int $default): string|int
    {
        try {
            $value = $this->extensionConfiguration->get('restricted_domains', $path);
        } catch (ExtensionConfigurationExtensionNotConfiguredException|ExtensionConfigurationPathDoesNotExistException) {
            return $default;
        }
        return is_string($value) && $value !== '' ? $value : $default;
    }
}
