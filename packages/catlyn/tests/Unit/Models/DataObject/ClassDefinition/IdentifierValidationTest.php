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

namespace Catlyn\Tests\Unit\Model\DataObject\ClassDefinition;

use Catlyn\DataObject\ClassBuilder\FieldDefinitionPropertiesBuilder;
use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\ClassDefinition\Layout;
use Catlyn\Model\DataObject\ClassDefinition\Service;
use Catlyn\Model\DataObject\Fieldcollection;
use Catlyn\Tests\Support\Test\TestCase;
use Exception;
use InvalidArgumentException;

/**
 * Names and texts of class definitions are written into generated PHP code, they must not be able to change it.
 *
 * @internal
 */
final class IdentifierValidationTest extends TestCase
{
    private const INJECTED_NAME = 'pwn; public function __construct(){ } private $z';

    private function createClassDefinition(Data ...$fields): ClassDefinition
    {
        $panel = new Layout\Panel();
        $panel->setName('main');
        foreach ($fields as $field) {
            $panel->addChild($field);
        }

        $class = new ClassDefinition();
        $class->setName('IdentifierProbe');
        $class->setLayoutDefinitions($panel);

        return $class;
    }

    private function createInput(string $name, string $title = 'Title'): Data\Input
    {
        $input = new Data\Input();
        $input->setName($name);
        $input->setTitle($title);

        return $input;
    }

    public function testIdentifierPattern(): void
    {
        $this->assertTrue(Service::isValidIdentifier('myField_1'));
        $this->assertTrue(Service::isValidIdentifier('_internal'));
        $this->assertFalse(Service::isValidIdentifier(self::INJECTED_NAME));
        $this->assertFalse(Service::isValidIdentifier("field\n"));
        $this->assertFalse(Service::isValidIdentifier('field`'));
        $this->assertFalse(Service::isValidIdentifier('1field'));
        $this->assertFalse(Service::isValidIdentifier(''));
        $this->assertFalse(Service::isValidIdentifier(null));
    }

    public function testClassNamePattern(): void
    {
        $this->assertTrue(Service::isValidClassName('\\App\\Model\\Product'));
        $this->assertTrue(Service::isValidClassName('App\\Model\\Product'));
        $this->assertFalse(Service::isValidClassName('\\App\\Product, \\App\\Other'));
        $this->assertFalse(Service::isValidClassName('App\\Product {}'));
        $this->assertFalse(Service::isValidClassName("App\\Product\n"));
    }

    public function testValidDefinitionPasses(): void
    {
        $localizedFields = new Data\Localizedfields();
        $localizedFields->setName('localizedfields');
        $localizedFields->addChild($this->createInput('name'));

        $class = $this->createClassDefinition($this->createInput('sku'), $localizedFields);
        $class->validateIdentifiers();

        $this->assertCount(2, $class->getFieldDefinitions());
    }

    public function testInvalidFieldNameIsRejected(): void
    {
        $class = $this->createClassDefinition($this->createInput(self::INJECTED_NAME));

        $this->expectException(Exception::class);
        $class->validateIdentifiers();
    }

    public function testInvalidNestedFieldNameIsRejected(): void
    {
        $localizedFields = new Data\Localizedfields();
        $localizedFields->setName('localizedfields');
        $localizedFields->addChild($this->createInput(self::INJECTED_NAME));

        $class = $this->createClassDefinition($this->createInput('sku'), $localizedFields);

        $this->expectException(Exception::class);
        $class->validateIdentifiers();
    }

    public function testInvalidFieldNameInFieldCollectionIsRejected(): void
    {
        $panel = new Layout\Panel();
        $panel->setName('main');
        $panel->addChild($this->createInput(self::INJECTED_NAME));

        $definition = new Fieldcollection\Definition();
        $definition->setKey('IdentifierProbe');
        $definition->setLayoutDefinitions($panel);

        $this->expectException(Exception::class);
        $definition->validateIdentifiers();
    }

    public function testInvalidClassNameIsRejected(): void
    {
        $class = $this->createClassDefinition($this->createInput('sku'));
        $class->setName('Probe extends \\stdClass {} class Other');

        $this->expectException(Exception::class);
        $class->validateIdentifiers();
    }

    public function testInvalidParentClassIsRejected(): void
    {
        $class = $this->createClassDefinition($this->createInput('sku'));
        $class->setParentClass('\\App\\Base { public function x() {} } class Y extends \\App\\Base');

        $this->expectException(Exception::class);
        $class->validateIdentifiers();
    }

    public function testPropertiesBuilderRejectsInvalidFieldName(): void
    {
        $class = new ClassDefinition();
        $class->setName('IdentifierProbe');
        $class->setFieldDefinitions([self::INJECTED_NAME => $this->createInput(self::INJECTED_NAME)]);

        $this->expectException(InvalidArgumentException::class);
        (new FieldDefinitionPropertiesBuilder())->buildProperties($class);
    }

    public function testEscapeDocCommentRemovesCommentTerminators(): void
    {
        foreach (['*/', '**//', '***///', '/***/', "a */ b\n*/c"] as $text) {
            $this->assertStringNotContainsString('*/', Service::escapeDocComment($text));
        }
        $this->assertSame('Plain title', Service::escapeDocComment('Plain title'));
    }

    public function testTitleCannotAddCodeToGetter(): void
    {
        $class = $this->createClassDefinition();
        $input = $this->createInput('sku', '**// public function injected() {} /**');

        $code = '<?php class IdentifierProbeGenerated {' . $input->getGetterCode($class) . $input->getSetterCode($class) . '}';

        $this->assertSame(['getSku', 'setSku'], $this->getDeclaredFunctions($code));
    }

    /**
     * @return string[]
     */
    private function getDeclaredFunctions(string $code): array
    {
        $functions = [];
        $tokens = token_get_all($code);
        foreach ($tokens as $index => $token) {
            if (is_array($token) && $token[0] === T_FUNCTION) {
                for ($next = $index + 1; isset($tokens[$next]); $next++) {
                    if (is_array($tokens[$next]) && $tokens[$next][0] === T_STRING) {
                        $functions[] = $tokens[$next][1];

                        break;
                    }
                }
            }
        }

        return $functions;
    }
}
