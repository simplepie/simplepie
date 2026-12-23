<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit\Net;

use PHPUnit\Framework\TestCase;

class IPv6Test extends TestCase
{
    public function testNamespacedClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie\Net\IPv6'));
    }

    public function testClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie_Net_IPv6'));
    }

    /**
     * @return array<array{string}>
     */
    public static function malformedAddressProvider(): array
    {
        return [
            ['.'],
            ['1.2'],
            ['::1:2:3:4:5:6:7:8:9'],
            ['1:2:3:4:5:6:7:8:9::'],
            ['1::2:3:4:5:6:7:8:9'],
            ['::g'],
        ];
    }

    /**
     * Malformed addresses, e.g. from the bracketed host of a URL, must be rejected without error
     * @dataProvider malformedAddressProvider
     */
    public function testCheckIpv6RejectsMalformedAddress(string $ip): void
    {
        self::assertFalse(\SimplePie\Net\IPv6::check_ipv6($ip));
    }

    public function testCheckIpv6AcceptsValidAddress(): void
    {
        self::assertTrue(\SimplePie\Net\IPv6::check_ipv6('::1'));
        self::assertTrue(\SimplePie\Net\IPv6::check_ipv6('::ffff:1.2.3.4'));
    }
}
