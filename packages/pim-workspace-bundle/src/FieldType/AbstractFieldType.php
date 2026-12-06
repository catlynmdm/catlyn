<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\Query\FilterContext;

abstract class AbstractFieldType implements FieldTypeInterface
{
    public function describe(Data $definition): array
    {
        return [];
    }

    public function getCapabilities(Data $definition): array
    {
        return ['grid' => true, 'sortable' => true, 'filterable' => (bool) $this->getFilterWidgets($definition), 'editable' => true];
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

    public function getFilterWidgets(Data $definition): array
    {
        return [];
    }

    public function buildFilter(FilterContext $ctx, Data $definition, string $widget, array $filter): ?string
    {
        return null;
    }

    public function getSearchColumns(Data $definition): array
    {
        return [];
    }
}
