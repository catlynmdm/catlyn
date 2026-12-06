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

namespace Catlyn\Loader\ImplementationLoader;

/**
 * Loads implementations from a fixed name => className map
 *
 * @internal
 */
class ClassMapLoader extends AbstractClassNameLoader
{
    protected array $classMap = [];

    public function __construct(array $classMap = [])
    {
        foreach ($classMap as $source => $target) {
            $this->classMap[$this->normalizeName($source)] = $this->normalizeName($target);
        }
    }

    public function supports(string $name): bool
    {
        return isset($this->classMap[$this->normalizeName($name)]);
    }

    public function getClassMap(): array
    {
        return $this->classMap;
    }

    protected function getClassName(string $name): string
    {
        return $this->classMap[$this->normalizeName($name)];
    }

    /**
     * Strip leading slashes from class names
     */
    private function normalizeName(string $name): string
    {
        return ltrim($name, '\\');
    }
}
