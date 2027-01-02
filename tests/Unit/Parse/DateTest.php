<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit\Parse;

use PHPUnit\Framework\TestCase;
use SimplePie\Parse\Date;

class DateTest extends TestCase
{
    public function testNamespacedClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie\Parse\Date'));
    }

    public function testClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie_Parse_Date'));
    }

    /**
     * @return iterable<array{string, int}>
     */
    public static function w3cDtfDatesProvider(): iterable
    {
        // The examples enclosed within come from the W3C Date and Time Formats note
        // https://www.w3.org/TR/NOTE-datetime
        yield 'Year' => [
            '1997',
            852076800,
        ];
        yield 'Year and month' => [
            '1997-07',
            867715200,
        ];
        yield 'Complete date' => [
            '1997-07-16',
            869011200,
        ];
        yield 'Complete date plus hours and minutes' => [
            '1997-07-16T19:20+01:00',
            869077200,
        ];
        yield 'Complete date plus hours, minutes and seconds' => [
            '1997-07-16T19:20:30+01:00',
            869077230,
        ];
        yield 'Complete date plus hours, minutes, seconds and a decimal fraction of a second' => [
            '1997-07-16T19:20:30.45+01:00',
            869077230,
        ];

        yield 'W3CDTF Example 1' => [
            '1994-11-05T08:15:30-05:00',
            784041330,
        ];
        yield 'W3CDTF Example 2' => [
            '1994-11-05T13:15:30Z',
            784041330,
        ];

        yield 'bug 259 test 0' => [
            '1994-11-05T08:15:30-0500',
            784041330,
        ];
    }

    /**
     * @dataProvider w3cDtfDatesProvider
     */
    public function testW3cDtf(string $data, int $expected): void
    {
        $date = new Date();
        self::assertSame(
            $expected,
            $date->date_w3cdtf($data)
        );
    }

    /**
     * @return iterable<array{string, int}>
     */
    public static function timezonesProvider(): iterable
    {
        yield 'ADT' => ['ADT', -10800];
        yield 'AST' => ['AST', -14400];
        yield 'AWDT' => ['AWDT', 32400];
        yield 'AWST' => ['AWST', 28800];
        yield 'CHST' => ['CHST', 36000];
        yield 'EST' => ['EST', -18000];
        yield 'GMT' => ['GMT', 0];
        yield 'HDT' => ['HDT', -32400];
        yield 'HKT' => ['HKT', 28800];
        yield 'HST' => ['HST', -36000];
        yield 'IDT' => ['IDT', 10800];
        yield 'IST' => ['IST', 19800];
        yield 'MEST' => ['MEST', 7200];
        yield 'MET' => ['MET', 3600];
        yield 'MSD' => ['MSD', 14400];
        yield 'MSK' => ['MSK', 10800];
        yield '+0530' => ['+0530', 19800];
        yield '+05:30' => ['+05:30', 19800];
        yield 'GMT+0530' => ['GMT+0530', 19800];
        yield 'GMT-0300' => ['GMT-0300', -10800];
        yield 'UTC+05:30' => ['UTC+05:30', 19800];
    }

    /**
     * @dataProvider timezonesProvider
     */
    public function testRfc2822Timezones(string $timezone, int $offset): void
    {
        $date = new Date();
        self::assertSame(
            784041330 - $offset,
            $date->date_rfc2822('Sat, 05 Nov 1994 13:15:30 ' . $timezone)
        );
    }

    public function testRfc850Timezone(): void
    {
        $date = new Date();
        self::assertSame(
            784041330 - 19800,
            $date->date_rfc850('Saturday, 05-Nov-94 13:15:30 IST')
        );
    }

    /**
     * A comment whose content ends with an escaped backslash ("\\") must
     * still be closed by the following ")"; the backslash escapes itself,
     * not the parenthesis.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function rfc2822CommentsProvider(): iterable
    {
        yield 'simple comment' => ['a(comment)b', 'ab'];
        yield 'escaped closing paren' => ['a(esc\\)paren)b', 'ab'];
        yield 'escaped backslash then close' => ['a(\\\\)b', 'ab'];
        yield 'escaped backslash mid comment' => ['a(\\\\x)b', 'ab'];
    }

    /**
     * @dataProvider rfc2822CommentsProvider
     */
    public function testRemoveRfc2822Comments(string $input, string $expected): void
    {
        $date = new Date();
        self::assertSame($expected, $date->remove_rfc2822_comments($input));
    }

    public function testRfc2822WithCommentContainingEscapedBackslash(): void
    {
        $date = new Date();
        self::assertSame(
            784041330,
            $date->date_rfc2822('Sat, 05 Nov 1994 13:15:30 (x\\\\) +0000')
        );
    }
}
