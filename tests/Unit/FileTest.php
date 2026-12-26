<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SimplePie\File;
use SimplePie\HTTP\Response;
use SimplePie\Tests\Fixtures\FileMock;

class FileTest extends TestCase
{
    public function testNamespacedClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie\File'));
    }

    public function testClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie_File'));
    }

    public function testFileExtendsResponse(): void
    {
        self::assertInstanceOf(Response::class, new FileMock(''));
    }

    /**
     * @return array<array{File}>
     */
    public static function getResponseData(): iterable
    {
        yield [new FileMock('http://example.com/feed')];
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetRequestedUriReturnsString(File $response): void
    {
        self::assertSame(
            'http://example.com/feed',
            $response->get_final_requested_uri()
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetStatusCodeReturnsInt(File $response): void
    {
        self::assertSame(
            200,
            $response->get_status_code()
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeadersReturnsArray(File $response): void
    {
        self::assertSame(
            ['content-type' => ['application/atom+xml']],
            $response->get_headers()
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testHasHeadersReturnsTrue(File $response): void
    {
        self::assertTrue($response->has_header('Content-Type'));
    }

    /**
     * @dataProvider getResponseData
     */
    public function testHasHeadersReturnsFalse(File $response): void
    {
        self::assertFalse($response->has_header('X-Custom-Header'));
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderReturnsArray(File $response): void
    {
        self::assertSame(
            ['application/atom+xml'],
            $response->get_header('CONTENT-TYPE')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderReturnsEmptyArray(File $response): void
    {
        self::assertSame(
            [],
            $response->get_header('X-Custom-Header')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderLineReturnsString(File $response): void
    {
        self::assertSame(
            'application/atom+xml',
            $response->get_header_line('content-Type')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderLineReturnsEmptyString(File $response): void
    {
        self::assertSame(
            '',
            $response->get_header_line('X-Custom-Header')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetBodyContentReturnsString(File $response): void
    {
        self::assertSame(
            '<?xml version="1.0" encoding="utf-8"?><feed xmlns="http://www.w3.org/2005/Atom" />',
            $response->get_body_content()
        );
    }

    public function testFromResponseFindsMixedCaseHeaders(): void
    {
        $response = $this->createStub(Response::class);
        $response->method('get_final_requested_uri')->willReturn('https://example.com/feed.xml');
        $response->method('get_status_code')->willReturn(200);
        $response->method('get_headers')->willReturn([
            'Content-Type' => ['application/rss+xml; charset=UTF-8'],
            'X-Custom-Header' => ['a'],
            'x-custom-header' => ['b'],
        ]);

        $file = File::fromResponse($response);

        self::assertTrue($file->has_header('content-type'));
        self::assertSame('application/rss+xml; charset=UTF-8', $file->get_header_line('Content-Type'));
        self::assertSame(['a', 'b'], $file->get_header('x-custom-header'));
    }

    /**
     * An option refused by cURL, here a proxy address too long for libcurl, must cancel the request,
     * instead of connecting directly to the URL.
     */
    public function testRequestIsCancelledWhenCurlRefusesAnOption(): void
    {
        if (!function_exists('curl_exec')) {
            self::markTestSkipped('requires cURL');
        }
        $server = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($server);
        $address = stream_socket_get_name($server, false);
        self::assertIsString($address);

        $file = new File('http://' . $address . '/feed', 2, 0, [], 'SimplePie tests', false, [
            CURLOPT_PROXY => str_repeat('a', 8000001) . '@192.0.2.1:3128',
            CURLOPT_PROXYTYPE => CURLPROXY_HTTP,
        ]);

        self::assertFalse($file->success);
        self::assertSame('cURL refused an option', $file->error);
        self::assertFalse(@stream_socket_accept($server, 0), 'Direct connection to the URL');
        fclose($server);
    }
}
