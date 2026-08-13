<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Http;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Matches the IP address a request came from against a list of allowed addresses.
 *
 * The list uses the notation TYPO3 uses everywhere else for IP lists: comma-separated,
 * IPv4 and IPv6, with wildcards ("192.168.*.*") and CIDR ranges ("192.168.0.0/24"),
 * and "*" for "any address".
 */
class ClientIpMatcher
{
    public function matches(ServerRequestInterface $request, string $allowedIpAddresses): bool
    {
        $allowedIpAddresses = trim($allowedIpAddresses);
        if ($allowedIpAddresses === '') {
            return false;
        }
        $clientIp = $this->resolveClientIp($request);
        return $clientIp !== '' && GeneralUtility::cmpIP($clientIp, $allowedIpAddresses);
    }

    /**
     * NormalizedParams already resolves the address behind a reverse proxy according to
     * $TYPO3_CONF_VARS[SYS][reverseProxyIP] and friends, so a load balancer does not turn
     * every visitor into the same allowed address.
     *
     * The attribute is set by the "normalized-params-attribute" middleware long before this one,
     * building it from the request is only a fallback for a stack that dropped it.
     */
    protected function resolveClientIp(ServerRequestInterface $request): string
    {
        $normalizedParams = $request->getAttribute('normalizedParams');
        if (!$normalizedParams instanceof NormalizedParams) {
            $normalizedParams = NormalizedParams::createFromRequest($request);
        }
        return $normalizedParams->getRemoteAddress();
    }
}
