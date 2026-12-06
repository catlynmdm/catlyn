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

namespace Catlyn\DataObject\ClassBuilder;

use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\DataObject\Objectbrick\Definition;

class ObjectBrickClassBuilder implements ObjectBrickClassBuilderInterface
{
    public function __construct(protected FieldDefinitionDocBlockBuilderInterface $fieldDefinitionDocBlockBuilder)
    {
    }

    public function buildClass(Definition $definition): string
    {
        $extendClass = 'DataObject\\Objectbrick\\Data\\AbstractData';
        if ($definition->getParentClass()) {
            $extendClass = $definition->getParentClass();
            $extendClass = '\\' . ltrim($extendClass, '\\');
        }

        $infoDocBlock = '/**' . "\n";
        $infoDocBlock .= " * Fields Summary:\n";

        foreach ($definition->getFieldDefinitions() as $fieldDefinition) {
            $infoDocBlock .= ' * ' . str_replace("\n", "\n * ", trim($this->fieldDefinitionDocBlockBuilder->buildFieldDefinitionDocBlock($fieldDefinition))) . "\n";
        }

        $infoDocBlock .= ' */';

        $cd = '<?php';
        $cd .= "\n\n";
        $cd .= $infoDocBlock;
        $cd .= "\n\n";
        $cd .= 'namespace Catlyn\\Model\\DataObject\\Objectbrick\\Data;';
        $cd .= "\n\n";

        $useParts = [
            'Catlyn\Model\DataObject',
            'Catlyn\Model\DataObject\Exception\InheritanceParentNotFoundException',
            'Catlyn\Model\DataObject\PreGetValueHookInterface',
        ];

        $cd .= ClassDefinition\Service::buildUseCode($useParts);

        $cd .= "\n";

        $implementsParts = [];
        $implements = ClassDefinition\Service::buildImplementsInterfacesCode($implementsParts, $definition->getImplementsInterfaces());

        $cd .= 'class ' . ucfirst($definition->getKey()) . ' extends ' . $extendClass . $implements . "\n";
        $cd .= '{' . "\n";

        $cd .= ClassDefinition\Service::buildFieldConstantsCode(...$definition->getFieldDefinitions());

        $cd .= 'protected string $type = "' . $definition->getKey() . "\";\n";

        foreach ($definition->getFieldDefinitions() as $key => $def) {
            $cd .= 'protected $' . $key . ";\n";
        }

        $cd .= "\n\n";

        $cd .= '/**' ."\n";
        $cd .= '* ' . ucfirst($definition->getKey()) . ' constructor.' . "\n";
        $cd .= '* @param DataObject\Concrete $object' . "\n";
        $cd .= '*/' . "\n";

        $cd .= 'public function __construct(DataObject\Concrete $object)' . "\n";
        $cd .= '{' . "\n";
        $cd .= "\t" . 'parent::__construct($object);' . "\n";
        $cd .= "\t" .'$this->markFieldDirty("_self");' . "\n";
        $cd .= '}' . "\n";

        $cd .= "\n\n";

        foreach ($definition->getFieldDefinitions() as $def) {
            $cd .= $def->getGetterCodeObjectbrick($definition);

            if ($def instanceof ClassDefinition\Data\Localizedfields) {
                $cd .= $def->getGetterCode($definition);
            }

            $cd .= $def->getSetterCodeObjectbrick($definition);

            if ($def instanceof ClassDefinition\Data\Localizedfields) {
                $cd .= $def->getSetterCode($definition);
            }
        }

        $cd .= "}\n";
        $cd .= "\n";

        return $cd;
    }
}
