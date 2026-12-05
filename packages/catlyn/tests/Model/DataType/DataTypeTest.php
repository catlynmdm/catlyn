<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\Tests\Model\DataType;

use Catlyn\Model\DataObject\AbstractObject;
use Catlyn\Model\DataObject\Unittest;
use Catlyn\Tests\Support\Test\DataType\AbstractDataTypeTestCase;
use Catlyn\Tests\Support\Util\TestHelper;

/**
 * @group dataTypeLocal
 */
class DataTypeTest extends AbstractDataTypeTestCase
{
    /**
     * Creates and saves object locally without testing against a comparison object
     */
    protected function createTestObject(array|string $fields = [], ?array &$returnData = []): Unittest
    {
        $object = TestHelper::createEmptyObject('local', true, true);
        if ($fields) {
            if (isset(func_get_args()[1])) {
                $this->fillObject($object, $fields, $returnData);
            } else {
                $this->fillObject($object, $fields);
            }
        }

        $object->save();

        $this->assertNotNull($object);
        $this->assertInstanceOf(Unittest::class, $object);

        $this->testObject = $object;

        return $this->testObject;
    }

    public function refreshObject(): void
    {
        $this->testObject = AbstractObject::getById($this->testObject->getId(), ['force' => true]);
    }
}
