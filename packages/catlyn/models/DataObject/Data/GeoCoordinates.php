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

use Catlyn\Model\DataObject\OwnerAwareFieldInterface;
use Catlyn\Model\DataObject\Traits\OwnerAwareFieldTrait;

class GeoCoordinates implements OwnerAwareFieldInterface
{
    use OwnerAwareFieldTrait;

    protected ?float $longitude = null;

    protected ?float $latitude = null;

    public function __construct(?float $latitude = null, ?float $longitude = null)
    {
        if ($latitude !== null) {
            $this->setLatitude($latitude);
        }

        if ($longitude !== null) {
            $this->setLongitude($longitude);
        }

        $this->markMeDirty();
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    /**
     * @return $this
     */
    public function setLongitude(?float $longitude): static
    {
        if ($this->longitude !== $longitude) {
            $this->longitude = $longitude;
            $this->markMeDirty();
        }

        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    /**
     * @return $this
     */
    public function setLatitude(?float $latitude): static
    {
        if ($this->latitude !== $latitude) {
            $this->latitude = $latitude;
            $this->markMeDirty();
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->latitude . '; ' . $this->longitude;
    }
}
