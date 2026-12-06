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

namespace Catlyn\Tests\Unit\ValueObject\Integer;

use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\ValueObject\Integer\PositiveInteger;
use ValueError;

/**
 * @internal
 */
final class PositiveIntegerTest extends TestCase
{
    public function testItShouldThrowExceptionWhenProvidedIntegerIsNotPositive(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Provided integer must be positive. (-1 given)');

        new PositiveInteger(-1);
    }

    public function testItShouldReturnValue(): void
    {
        $value = 1;
        $positiveInteger = new PositiveInteger($value);

        $this->assertSame($value, $positiveInteger->getValue());
    }

    public function testEquals(): void
    {
        $positiveInteger = new PositiveInteger(1);
        $positiveInteger2 = new PositiveInteger(1);
        $positiveInteger3 = new PositiveInteger(2);

        $this->assertTrue($positiveInteger->equals($positiveInteger2));
        $this->assertFalse($positiveInteger->equals($positiveInteger3));
    }

    public function testItShouldBeValidatedAfterUnSerialization(): void
    {
        $positiveInteger = new PositiveInteger(42);
        $serialized = serialize($positiveInteger);

        $serialized = str_replace('i:42;', 'i:-42;', $serialized);

        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Provided integer must be positive. (-42 given)');
        unserialize($serialized);
    }
}
