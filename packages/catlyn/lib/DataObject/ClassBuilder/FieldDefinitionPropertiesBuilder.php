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

class FieldDefinitionPropertiesBuilder implements FieldDefinitionPropertiesBuilderInterface
{
    public function buildProperties(ClassDefinition $classDefinition): string
    {
        $cd = '';

        $cd .= 'protected $classId = "' . $classDefinition->getId(). "\";\n";
        $cd .= 'protected $className = "'.$classDefinition->getName().'"'.";\n";

        foreach ($classDefinition->getFieldDefinitions() as $key => $def) {
            if (!ClassDefinition\Service::isValidIdentifier((string) $key)) {
                throw new \InvalidArgumentException(sprintf('Invalid field name: %s', htmlspecialchars((string) $key)));
            }
            if (!$def instanceof ClassDefinition\Data\ReverseObjectRelation && !$def instanceof ClassDefinition\Data\CalculatedValue
            ) {
                $cd .= 'protected $'.$key.";\n";
            }
        }

        return $cd;
    }
}
