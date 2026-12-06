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

namespace Catlyn\Model\DataObject\SelectOptions\Config\Listing;

use Catlyn\Model\DataObject\SelectOptions\Config;

/**
 * @internal
 *
 * @property \Catlyn\Model\DataObject\SelectOptions\Config\Listing $model
 */
class Dao extends Config\Dao
{
    public function loadList(): array
    {
        $configs = [];
        foreach ($this->loadIdListByReadTargets() as $id) {
            $configs[] = Config::getById($id);
        }

        $this->model->setSelectOptions($configs);

        return $configs;
    }

    public function getTotalCount(): int
    {
        return count($this->loadList());
    }
}
