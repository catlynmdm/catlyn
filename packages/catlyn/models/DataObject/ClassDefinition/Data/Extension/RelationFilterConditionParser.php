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

namespace Catlyn\Model\DataObject\ClassDefinition\Data\Extension;

use Catlyn\Db\Helper;

/**
 * Trait RelationFilterConditionParser
 *
 * @package Catlyn\Model\DataObject\ClassDefinition\Data\Extension
 */
trait RelationFilterConditionParser
{
    /**
     * Parses filter value of a relation field and creates the filter condition
     */
    public function getRelationFilterCondition(?string $value, string $operator, string $name): string
    {
        $db = \Catlyn\Db::get();
        $result = \Catlyn\Db\Helper::quoteIdentifier($db, $name) . ' IS NULL';
        if ($value === null || $value === 'null') {
            return $result;
        }
        if ($operator === '=') {
            return \Catlyn\Db\Helper::quoteIdentifier($db, $name) . ' = ' . $db->quote($value);
        }
        $values = explode(',', $value);
        $fieldConditions = array_map(function ($value) use ($name, $db) {
            $quotedValue = $db->quote('%,' . Helper::escapeLike($value) . ',%');

            return \Catlyn\Db\Helper::quoteIdentifier($db, $name) . ' LIKE ' . $quotedValue . ' ';
        }, array_filter($values));
        if (!empty($fieldConditions)) {
            $result = '(' . implode(' AND ', $fieldConditions) . ')';
        }

        return $result;
    }
}
