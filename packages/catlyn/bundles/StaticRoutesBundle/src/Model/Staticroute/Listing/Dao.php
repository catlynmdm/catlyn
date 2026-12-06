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

namespace Catlyn\Bundle\StaticRoutesBundle\Model\Staticroute\Listing;

use Catlyn\Bundle\StaticRoutesBundle\Model\Staticroute;

/**
 * @internal
 *
 * @property Staticroute\Listing $model
 */
class Dao extends Staticroute\Dao
{
    public function loadList(): array
    {
        $staticRoutes = [];
        foreach ($this->loadIdList() as $id) {
            $staticRoutes[] = Staticroute::getById($id);
        }

        if ($this->model->getFilter()) {
            $staticRoutes = array_filter($staticRoutes, $this->model->getFilter());
        }
        if ($this->model->getOrder()) {
            usort($staticRoutes, $this->model->getOrder());
        }
        $this->model->setRoutes($staticRoutes);

        return $staticRoutes;
    }

    public function getTotalCount(): int
    {
        return count($this->loadList());
    }
}
