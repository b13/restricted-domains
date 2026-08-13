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
 * Answers whether the domain a request came in on is restricted.
 *
 * The flag is read from the base variant that is active for the current request and falls back
 * to the site itself, so both a single variant and a whole site can be restricted:
 *
 *     base: 'https://www.example.com'
 *     baseVariants:
 *       -
 *         base: 'https://cms.example.com'
 *         condition: 'applicationContext == "Production"'
 *         requireBackendUserLogin: true
 */
class RestrictionResolver
{
    /**
     * Key of the flag within the site configuration and within a single baseVariants entry.
     */
    public const CONFIGURATION_KEY = 'requireBackendUserLogin';

    public function requiresBackendUserLogin(Site $site): bool
    {
        $activeBaseVariant = $this->resolveActiveBaseVariant($site);
        if ($activeBaseVariant !== null && isset($activeBaseVariant[self::CONFIGURATION_KEY])) {
            return (bool)$activeBaseVariant[self::CONFIGURATION_KEY];
        }
        return (bool)($site->getConfiguration()[self::CONFIGURATION_KEY] ?? false);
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
