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

namespace Catlyn\Model\Workflow\TransitionLog;

use Catlyn\Db\Helper;
use Catlyn\Model\Dao\AbstractDao;
use Catlyn\Model\Workflow\TransitionLog;

/**
 * @internal
 *
 * @property TransitionLog $model
 */
class Dao extends AbstractDao
{
    public const DB_TABLE_NAME = 'catlyn_workflow_transition_log';

    public function save(): void
    {
        if (!$this->model->getCreatedAt()) {
            $this->model->setCreatedAt(date('Y-m-d H:i:s'));
        }

        $data = [
            'elementType' => $this->model->getElementType(),
            'elementId' => $this->model->getElementId(),
            'workflowName' => $this->model->getWorkflowName(),
            'transitionName' => $this->model->getTransitionName(),
            'fromPlace' => $this->model->getFromPlace(),
            'toPlace' => $this->model->getToPlace(),
            'userId' => $this->model->getUserId(),
            'assigneeId' => $this->model->getAssigneeId(),
            'note' => $this->model->getNote(),
            'createdAt' => $this->model->getCreatedAt(),
        ];

        if ($this->model->getId()) {
            $data['id'] = $this->model->getId();
        }

        Helper::upsert($this->db, self::DB_TABLE_NAME, $data, $this->getPrimaryKey(self::DB_TABLE_NAME));

        if (!$this->model->getId()) {
            $this->model->setId((int) $this->db->lastInsertId());
        }
    }
}
