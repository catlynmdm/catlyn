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

namespace Catlyn\Model\User\Workspace;

class DataObject extends AbstractWorkspace
{
    /**
     * @internal
     */
    protected bool $save = false;

    /**
     * @internal
     */
    protected bool $unpublish = false;

    /**
     * @internal
     */
    protected ?string $lEdit = null;

    /**
     * @internal
     */
    protected ?string $lView = null;

    /**
     * @internal
     */
    protected ?string $layouts = null;

    /**
     * @return $this
     */
    public function setSave(bool $save): static
    {
        $this->save = $save;

        return $this;
    }

    public function getSave(): bool
    {
        return $this->save;
    }

    /**
     * @return $this
     */
    public function setUnpublish(bool $unpublish): static
    {
        $this->unpublish = $unpublish;

        return $this;
    }

    public function getUnpublish(): bool
    {
        return $this->unpublish;
    }

    public function setLEdit(?string $lEdit): void
    {
        //@TODO - at the moment disallowing all languages is not possible - the empty lEdit value means that every language is allowed to edit...
        $this->lEdit = $lEdit;
    }

    public function getLEdit(): ?string
    {
        return $this->lEdit;
    }

    public function setLView(?string $lView): void
    {
        $this->lView = $lView;
    }

    public function getLView(): ?string
    {
        return $this->lView;
    }

    public function setLayouts(?string $layouts): void
    {
        $this->layouts = $layouts;
    }

    public function getLayouts(): ?string
    {
        return $this->layouts;
    }
}
