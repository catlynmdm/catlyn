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

namespace Catlyn\Model\DataObject;

use Exception;
use Catlyn\Model\DataObject;

/**
 * @method \Catlyn\Model\DataObject\Folder\Dao getDao()
 */
class Folder extends DataObject
{
    protected string $type = 'folder';

    public static function create(array $values): Folder
    {
        $object = new static();
        self::checkCreateData($values);
        $object->setValues($values);

        $object->save();

        return $object;
    }

    protected function update(?bool $isUpdate = null, array $params = []): void
    {
        parent::update($isUpdate, $params);
        $this->getDao()->update($isUpdate);
    }

    public function delete(): void
    {
        if ($this->getId() == 1) {
            throw new Exception('root-node cannot be deleted');
        }

        parent::delete();
    }
}
