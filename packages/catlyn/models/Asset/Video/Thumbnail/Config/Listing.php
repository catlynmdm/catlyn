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

namespace Catlyn\Model\Asset\Video\Thumbnail\Config;

use Catlyn\Model;
use Catlyn\Model\AbstractModel;
use Catlyn\Model\Listing\CallableFilterListingInterface;
use Catlyn\Model\Listing\CallableOrderListingInterface;
use Catlyn\Model\Listing\Traits\FilterListingTrait;
use Catlyn\Model\Listing\Traits\OrderListingTrait;

/**
 * @method \Catlyn\Model\Asset\Video\Thumbnail\Config\Listing\Dao getDao()
 */
class Listing extends AbstractModel implements CallableFilterListingInterface, CallableOrderListingInterface
{
    use FilterListingTrait;
    use OrderListingTrait;

    /**
     * @internal
     *
     * @var \Catlyn\Model\Asset\Video\Thumbnail\Config[]|null
     */
    protected ?array $thumbnails = null;

    /**
     * @return \Catlyn\Model\Asset\Video\Thumbnail\Config[]
     */
    public function getThumbnails(): array
    {
        if ($this->thumbnails === null) {
            $this->getDao()->loadList();
        }

        return $this->thumbnails;
    }

    /**
     * @param \Catlyn\Model\Asset\Video\Thumbnail\Config[]|null $thumbnails
     *
     * @return $this
     */
    public function setThumbnails(?array $thumbnails): static
    {
        $this->thumbnails = $thumbnails;

        return $this;
    }

    /**
     * Alias of getThumbnails()
     *
     * @return Model\Asset\Video\Thumbnail\Config[]
     */
    public function load(): array
    {
        return $this->getThumbnails();
    }
}
