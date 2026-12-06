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

namespace Catlyn\Tests\Unit\ValueObject\Collection;

use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\ValueObject\Collection\ArrayOfPositiveIntegers;
use ValueError;

/**
 * @internal
 */
final class ArrayOfPositiveIntegersTest extends TestCase
{
    public function testItShouldThrowExceptionWhenProvidedIntegerArrayIsNotPositive(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Provided integer must be positive. (-1 given)');

        new ArrayOfPositiveIntegers([-1]);
    }

    public function testItShouldThrowExceptionWhenProvidedArrayContainsNonIntegerValues(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Provided array must contain only integer values. (string given)');

        new ArrayOfPositiveIntegers([1, 2, '3']);
    }

    public function testItShouldReturnValues(): void
    {
        $values = [1, 2, 3];
        $positiveIntegerArray = new ArrayOfPositiveIntegers($values);

        $this->assertSame($values, $positiveIntegerArray->getValue());
    }

    public function testItShouldBeValidatedAfterUnSerialization(): void
    {
        $array = new ArrayOfPositiveIntegers([1, 2, 42]);
        $serialized = serialize($array);

        $serialized =  str_replace('42', '-42', $serialized);

        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Provided integer must be positive. (-42 given)');
        unserialize($serialized);
    }
}
