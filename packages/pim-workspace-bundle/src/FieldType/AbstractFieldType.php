<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType;

use Catlyn\Model\DataObject\ClassDefinition\Data;

abstract class AbstractFieldType implements FieldTypeInterface
{
    public function describe(Data $definition): array
    {
        return [];
    }

    public function getCapabilities(Data $definition): array
    {
        return ['grid' => true, 'sortable' => true, 'filterable' => true, 'editable' => true];
    }

    public function getQueryColumns(Data $definition): array
    {
        return [$definition->getName()];
    }

    public function toGridValue(array $row, Data $definition): mixed
    {
        return $row[$definition->getName()] ?? null;
    }

    public function getReferences(mixed $value, Data $definition): array
    {
        return [];
    }

    public function resolveReferences(mixed $value, Data $definition, ReferenceMap $references): mixed
    {
        return $value;
    }
}
