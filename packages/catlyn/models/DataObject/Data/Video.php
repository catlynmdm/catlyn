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

namespace Catlyn\Model\DataObject\Data;

use Catlyn\Model\Asset;
use Catlyn\Model\DataObject\OwnerAwareFieldInterface;
use Catlyn\Model\DataObject\Traits\ObjectVarTrait;
use Catlyn\Model\DataObject\Traits\OwnerAwareFieldTrait;
use Catlyn\Model\Element\ElementDescriptor;
use Catlyn\Model\Element\Service;

class Video implements OwnerAwareFieldInterface
{
    use OwnerAwareFieldTrait;
    use ObjectVarTrait;

    protected ?string $type = null;

    protected string|int|Asset|ElementDescriptor|null $data = null;

    protected string|int|Asset|ElementDescriptor|null $poster = null;

    protected ?string $title = null;

    protected ?string $description = null;

    public function setData(Asset|int|string|null $data): void
    {
        $this->data = $data;
        $this->markMeDirty();
    }

    public function getData(): Asset|int|string|null
    {
        return $this->data;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
        $this->markMeDirty();
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
        $this->markMeDirty();
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setPoster(Asset|int|string|null $poster): void
    {
        $this->poster = $poster;
        $this->markMeDirty();
    }

    public function getPoster(): Asset|int|string|null
    {
        return $this->poster;
    }

    public function setTitle(?string $title): void
    {
        $this->title = $title;
        $this->markMeDirty();
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function __wakeup(): void
    {
        if ($this->data instanceof ElementDescriptor) {
            $asset = Service::getElementById($this->data->getType(), $this->data->getId());
            if ($asset instanceof Asset) {
                $this->data = $asset;
            } else {
                $this->data = null;
            }
        }
        if ($this->poster instanceof ElementDescriptor) {
            $asset = Service::getElementById($this->poster->getType(), $this->poster->getId());
            if ($asset instanceof Asset) {
                $this->poster = $asset;
            } else {
                $this->poster = null;
            }
        }
    }
}
