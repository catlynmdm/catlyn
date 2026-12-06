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

namespace Catlyn\Event\Model\Document;

use Catlyn\Document\Editable\Block\BlockState;
use Catlyn\Model\Document;
use Symfony\Contracts\EventDispatcher\Event;

class EditableNameEvent extends Event
{
    /**
     * Editable type (e.g. "input")
     *
     */
    private string $type;

    /**
     * Editable name (e.g. "headline")
     *
     */
    private string $inputName;

    /**
     * The current block state
     *
     */
    private BlockState $blockState;

    /**
     * The built editable name
     *
     */
    private string $editableName;

    private Document $document;

    public function __construct(
        string $type,
        string $inputName,
        BlockState $blockState,
        string $editableName,
        Document $document
    ) {
        $this->type = $type;
        $this->inputName = $inputName;
        $this->blockState = $blockState;
        $this->editableName = $editableName;
        $this->document = $document;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getInputName(): string
    {
        return $this->inputName;
    }

    public function getBlockState(): BlockState
    {
        return $this->blockState;
    }

    public function getDocument(): Document
    {
        return $this->document;
    }

    public function getEditableName(): string
    {
        return $this->editableName;
    }

    public function setEditableName(string $editableName): void
    {
        $this->editableName = $editableName;
    }
}
