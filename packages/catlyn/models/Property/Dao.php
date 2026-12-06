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

namespace Catlyn\Model\Property;

use Catlyn\Db\Helper;
use Catlyn\Model;

/**
 * @internal
 *
 * @property \Catlyn\Model\Property $model
 */
class Dao extends Model\Dao\AbstractDao
{
    /**
     * Save object to database
     */
    public function save(): void
    {
        $data = $this->model->getData();

        if ($this->model->getType() == 'object' || $this->model->getType() == 'asset' || $this->model->getType() == 'document') {
            if ($data instanceof Model\Element\ElementInterface) {
                $data = $data->getId();
            } else {
                $data = null;
            }
        }

        if (is_array($data) || is_object($data)) {
            $data = \Catlyn\Tool\Serialize::serialize($data);
        }

        $cpath = $this->model->getCpath();
        if (empty($cpath)) {
            $element = Model\Element\Service::getElementById($this->model->getCtype(), $this->model->getCid());
            if ($element instanceof Model\Element\ElementInterface) {
                $cpath = $element->getRealFullPath();
            }
        }

        $saveData = [
            'cid' => $this->model->getCid(),
            'ctype' => $this->model->getCtype(),
            'cpath' => $this->model->getCpath(),
            'name' => $this->model->getName(),
            'type' => $this->model->getType(),
            'inheritable' => (int)$this->model->getInheritable(),
            'data' => $data,
        ];

        Helper::upsert($this->db, 'properties', $saveData, $this->getPrimaryKey('properties'));
    }
}
