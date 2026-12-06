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

namespace Catlyn\Model\DataObject\ClassDefinition\Data\Relations;

use Catlyn\Db;
use Catlyn\Model\DataObject;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\DataObject\Fieldcollection\Data\AbstractData;
use Catlyn\Model\DataObject\Localizedfield;
use Catlyn\Model\Element;
use Catlyn\Model\Element\DirtyIndicatorInterface;
use function is_array;

trait ManyToManyRelationTrait
{
    /**
     * Unless forceSave is set to true, this method will check if the field is dirty and skip the save if not
     */
    protected function skipSaveCheck(
        Localizedfield|AbstractData|\Catlyn\Model\DataObject\Objectbrick\Data\AbstractData|Concrete $object,
        array $params = []): bool
    {
        $forceSave = $params['forceSave'] ?? false;

        if (
            $forceSave === false &&
            !DataObject::isDirtyDetectionDisabled() &&
            $object instanceof DirtyIndicatorInterface
        ) {
            if ($object instanceof DataObject\Localizedfield) {
                if ($object->getObject() instanceof DirtyIndicatorInterface && !$object->hasDirtyFields()) {
                    return true;
                }
            } elseif ($this->supportsDirtyDetection() && !$object->isFieldDirty($this->getName())) {
                return true;
            }
        }

        return false;
    }

    public function save(Localizedfield|AbstractData|\Catlyn\Model\DataObject\Objectbrick\Data\AbstractData|Concrete $object, array $params = []): void
    {
        if ($this->skipSaveCheck($object, $params)) {
            return;
        }

        parent::save($object, $params);
    }

    protected function filterUnpublishedElements(mixed $data): array
    {
        if (!is_array($data)) {
            return [];
        }

        if (DataObject::doHideUnpublished()) {
            $publishedList = [];
            foreach ($data as $listElement) {
                if (Element\Service::isPublished($listElement)) {
                    $publishedList[] = $listElement;
                }
            }

            return $publishedList;
        }

        return $data;
    }

    /**
     * Filter by relation feature
     *
     *
     */
    public function getFilterConditionExt(mixed $value, string $operator, array $params = []): string
    {
        $prefix = '';
        $name = $params['name'] ?: $this->name;

        if ($params['brickPrefix']) {
            $prefix = $params['brickPrefix'];
            // The brick prefix might be quoted and with a dot suffix, if so, removing the first
            // and second last character to unquote
            $quoteIdentifierSymbol  = substr(Db::get()->quoteSingleIdentifier(''), 0, 1);

            if (
                substr($prefix, 0, 1) === $quoteIdentifierSymbol &&
                substr($prefix, -2, 1) === $quoteIdentifierSymbol &&
                substr($prefix, -1) === '.'
            ) {
                // Case: `db`.
                $prefix = substr($prefix, 1, -2) . '.';
            } elseif (
                substr($prefix, 0, 1) === $quoteIdentifierSymbol &&
                substr($prefix, -1) === $quoteIdentifierSymbol
            ) {
                // Case: `db`
                $prefix = substr($prefix, 1, -1);
            }
        }

        return $this->getRelationFilterCondition($value, $operator, $prefix . $name);
    }
}
