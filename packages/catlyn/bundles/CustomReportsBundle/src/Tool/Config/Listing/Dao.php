<?php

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

namespace Catlyn\Bundle\CustomReportsBundle\Tool\Config\Listing;

use Catlyn\Bundle\CustomReportsBundle\Tool\Config;
use Catlyn\Model;

/**
 * @internal
 *
 * @property \Catlyn\Bundle\CustomReportsBundle\Tool\Config\Listing $model
 */
class Dao extends \Catlyn\Bundle\CustomReportsBundle\Tool\Config\Dao
{
    /**
     * @return Config[]
     */
    public function loadList(): array
    {
        $configs = [];

        $idList = $this->loadIdList();
        foreach ($idList as $name) {
            $configs[] = Config::getByName($name);
        }

        return $configs;
    }

    /**
     *
     * @return Config[]
     */
    public function loadForGivenUser(Model\User $user): array
    {
        $allConfigs = $this->loadList();

        if ($user->isAdmin()) {
            return $allConfigs;
        }

        return array_values(array_filter(
            $allConfigs,
            static fn (Config $config) => $config->isSharedWithUser($user)
        ));
    }

    public function getTotalCount(): int
    {
        return count($this->loadIdList());
    }
}
