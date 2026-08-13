<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\Tests\Unit\Http;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\RestrictedDomains\Http\ClientIpMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ClientIpMatcherTest extends UnitTestCase
{
    public static function ipAddressesDataProvider(): \Generator
    {
        yield 'empty list lets nobody in' => ['203.0.113.5', '', false];
        yield 'list of blanks lets nobody in' => ['203.0.113.5', '   ', false];
        yield 'exact address' => ['203.0.113.5', '203.0.113.5', true];
        yield 'different address' => ['203.0.113.6', '203.0.113.5', false];
        yield 'address within a list' => ['203.0.113.5', '198.51.100.1, 203.0.113.5', true];
        yield 'address outside a list' => ['203.0.113.9', '198.51.100.1, 203.0.113.5', false];
        yield 'wildcard' => ['192.168.42.17', '192.168.*.*', true];
        yield 'wildcard of another network' => ['10.0.42.17', '192.168.*.*', false];
        yield 'CIDR range' => ['192.168.0.42', '192.168.0.0/24', true];
        yield 'address beyond a CIDR range' => ['192.168.1.42', '192.168.0.0/24', false];
        yield 'any address' => ['203.0.113.5', '*', true];
        yield 'IPv6 address' => ['2001:db8::1', '2001:db8::1', true];
        yield 'IPv6 range' => ['2001:db8::1', '2001:db8::/32', true];
        yield 'IPv6 address outside a range' => ['2001:dba::1', '2001:db8::/32', false];
    }

    #[Test]
    #[DataProvider('ipAddressesDataProvider')]
    public function matchesComparesClientAddressWithTheAllowedOnes(string $clientIp, string $allowedIpAddresses, bool $expected): void
    {
        $request = new ServerRequest('https://www.example.com/', 'GET', 'php://input', [], ['REMOTE_ADDR' => $clientIp]);
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));

        self::assertSame($expected, (new ClientIpMatcher())->matches($request, $allowedIpAddresses));
    }

    #[Test]
    public function matchesBuildsNormalizedParamsIfTheAttributeIsMissing(): void
    {
        $request = new ServerRequest('https://www.example.com/', 'GET', 'php://input', [], ['REMOTE_ADDR' => '203.0.113.5']);

        self::assertTrue((new ClientIpMatcher())->matches($request, '203.0.113.0/24'));
        self::assertFalse((new ClientIpMatcher())->matches($request, '198.51.100.0/24'));
    }

    #[Test]
    public function matchesDeniesAnEmptyListWithoutLookingAtTheAddress(): void
    {
        self::assertFalse((new ClientIpMatcher())->matches(new ServerRequest('https://www.example.com/'), ''));
    }
}
