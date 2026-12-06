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

namespace Catlyn\Model\User\Permission\Definition;

use Exception;
use Catlyn\Db\Helper;
use Catlyn\Logger;
use Catlyn\Model;

/**
 * @internal
 *
 * @property \Catlyn\Model\User\Permission\Definition $model
 */
class Dao extends Model\Dao\AbstractDao
{
    public function save(): void
    {
        try {
            Helper::upsert($this->db, 'users_permission_definitions', [
                'key' => $this->model->getKey(),
                'category' => $this->model->getCategory() ? $this->model->getCategory() : '',
            ], $this->getPrimaryKey('users_permission_definitions'));
        } catch (Exception $e) {
            Logger::warn((string) $e);
        }
    }
}
