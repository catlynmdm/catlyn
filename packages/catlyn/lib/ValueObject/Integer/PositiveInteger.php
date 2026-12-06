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

namespace Catlyn\ValueObject\Integer;

use ValueError;

final class PositiveInteger
{
    /**
     * @throws ValueError
     */
    public function __construct(private readonly int $value)
    {
        $this->validate();
    }

    /**
     * @throws ValueError
     */
    public function __wakeup(): void
    {
        $this->validate();
    }

    private function validate(): void
    {
        if ($this->value <= 0) {
            throw new ValueError(
                sprintf(
                    'Provided integer must be positive. (%s given)',
                    $this->value
                ),
            );
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(PositiveInteger $positiveInteger): bool
    {
        return $this->value === $positiveInteger->getValue();
    }
}
