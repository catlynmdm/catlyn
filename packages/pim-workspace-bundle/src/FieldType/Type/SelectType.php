<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;

class SelectType extends AbstractFieldType
{
    public function getTypes(): array
    {
        return ['select', 'country', 'language', 'gender'];
    }

    public function describe(Data $definition): array
    {
        return ['options' => OptionsHelper::options($definition)];
    }
}
