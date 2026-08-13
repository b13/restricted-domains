<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Configuration;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Answers whether the domain a request came in on is restricted, and which IP addresses may
 * pass it without a backend login.
 *
 * Both settings are read from the base variant that is active for the current request and fall
 * back to the site itself, so both a single variant and a whole site can be restricted:
 *
 *     base: 'https://www.example.com'
 *     baseVariants:
 *       -
 *         base: 'https://cms.example.com'
 *         condition: 'applicationContext == "Production"'
 *         requireBackendUserLogin: true
 *         allowedIpAddresses: '192.168.0.0/24'
 */
class RestrictionResolver
{
    /**
     * Keys of the settings within the site configuration and within a single baseVariants entry.
     */
    public const CONFIGURATION_KEY_REQUIRE_BACKEND_USER_LOGIN = 'requireBackendUserLogin';
    public const CONFIGURATION_KEY_ALLOWED_IP_ADDRESSES = 'allowedIpAddresses';

    public function requiresBackendUserLogin(Site $site): bool
    {
        return (bool)$this->resolveValue($site, self::CONFIGURATION_KEY_REQUIRE_BACKEND_USER_LOGIN);
    }

    /**
     * Unlike the flag, an empty list on the active variant counts as "not set here" and falls back
     * to the site: the Sites module writes every field of a variant, and an empty input must not
     * wipe the list the site as a whole carries.
     *
     * @return string list of IP addresses, may be empty
     */
    public function getAllowedIpAddresses(Site $site): string
    {
        $activeBaseVariant = $this->resolveActiveBaseVariant($site);
        $allowedIpAddresses = $this->normalizeIpAddresses($activeBaseVariant[self::CONFIGURATION_KEY_ALLOWED_IP_ADDRESSES] ?? null);
        if ($allowedIpAddresses !== '') {
            return $allowedIpAddresses;
        }
        return $this->normalizeIpAddresses($site->getConfiguration()[self::CONFIGURATION_KEY_ALLOWED_IP_ADDRESSES] ?? null);
    }

    /**
     * Accepts both notations YAML invites - a comma-separated string and a list of addresses.
     */
    protected function normalizeIpAddresses(mixed $allowedIpAddresses): string
    {
        if (is_array($allowedIpAddresses)) {
            $allowedIpAddresses = implode(',', array_filter($allowedIpAddresses, 'is_scalar'));
        }
        return is_string($allowedIpAddresses) ? trim($allowedIpAddresses) : '';
    }

    /**
     * The active base variant wins as long as it carries the key at all - only then a single
     * domain can opt out of a setting the site as a whole has.
     */
    protected function resolveValue(Site $site, string $key): mixed
    {
        $activeBaseVariant = $this->resolveActiveBaseVariant($site);
        if ($activeBaseVariant !== null && isset($activeBaseVariant[$key])) {
            return $activeBaseVariant[$key];
        }
        return $site->getConfiguration()[$key] ?? null;
    }

    /**
     * Site resolves its base variants at construction time - the first variant whose condition
     * matches wins - but only keeps the resulting base, not which variant produced it. The
     * variant is therefore identified by comparing the resolved base against the configured
     * ones, which also keeps http/https pairs of the same host apart.
     *
     * @return array<string, mixed>|null the active variant, or null if the plain base is active
     */
    protected function resolveActiveBaseVariant(Site $site): ?array
    {
        $resolvedBase = $site->getBase();
        foreach ($site->getConfiguration()['baseVariants'] ?? [] as $baseVariant) {
            if (!is_array($baseVariant) || !is_string($baseVariant['base'] ?? null)) {
                continue;
            }
            $variantBase = new Uri($baseVariant['base']);
            if ($variantBase->getHost() !== $resolvedBase->getHost()) {
                continue;
            }
            // A variant may omit the scheme, in that case host and path decide alone.
            if ($variantBase->getScheme() !== '' && $variantBase->getScheme() !== $resolvedBase->getScheme()) {
                continue;
            }
            if (rtrim($variantBase->getPath(), '/') !== rtrim($resolvedBase->getPath(), '/')) {
                continue;
            }
            return $baseVariant;
        }
        return null;
    }
}
