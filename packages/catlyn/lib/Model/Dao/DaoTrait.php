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

namespace Catlyn\Model\Dao;

use Catlyn\Model\AbstractModel;

/**
 * @internal
 */
trait DaoTrait
{
    /**
     * @var \Catlyn\Model\AbstractModel
     */
    protected $model;

    public function setModel(AbstractModel $model): static
    {
        $this->model = $model;

        return $this;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function assignVariablesToModel(array $data): void
    {
        $this->model->setValues($data, true);
    }
}
