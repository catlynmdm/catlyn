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

namespace Catlyn\Bundle\SeoBundle\Model\Redirect;

use Catlyn\Bundle\SeoBundle\Model\Redirect;
use Catlyn\Model;

/**
 * @method \Catlyn\Bundle\SeoBundle\Model\Redirect\Listing\Dao getDao()
 * @method Redirect[] load()
 * @method Redirect|false current()
 * @method int getTotalCount()
 */
class Listing extends Model\Listing\AbstractListing
{
    /**
     * @return Redirect[]
     */
    public function getRedirects(): array
    {
        return $this->getData();
    }

    /**
     * @param Redirect[]|null $redirects
     *
     * @return $this
     */
    public function setRedirects(?array $redirects): static
    {
        return $this->setData($redirects);
    }
}
