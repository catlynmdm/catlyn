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

namespace Catlyn\Model\Document\Editable;

use Catlyn\Db\Helper;
use Catlyn\Model;

/**
 * @internal
 *
 * @property \Catlyn\Model\Document\Editable\Areablock $model
 */
class Dao extends Model\Dao\AbstractDao
{
    public function save(): void
    {
        $data = $this->model->getDataForResource();

        if (is_array($data) || is_object($data)) {
            $data = \Catlyn\Tool\Serialize::serialize($data);
        }

        $element = [
            'data' => $data,
            'documentId' => $this->model->getDocumentId(),
            'name' => $this->model->getName(),
            'type' => $this->model->getType(),
        ];

        Helper::upsert($this->db, 'documents_editables', $element, $this->getPrimaryKey('documents_editables'));
    }

    public function delete(): void
    {
        $this->db->delete('documents_editables', [
            'documentId' => $this->model->getDocumentId(),
            'name' => $this->model->getName(),
        ]);
    }
}
