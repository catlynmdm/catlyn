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

namespace Catlyn\Migration\Pimcore;

/**
 * What the migration found, did (or would do, in a dry run) and left alone.
 *
 * @internal
 */
final class MigrationReport
{
    /** @var list<string> reasons not to run */
    private array $errors = [];

    /** @var array<string, true> */
    private array $warnings = [];

    /** @var array<string, string> bundle => where it was found */
    private array $unsupported = [];

    /** @var array<string, int> step => number of changes */
    private array $changes = [];

    /** @var list<string> SQL statements and file operations, in order */
    private array $operations = [];

    /** @var array<string, int> place => values that still mention Pimcore */
    private array $leftovers = [];

    /** @var array<string, string> */
    private array $facts = [];

    public function error(string $message): void
    {
        $this->errors[] = $message;
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function warn(string $message): void
    {
        $this->warnings[$message] = true;
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return array_keys($this->warnings);
    }

    public function unsupported(string $bundle, string $where): void
    {
        $this->unsupported[$bundle] = isset($this->unsupported[$bundle]) && !str_contains($this->unsupported[$bundle], $where)
            ? $this->unsupported[$bundle] . ', ' . $where
            : $where;
    }

    /**
     * @return array<string, string>
     */
    public function unsupportedBundles(): array
    {
        ksort($this->unsupported);

        return $this->unsupported;
    }

    public function change(string $step, string $operation, int $count = 1): void
    {
        $this->changes[$step] = ($this->changes[$step] ?? 0) + $count;
        $this->operations[] = $operation;
    }

    public function count(string $step, int $count = 1): void
    {
        $this->changes[$step] = ($this->changes[$step] ?? 0) + $count;
    }

    /**
     * @return array<string, int>
     */
    public function changes(): array
    {
        return $this->changes;
    }

    public function totalChanges(): int
    {
        return array_sum($this->changes);
    }

    /**
     * @return list<string>
     */
    public function operations(): array
    {
        return $this->operations;
    }

    public function leftover(string $place, int $count = 1): void
    {
        $this->leftovers[$place] = ($this->leftovers[$place] ?? 0) + $count;
    }

    /**
     * @return array<string, int>
     */
    public function leftovers(): array
    {
        ksort($this->leftovers);

        return $this->leftovers;
    }

    public function fact(string $name, string $value): void
    {
        $this->facts[$name] = $value;
    }

    /**
     * @return array<string, string>
     */
    public function facts(): array
    {
        return $this->facts;
    }
}
