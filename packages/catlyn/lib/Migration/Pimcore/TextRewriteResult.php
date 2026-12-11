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
 * @internal
 */
final class TextRewriteResult
{
    private int $replacements = 0;

    /** @var array<string, true> */
    private array $unsupported = [];

    /** @var array<string, true> */
    private array $warnings = [];

    public function __construct(private string $text)
    {
    }

    public function text(): string
    {
        return $this->text;
    }

    public function setText(string $text): void
    {
        $this->text = $text;
    }

    public function replacements(): int
    {
        return $this->replacements;
    }

    public function count(int $replacements = 1): void
    {
        $this->replacements += $replacements;
    }

    /**
     * @return list<string> names of bundles, packages and classes Catlyn does not include
     */
    public function unsupported(): array
    {
        return array_keys($this->unsupported);
    }

    public function addUnsupported(string $name): void
    {
        $this->unsupported[$name] = true;
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return array_keys($this->warnings);
    }

    public function addWarning(string $warning): void
    {
        $this->warnings[$warning] = true;
    }
}
