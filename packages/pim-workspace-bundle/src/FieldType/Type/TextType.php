<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;

class TextType extends AbstractFieldType
{
    public function getTypes(): array
    {
        return ['input', 'textarea', 'email', 'firstname', 'lastname'];
    }

    public function describe(Data $definition): array
    {
        return [
            'maxLength' => method_exists($definition, 'getColumnLength') ? $definition->getColumnLength() : null,
            'multiline' => $definition instanceof Data\Textarea,
            'unique' => method_exists($definition, 'getUnique') && $definition->getUnique(),
        ];
    }
}
