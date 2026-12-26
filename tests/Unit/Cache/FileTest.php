<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit\Cache;

use PHPUnit\Framework\TestCase;
use SimplePie\Cache\Base;
use SimplePie\Cache\File;

class FileTest extends TestCase
{
    /** @var string */
    private $location;

    protected function setUp(): void
    {
        $this->location = sys_get_temp_dir() . '/simplepie-cache-file-test-' . bin2hex(random_bytes(8));
        mkdir($this->location);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->location . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->location);
    }

    public function testNamespacedClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie\Cache\File'));
    }

    public function testClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie_Cache_File'));
    }

    public function testSaveAndLoad(): void
    {
        $cache = new File($this->location, 'feed', Base::TYPE_FEED);
        self::assertTrue($cache->save(['child' => ['a' => 'b']]));
        self::assertSame(['child' => ['a' => 'b']], $cache->load());
    }

    public function testLoadDoesNotInstantiateObjects(): void
    {
        file_put_contents($this->location . '/feed.spc', serialize(['child' => new \ArrayObject(['a' => 'b'])]));
        $cache = new File($this->location, 'feed', Base::TYPE_FEED);
        $data = $cache->load();
        self::assertIsArray($data);
        self::assertInstanceOf(\__PHP_Incomplete_Class::class, $data['child']);
    }

    /**
     * @return array<array{string}>
     */
    public static function notAnArrayProvider(): array
    {
        return [
            [serialize(new \ArrayObject(['a' => 'b']))],
            [serialize('a')],
        ];
    }

    /**
     * @dataProvider notAnArrayProvider
     */
    public function testLoadRejectsDataThatIsNotAnArray(string $contents): void
    {
        file_put_contents($this->location . '/feed.spc', $contents);
        $cache = new File($this->location, 'feed', Base::TYPE_FEED);
        self::assertFalse($cache->load());
    }
}
