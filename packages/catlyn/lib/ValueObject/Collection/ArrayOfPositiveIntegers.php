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

namespace Catlyn\ValueObject\Collection;

use ValueError;

final class ArrayOfPositiveIntegers
{
    /**
     * @throws ValueError
     */
    public function __construct(private readonly array $value)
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
        foreach ($this->value as $value) {
            if (!is_int($value)) {
                throw new ValueError(
                    sprintf(
                        'Provided array must contain only integer values. (%s given)',
                        gettype($value)
                    ),
                );
            }

            if ($value <= 0) {
                throw new ValueError(
                    sprintf(
                        'Provided integer must be positive. (%s given)',
                        $value
                    ),
                );
            }
        }
    }

    /**
     * @return int[]
     */
    public function getValue(): array
    {
        return $this->value;
    }
}
