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

class FieldDefinitionDocBlockBuilder implements FieldDefinitionDocBlockBuilderInterface
{
    public function buildFieldDefinitionDocBlock(ClassDefinition\Data $fieldDefinition, int $level = 1): string
    {
        $text = str_pad('', $level, '-').' '.ClassDefinition\Service::escapeDocComment($fieldDefinition->getName()).' ['.ClassDefinition\Service::escapeDocComment($fieldDefinition->getFieldtype())."]\n";

        if (method_exists($fieldDefinition, 'getFieldDefinitions')) {
            foreach ($fieldDefinition->getFieldDefinitions() as $subDefinition) {
                $text .= $this->buildFieldDefinitionDocBlock($subDefinition, $level + 1);
            }
        }

        return $text;
    }
}
