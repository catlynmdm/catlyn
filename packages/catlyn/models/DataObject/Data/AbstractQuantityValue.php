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

use Exception;
use InvalidArgumentException;
use Catlyn;
use Catlyn\Model\DataObject\OwnerAwareFieldInterface;
use Catlyn\Model\DataObject\QuantityValue\Unit;
use Catlyn\Model\DataObject\QuantityValue\UnitConversionService;
use Catlyn\Model\DataObject\Traits\ObjectVarTrait;
use Catlyn\Model\DataObject\Traits\OwnerAwareFieldTrait;
use Catlyn\Model\Exception\NotFoundException;

abstract class AbstractQuantityValue implements OwnerAwareFieldInterface
{
    use ObjectVarTrait;
    use OwnerAwareFieldTrait;

    protected string|null $unitId = null;

    protected ?Unit $unit = null;

    /**
     * @throws NotFoundException
     */
    public function __construct(Unit|string|null $unit = null)
    {
        if ($unit instanceof Unit) {
            $this->unit = $unit;
        } elseif ($unit) {
            $existingUnit = Unit::getById($unit);
            if ($existingUnit) {
                $this->unit = $existingUnit;
            } else {
                throw new NotFoundException('Unit ' . $unit . ' was not found.');
            }
        }
        $this->unitId = $this->unit?->getId();
        $this->markMeDirty();
    }

    /**
     * @throws NotFoundException
     */
    public function setUnitId(string $unitId): void
    {
        $this->unitId = null;
        $this->unit = null;
        $unit = Unit::getById($unitId);

        if ($unit) {
            $this->unitId = $unitId;
            $this->unit = $unit;
        } else {
            throw new NotFoundException('Unit Id ' . $unitId . ' was not found.');
        }
        $this->markMeDirty();
    }

    public function getUnitId(): string|null
    {
        return $this->unitId;
    }

    public function getUnit(): ?Unit
    {
        if (empty($this->unit) && !empty($this->unitId)) {
            $this->unit = Unit::getById($this->unitId);
        }

        return $this->unit;
    }

    /**
     * @param string|Unit $unit target unit. if string provided, unit is tried to be found by abbreviation
     *
     * @throws Exception
     */
    public function convertTo(Unit|string $unit): AbstractQuantityValue
    {
        if (is_string($unit)) {
            $unitObject = Unit::getByAbbreviation($unit);
            if (!$unitObject instanceof Unit) {
                throw new InvalidArgumentException('Unit with abbreviation "'.$unit.'" does not exist');
            }
            $unit = $unitObject;
        }

        if (!$unit instanceof Unit) {
            throw new InvalidArgumentException('Please provide unit as '.Unit::class.' object or as string');
        }

        /** @var UnitConversionService $converter */
        $converter = Catlyn::getContainer()->get(UnitConversionService::class);

        return $converter->convert($this, $unit);
    }

    abstract public function getValue(): mixed;

    abstract public function __toString(): string;
}
