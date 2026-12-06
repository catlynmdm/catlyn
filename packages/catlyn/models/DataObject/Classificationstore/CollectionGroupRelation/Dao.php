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

namespace Catlyn\Model\DataObject\Classificationstore\CollectionGroupRelation;

use Exception;
use Catlyn\Db\Helper;
use Catlyn\Model;
use Catlyn\Model\DataObject\Classificationstore;
use Catlyn\Model\Exception\NotFoundException;
use Catlyn\Tool\Serialize;

/**
 * @internal
 *
 * @property Classificationstore\CollectionGroupRelation $model
 */
class Dao extends Model\Dao\AbstractDao
{
    public const TABLE_NAME_RELATIONS = 'classificationstore_collectionrelations';

    /**
     *
     * @throws NotFoundException
     */
    public function getById(int $colId, int $groupId): void
    {
        $this->model->setColId($colId);
        $this->model->setGroupId($groupId);

        $data = $this->db->fetchAssociative(
            sprintf(
                'SELECT * FROM %1$s LEFT JOIN `%2$s` ON `%1$s`.`colId` = `%2$s`.`id` WHERE `%1$s`.`colId` = ? AND `%1$s`.`groupId` = ?',
                self::TABLE_NAME_RELATIONS,
                Classificationstore\GroupConfig\Dao::TABLE_NAME_GROUPS
            ),
            [$this->model->getColId(), $this->model->getGroupId()]
        );

        if ($data) {
            $this->assignVariablesToModel($data);
        } else {
            throw new NotFoundException(sprintf(
                'KeyGroupRelation with colId: %s and groupId: %s does not exist',
                $this->model->getColId(),
                $this->model->getGroupId()
            ));
        }
    }

    /**
     * @throws Exception
     */
    public function save(): void
    {
        $this->update();
    }

    /**
     * Deletes object from database
     */
    public function delete(): void
    {
        $this->db->delete(self::TABLE_NAME_RELATIONS, [
            'colId' => $this->model->getColId(),
            'groupId' => $this->model->getGroupId(),
        ]);
    }

    /**
     * @throws Exception
     */
    public function update(): void
    {
        $type = $this->model->getObjectVars();
        $validTableColumns = $this->getValidTableColumns(self::TABLE_NAME_RELATIONS);
        $data = [];

        foreach ($type as $key => $value) {
            if (in_array($key, $validTableColumns)) {
                if (is_bool($value)) {
                    $value = (int) $value;
                }
                if (is_array($value) || is_object($value)) {
                    $value = Serialize::serialize($value);
                }

                $data[$key] = $value;
            }
        }

        Helper::upsert($this->db, self::TABLE_NAME_RELATIONS, $data, $this->getPrimaryKey(self::TABLE_NAME_RELATIONS));
    }
}
