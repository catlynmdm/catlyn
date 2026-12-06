<?php

declare(strict_types=1);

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

namespace Catlyn\Tests\Unit\Document\Tag\Block;

use LogicException;
use Catlyn\Document\Editable\Block\BlockStateStack;
use Catlyn\Tests\Support\Test\TestCase;
use ReflectionClass;
use RuntimeException;

class BlockStateStackTest extends TestCase
{
    public function testStackHasDefaultState(): void
    {
        $stack = new BlockStateStack();

        $this->assertEquals(1, $stack->count());
    }

    public function testPushAndPop(): void
    {
        $stack = new BlockStateStack();

        $this->assertEquals(1, $stack->count());

        $stack->push();

        $this->assertEquals(2, $stack->count());

        $tmpState = $stack->getCurrentState();

        $stack->push();
        $stack->push();
        $stack->push();

        $this->assertEquals(5, $stack->count());

        $stack->pop();
        $stack->pop();

        $this->assertEquals(3, $stack->count());

        $stack->pop();

        $this->assertEquals(2, $stack->count());
        $this->assertEquals($tmpState, $stack->getCurrentState());

        $stack->pop();

        $this->assertEquals(1, $stack->count());
    }

    public function testExceptionOnPopLastState(): void
    {
        $stack = new BlockStateStack();
        $stack->push();
        $stack->pop();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Can\'t pop the last state off the stack');

        $stack->pop();
    }

    public function testExceptionOnCurrentStateWithoutDefaultState(): void
    {
        // this should never happen, but just to check if the current state
        // handles an empty state properly
        $reflector = new ReflectionClass(BlockStateStack::class);

        /** @var BlockStateStack $stack */
        $stack = $reflector->newInstanceWithoutConstructor();

        $this->assertInstanceOf(BlockStateStack::class, $stack);
        $this->assertEquals(0, $stack->count());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('State stack is empty');

        $stack->getCurrentState();
    }
}
