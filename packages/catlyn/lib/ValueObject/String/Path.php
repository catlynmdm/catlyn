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

namespace Catlyn\ValueObject\String;

use ValueError;

final class Path
{
    /**
     * @throws ValueError
     */
    public function __construct(private readonly string $path)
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
        if (!str_starts_with($this->path, '/')) {
            throw new ValueError('Path must start with a slash.');
        }

        if (str_contains($this->path, '//')) {
            throw new ValueError('Path must not contain consecutive slashes.');
        }
    }

    public function getValue(): string
    {
        return $this->path;
    }

    public function equals(Path $path): bool
    {
        return $this->path === $path->getValue();
    }
}
