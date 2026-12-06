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

namespace Catlyn\Model\DataObject\SelectOptions\Config;

use ArrayIterator;
use IteratorAggregate;
use Catlyn\Model;

/**
 * @method \Catlyn\Model\DataObject\SelectOptions\Config\Listing\Dao getDao()
 */
class Listing extends Model\AbstractModel implements IteratorAggregate
{
    /**
     * @internal
     *
     * @var Model\DataObject\SelectOptions\Config[]|null
     */
    protected ?array $selectOptions = null;

    /**
     * @return Model\DataObject\SelectOptions\Config[]
     */
    public function getSelectOptions(): array
    {
        if ($this->selectOptions === null) {
            $this->getDao()->loadList();
        }

        return $this->selectOptions;
    }

    /**
     * @param Model\DataObject\SelectOptions\Config[]|null $selectOptions
     *
     * @return $this
     */
    public function setSelectOptions(?array $selectOptions): static
    {
        $this->selectOptions = $selectOptions;

        return $this;
    }

    /**
     * Alias of getSelectOptions()
     *
     * @return Model\DataObject\SelectOptions\Config[]
     */
    public function load(): array
    {
        return $this->getSelectOptions();
    }

    /**
     * @return ArrayIterator<\Catlyn\Model\DataObject\SelectOptions\Config>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->getSelectOptions());
    }

    public function hasConfig(?string $id): bool
    {
        if (empty($id)) {
            return false;
        }

        $matchId = strtolower($id);
        foreach ($this as $selectOptionConfig) {
            if (strtolower($selectOptionConfig->getId()) === $matchId) {
                return true;
            }
        }

        return false;
    }
}
