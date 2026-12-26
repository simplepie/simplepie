<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-FileCopyrightText: 2015 Lex Vjatkin
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class SanitizeTest extends TestCase
{
    public function testSanitize(): void
    {
        $sanitize = new SimplePie_Sanitize();

        self::assertSame(
            <<<HTML
&lt;head&gt; &amp; &lt;body&gt; /\ ' === ' &amp; " === ". Sbohem bez šátečku! Тут был Лёха.
HTML
            ,
            $sanitize->sanitize(
                <<<HTML
&#60;head&#62; &amp; &lt;body&gt; /\ ' === &apos; &#38; " === &quot;. Sbohem bez šátečku! Тут был Лёха.<script>alert('XSS')</script>
HTML
                ,
                SIMPLEPIE_CONSTRUCT_MAYBE_HTML
            ),
            'XML input (with corresponding xml entities) should be cleaned and converted to utf-8 escaped HTML'
        );
    }

    /**
     * @return array<array{string, string}>
     */
    public static function sanitizeURLProvider(): array
    {
        return [
            'simple absolute valid a href, resolved' => [
                '<a href="/path/to/doc">link</a>',
                '<a href="http://example.com/path/to/doc">link</a>'
            ],
            'image valid fully qualified src, no change expected' => [
                '<img src="http://2.example.com/image.jpg">',
                '<img src="http://2.example.com/image.jpg">'
            ],
            'image valid relative src, resolved' => [
                '<img src="image.jpg">',
                '<img src="http://example.com/image.jpg">'
            ],
            'image valid absolute src, resolved' => [
                '<img src="/image.jpg">',
                '<img src="http://example.com/image.jpg">'
            ],
            'audio relative src, resolved, fixed' => [
                '<audio src="a.mp3" />',
                '<audio src="http://example.com/a.mp3" preload="none"></audio>'
            ],
            'audio absolute source src path, resolved, fixed' => [
                '<audio><source src="/a/b.wav" /></audio>',
                '<audio preload="none"><source src="http://example.com/a/b.wav"></audio>'
            ],
            'audio with alternative source src absolute paths, resolved, fixed' => [
                '<audio><source src="a/b.wav" /><source src="/c/d.mp3" /></audio>',
                '<audio preload="none"><source src="http://example.com/a/b.wav"><source src="http://example.com/c/d.mp3"></audio>'
            ],
            'video src relative, resolved, fixed' => [
                '<video src="./b.mpeg" />',
                '<video src="http://example.com/b.mpeg" preload="none"></video>'
            ],
            'video with alternative source src, resolved, fixed' => [
                '<video><source src="a/b.mpeg" /><source src="/c/../d.mov"></video>',
                '<video preload="none"><source src="http://example.com/a/b.mpeg"><source src="http://example.com/d.mov"></video>'
            ]
        ];
    }

    /**
     * @dataProvider sanitizeURLProvider
     */
    public function testSanitizeURLResolution(string $given, string $expected): void
    {
        $sanitize = new SimplePie_Sanitize();

        $registry = new SimplePie_Registry();
        $sanitize->set_registry($registry);

        $base = 'http://example.com/';

        $actual = $sanitize->sanitize($given, SIMPLEPIE_CONSTRUCT_HTML, $base);

        // Remove newlines for PHP 7.2 compatibility
        $expected = str_replace(["\n", "\r"], '', $expected);
        $actual = str_replace(["\n", "\r"], '', $actual);

        self::assertSame($expected, $actual);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function eventHandlerAttributeProvider(): array
    {
        return [
            // Already present in the default blacklist.
            'onclick' => ['onclick'],
            'onmouseover' => ['onmouseover'],
            // Missing from the default blacklist. c.f. issue #872
            'onmouseenter' => ['onmouseenter'],
            'onmouseleave' => ['onmouseleave'],
            'onwheel' => ['onwheel'],
            'onpointerenter' => ['onpointerenter'],
            'ontoggle' => ['ontoggle'],
            'onbeforetoggle' => ['onbeforetoggle'],
            // Case-insensitive matching.
            'OnMouseEnter' => ['OnMouseEnter'],
        ];
    }

    /**
     * Inline event handler attributes (whose name starts with "on") are
     * JavaScript entry points and must always be stripped, even the ones not
     * explicitly listed in the strip_attributes blacklist.
     *
     * @dataProvider eventHandlerAttributeProvider
     */
    public function testSanitizeStripsEventHandlerAttributes(string $attribute): void
    {
        $sanitize = new SimplePie_Sanitize();

        $registry = new SimplePie_Registry();
        $sanitize->set_registry($registry);

        $given = '<h1 ' . $attribute . '="alert(1)">Heading</h1>';

        $actual = $sanitize->sanitize($given, SIMPLEPIE_CONSTRUCT_HTML, 'http://example.com/');

        self::assertSame('<h1>Heading</h1>', $actual);
    }

    public function testSanitizeStripsEventHandlerAttributesWithCustomList(): void
    {
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());
        $sanitize->strip_attributes(['id']);

        self::assertSame(
            '<h1 class="b">Heading</h1>',
            $sanitize->sanitize('<h1 id="a" class="b" onwheel="handler()">Heading</h1>', SIMPLEPIE_CONSTRUCT_HTML)
        );
    }

    public function testSanitizeKeepsEventHandlerAttributesWithEmptyList(): void
    {
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());
        $sanitize->strip_attributes([]);

        $given = '<h1 id="a" onwheel="handler()">Heading</h1>';

        self::assertSame($given, $sanitize->sanitize($given, SIMPLEPIE_CONSTRUCT_HTML));
    }

    public function testSanitizeKeepsAttributesThatAreNotEventHandlers(): void
    {
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());

        $given = '<a href="http://example.com/" title="onclick" data-onclick="x">link</a>';

        self::assertSame($given, $sanitize->sanitize($given, SIMPLEPIE_CONSTRUCT_HTML, 'http://example.com/'));
    }
}
