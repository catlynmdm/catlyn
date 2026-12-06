<?php

declare(strict_types = 1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace Catlyn\Tests\Unit\ValueObject\String;

use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\ValueObject\String\Path;
use ValueError;

/**
 * @internal
 */
final class PathTest extends TestCase
{
    public function testItShouldThrowExceptionWhenProvidedPathDoesNotStartWithSlash(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Path must start with a slash.');

        new Path('path');
    }

    public function testItShouldThrowExceptionWhenProvidedPathContainsConsecutiveSlashes(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Path must not contain consecutive slashes.');

        new Path('/path//path');
    }

    public function testItShouldReturnValue(): void
    {
        $value = '/path';
        $path = new Path($value);

        $this->assertSame($value, $path->getValue());
    }

    public function testEquals(): void
    {
        $path = new Path('/path');
        $path2 = new Path('/path');
        $path3 = new Path('/path2');

        $this->assertTrue($path->equals($path2));
        $this->assertFalse($path->equals($path3));
    }

    public function testItShouldBeValidatedAfterUnSerialization(): void
    {
        $path = new Path('/mypath');
        $serialized = serialize($path);

        $serialized = str_replace('/mypath', '!mypath', $serialized);

        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Path must start with a slash.');

        unserialize($serialized);
    }
}
