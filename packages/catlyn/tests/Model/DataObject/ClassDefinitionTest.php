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

namespace Catlyn\Tests\Model\DataObject;

use Exception;
use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Tests\Support\Test\ModelTestCase;

/**
 * Class ObjectTest
 *
 * @package Catlyn\Tests\Model\DataObject
 *
 * @group model.dataobject.object
 */
class ClassDefinitionTest extends ModelTestCase
{
    private function testSetterCode(string $fieldName, string $expectedSetterCode, bool $localizedField = false): void
    {
        $class = ClassDefinition::getByName('unittest');
        if ($localizedField) {
            $fd = $class->getFieldDefinition('localizedfields')->getFieldDefinition($fieldName);
        } else {
            $fd = $class->getFieldDefinition($fieldName);
        }
        $setterCode = $fd->getSetterCode($class);
        $this->assertEquals($expectedSetterCode, $setterCode);
    }

    /**
     * Verifies that the class definition gets renamed properly
     */
    public function testRename(): void
    {
        $class = ClassDefinition::getByName('unittest');
        $class->rename('unittest_renamed');

        $renamedClass = ClassDefinition::getByName('unittest_renamed');
        $renamedClass->rename('unittest');
    }

    /**
     * Verifies that the setter code gets created properly
     */
    public function testInputSetterCode(): void
    {
        $expectedSetterCode =
            '/**
* Set input - input
* @param string|null $input
* @return $this
*/
public function setInput(?string $input): static
{
	$this->markFieldDirty("input", true);

	$this->input = $input;

	return $this;
}

';
        $this->testSetterCode('input', $expectedSetterCode);
    }

    /**
     * Verifies that the setter code gets created properly
     */
    public function testFieldCollectionSetterCode(): void
    {
        $expectedSetterCode =
            '/**
* Set fieldcollection - fieldcollection
* @param \Catlyn\Model\DataObject\Fieldcollection|null $fieldcollection
* @return $this
*/
public function setFieldcollection(?\Catlyn\Model\DataObject\Fieldcollection $fieldcollection): static
{
	/** @var \Catlyn\Model\DataObject\ClassDefinition\Data\Fieldcollections $fd */
	$fd = $this->getClass()->getFieldDefinition("fieldcollection");
	$this->fieldcollection = $fd->preSetData($this, $fieldcollection);
	return $this;
}

';
        $this->testSetterCode('fieldcollection', $expectedSetterCode);
    }

    /**
     * Verifies that the setter code gets created properly
     */
    public function testBricksSetterCode(): void
    {
        $expectedSetterCode =
            '/**
* Set mybricks - mybricks
* @param \Catlyn\Model\DataObject\Objectbrick|null $mybricks
* @return $this
*/
public function setMybricks(?\Catlyn\Model\DataObject\Objectbrick $mybricks): static
{
	/** @var \Catlyn\Model\DataObject\ClassDefinition\Data\Objectbricks $fd */
	$fd = $this->getClass()->getFieldDefinition("mybricks");
	$this->mybricks = $fd->preSetData($this, $mybricks);
	return $this;
}

';
        $this->testSetterCode('mybricks', $expectedSetterCode);
    }

    /**
     * Verifies that the setter code gets created properly
     */
    public function testQuantityValueSetterCode(): void
    {
        $expectedSetterCode =
            '/**
* Set quantityValue - quantityValue
* @param \Catlyn\Model\DataObject\Data\QuantityValue|null $quantityValue
* @return $this
*/
public function setQuantityValue(?\Catlyn\Model\DataObject\Data\QuantityValue $quantityValue): static
{
	$this->markFieldDirty("quantityValue", true);

	$this->quantityValue = $quantityValue;

	return $this;
}

';
        $this->testSetterCode('quantityValue', $expectedSetterCode);
    }

    /**
     * Verifies that the setter code gets created properly
     */
    public function testLocalizedFieldSetterCode(): void
    {
        $expectedSetterCode =
            '/**
* Set linput - linput
* @param string|null $linput
* @return $this
*/
public function setLinput(?string $linput): static
{
	$this->markFieldDirty("linput", true);

	$this->linput = $linput;

	return $this;
}

';
        $this->testSetterCode('linput', $expectedSetterCode, true);
    }

    /**
     * Class IDs and names end up in table and class names: the whole value must match.
     */
    public function testSaveRejectsInvalidIdOrName(): void
    {
        $invalidIds = ['abc def', "abc\n", 'abc-def', 'abc`', 'abc.def', '_abc'];
        foreach ($invalidIds as $id) {
            $class = new ClassDefinition();
            $class->setName('SecurityInvalidId');
            $class->setId($id);

            $this->assertSaveFails($class, 'Invalid ID', var_export($id, true));
        }

        $invalidNames = ['Valid Name', "Name\n", 'Name-x', '1Name', 'Name`'];
        foreach ($invalidNames as $name) {
            $class = new ClassDefinition();
            $class->setName($name);
            $class->setId('secinvalid');

            $this->assertSaveFails($class, 'Invalid name', var_export($name, true));
        }

        $this->assertNull(ClassDefinition::getById('secinvalid'));
    }

    public function testSaveRejectsInvalidCompositeIndex(): void
    {
        $invalidIndices = [
            ['index_key' => 'my index', 'index_type' => 'query', 'index_columns' => ['slider']],
            ['index_key' => "idx\n", 'index_type' => 'query', 'index_columns' => ['slider']],
            ['index_key' => 'idx', 'index_type' => 'query', 'index_columns' => ['slider`']],
            ['index_key' => 'idx', 'index_type' => 'query', 'index_columns' => ['slider, number']],
            ['index_key' => 'idx', 'index_type' => 'store', 'index_columns' => ['slider)']],
            ['index_key' => 'idx', 'index_type' => 'query', 'index_columns' => []],
        ];

        foreach ($invalidIndices as $index) {
            $class = ClassDefinition::getByName('unittest');
            $original = $class->getCompositeIndices();
            $class->setCompositeIndices([$index]);

            try {
                $this->assertSaveFails($class, 'composite index', (string) json_encode($index));
            } finally {
                $class->setCompositeIndices($original);
            }
        }
    }

    private function assertSaveFails(ClassDefinition $class, string $expectedMessage, string $context): void
    {
        try {
            $class->save(false);
        } catch (Exception $e) {
            $this->assertStringContainsStringIgnoringCase($expectedMessage, $e->getMessage(), $context);

            return;
        }

        $this->fail('Saving should have failed for ' . $context);
    }
}
