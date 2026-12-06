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

namespace Catlyn\Document\Editable\Block;

use JsonSerializable;
use Catlyn\Model\Document\Editable;

/**
 * @internal
 *
 * Simple value object containing both name and real name of
 * a block.
 */
final class BlockName implements JsonSerializable
{
    private string $name;

    private string $realName;

    public function __construct(string $name, string $realName)
    {
        $this->name = $name;
        $this->realName = $realName;
    }

    /**
     * Factory method to create an instance from strings
     */
    public static function createFromNames(string $name, string $realName): self
    {
        return new self($name, $realName);
    }

    /**
     * Create an instance from a document editable
     */
    public static function createFromEditable(Editable $editable): self
    {
        return new self($editable->getName(), $editable->getRealName());
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRealName(): string
    {
        return $this->realName;
    }

    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'realName' => $this->realName,
        ];
    }
}
