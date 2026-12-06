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

namespace Catlyn\Model\User;

use Catlyn\Model\User;

/**
 * @method \Catlyn\Model\User\Listing\Dao getDao()
 * @method User[] load()
 */
class Listing extends Listing\AbstractListing
{
    protected string $type = 'user';

    /**
     * Alias for $this->getItems()
     *
     * @return \Catlyn\Model\User[]
     */
    public function getUsers(): array
    {
        return $this->getItems();
    }
}
