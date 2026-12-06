<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;
use Vezo\PimWorkspaceBundle\Query\Filters;
use Vezo\PimWorkspaceBundle\Query\FilterContext;
use Vezo\PimWorkspaceBundle\FieldType\ReferenceMap;

class ImageType extends AbstractFieldType
{
    public function getTypes(): array
    {
        return ['image'];
    }

    public function getCapabilities(Data $definition): array
    {
        return ['grid' => true, 'sortable' => false, 'filterable' => true, 'editable' => true];
    }

    public function toGridValue(array $row, Data $definition): mixed
    {
        $id = $row[$definition->getName()] ?? null;

        return $id ? (int) $id : null;
    }

    public function getReferences(mixed $value, Data $definition): array
    {
        return $value ? ['asset' => [$value]] : [];
    }

    public function resolveReferences(mixed $value, Data $definition, ReferenceMap $references): mixed
    {
        return $value ? $references->asset($value) : null;
    }

    public function getFilterWidgets(Data $definition): array
    {
        return ['presence'];
    }

    public function buildFilter(FilterContext $ctx, Data $definition, string $widget, array $filter): ?string
    {
        return Filters::presence($ctx, $definition->getName(), $filter);
    }
}
