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

namespace Catlyn\Model\DataObject\ClassDefinition\Data\Geo;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\ClassDefinition\Data\AfterDecryptionUnmarshallerInterface;
use Catlyn\Model\DataObject\ClassDefinition\Data\BeforeEncryptionMarshallerInterface;
use Catlyn\Model\DataObject\ClassDefinition\Data\TypeDeclarationSupportInterface;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\DataObject\Traits\DataHeightTrait;
use Catlyn\Model\DataObject\Traits\DataWidthTrait;
use Catlyn\Tool\Serialize;

abstract class AbstractGeo extends Data implements TypeDeclarationSupportInterface, BeforeEncryptionMarshallerInterface, AfterDecryptionUnmarshallerInterface
{
    use DataHeightTrait;
    use DataWidthTrait;

    /**
     * @internal
     *
     */
    public float $lat = 0.0;

    /**
     * @internal
     *
     */
    public float $lng = 0.0;

    /**
     * @internal
     *
     */
    public int $zoom = 1;

    /**
     * @internal
     *
     */
    public string $mapType = 'roadmap';

    public function getLat(): float
    {
        return $this->lat;
    }

    /**
     * @return $this
     */
    public function setLat(float $lat): static
    {
        $this->lat = $lat;

        return $this;
    }

    public function getLng(): float
    {
        return $this->lng;
    }

    /**
     * @return $this
     */
    public function setLng(float $lng): static
    {
        $this->lng = $lng;

        return $this;
    }

    public function getZoom(): int
    {
        return $this->zoom;
    }

    /**
     * @return $this
     */
    public function setZoom(int $zoom): static
    {
        $this->zoom = $zoom;

        return $this;
    }

    public function marshalBeforeEncryption(mixed $value, ?Concrete $object = null, array $params = []): mixed
    {
        return Serialize::serialize($value);
    }

    public function unmarshalAfterDecryption(mixed $value, ?Concrete $object = null, array $params = []): mixed
    {
        return Serialize::unserialize($value, [\Catlyn\Model\DataObject\Data\GeoCoordinates::class, \Catlyn\Model\DataObject\Data\Geobounds::class]);
    }
}
