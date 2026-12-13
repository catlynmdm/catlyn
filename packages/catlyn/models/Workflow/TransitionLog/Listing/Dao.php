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

namespace Catlyn\Model\Workflow\TransitionLog\Listing;

use Catlyn\Model\Listing\Dao\AbstractDao;
use Catlyn\Model\Workflow\TransitionLog;

/**
 * @internal
 *
 * @property \Catlyn\Model\Workflow\TransitionLog\Listing $model
 */
class Dao extends AbstractDao
{
    public const DB_TABLE_NAME = 'catlyn_workflow_transition_log';

    public function count(): int
    {
        $sql = sprintf('SELECT COUNT(*) AS num FROM `%s`%s', self::DB_TABLE_NAME, $this->getCondition());

        try {
            return (int) $this->db->fetchOne($sql, $this->model->getConditionVariables(), $this->model->getConditionVariableTypes());
        } catch (\Exception $ex) {
            return 0;
        }
    }

    public function getTotalCount(): int
    {
        return $this->count();
    }

    /**
     * @return TransitionLog[]
     */
    public function load(): array
    {
        $sql = sprintf(
            'SELECT * FROM `%s`%s%s%s',
            self::DB_TABLE_NAME,
            $this->getCondition(),
            $this->getOrder(),
            $this->getOffsetLimit()
        );

        $rows = $this->db->fetchAllAssociative($sql, $this->model->getConditionVariables(), $this->model->getConditionVariableTypes());

        $entries = [];
        foreach ($rows as $row) {
            $entry = new TransitionLog();
            $entry->setId((int) $row['id']);
            $entry->setElementType((string) $row['elementType']);
            $entry->setElementId((int) $row['elementId']);
            $entry->setWorkflowName((string) $row['workflowName']);
            $entry->setTransitionName($row['transitionName'] !== null ? (string) $row['transitionName'] : null);
            $entry->setFromPlace($row['fromPlace'] !== null ? (string) $row['fromPlace'] : null);
            $entry->setToPlace($row['toPlace'] !== null ? (string) $row['toPlace'] : null);
            $entry->setUserId($row['userId'] !== null ? (int) $row['userId'] : null);
            $entry->setAssigneeId($row['assigneeId'] !== null ? (int) $row['assigneeId'] : null);
            $entry->setNote($row['note'] !== null ? (string) $row['note'] : null);
            $entry->setCreatedAt((string) $row['createdAt']);
            $entries[] = $entry;
        }

        $this->model->setData($entries);

        return $entries;
    }
}
