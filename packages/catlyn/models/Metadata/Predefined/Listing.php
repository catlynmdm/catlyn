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

namespace Catlyn\Model\Metadata\Predefined;

use Exception;
use Catlyn\Model\AbstractModel;
use Catlyn\Model\Listing\CallableFilterListingInterface;
use Catlyn\Model\Listing\CallableOrderListingInterface;
use Catlyn\Model\Listing\Traits\FilterListingTrait;
use Catlyn\Model\Listing\Traits\OrderListingTrait;

/**
 * @internal
 *
 * @method \Catlyn\Model\Metadata\Predefined\Listing\Dao getDao()
 * @method int getTotalCount()
 */
class Listing extends AbstractModel implements CallableFilterListingInterface, CallableOrderListingInterface
{
    use FilterListingTrait;
    use OrderListingTrait;

    /**
     * @var \Catlyn\Model\Metadata\Predefined[]|null
     */
    protected ?array $definitions = null;

    /**
     * @return \Catlyn\Model\Metadata\Predefined[]
     */
    public function getDefinitions(): array
    {
        if ($this->definitions === null) {
            $this->getDao()->loadList();
        }

        return $this->definitions;
    }

    /**
     * @param \Catlyn\Model\Metadata\Predefined[]|null $definitions
     *
     * @return $this
     */
    public function setDefinitions(?array $definitions): static
    {
        $this->definitions = $definitions;

        return $this;
    }

    /**
     *
     * @return \Catlyn\Model\Metadata\Predefined[]|null
     *
     * @throws Exception
     */
    public static function getByTargetType(string $type, array|string|null $subTypes = null): ?array
    {
        if ($type !== 'asset') {
            throw new Exception('other types than assets are currently not supported');
        }

        $list = new self();

        if ($subTypes && !is_array($subTypes)) {
            $subTypes = [$subTypes];
        }

        if (is_array($subTypes)) {
            return array_filter($list->load(), function ($item) use ($subTypes) {
                if (empty($item->getTargetSubtype())) {
                    return true;
                }

                if (in_array($item->getTargetSubtype(), $subTypes)) {
                    return true;
                }

                return false;
            });
        }

        return $list->load();
    }

    public static function getByKeyAndLanguage(string $key, ?string $language, ?string $targetSubtype = null): ?\Catlyn\Model\Metadata\Predefined
    {
        $list = new self();

        foreach ($list->load() as $item) {
            if ($item->getName() != $key) {
                continue;
            }

            if ($language && $language != $item->getLanguage()) {
                continue;
            }

            if ($targetSubtype && $targetSubtype != $item->getTargetSubtype()) {
                continue;
            }

            return $item;
        }

        return null;
    }

    /**
     * @return \Catlyn\Model\Metadata\Predefined[]
     */
    public function load(): array
    {
        return $this->getDefinitions();
    }
}
