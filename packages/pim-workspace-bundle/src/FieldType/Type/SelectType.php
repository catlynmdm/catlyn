<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;
use Vezo\PimWorkspaceBundle\Query\Filters;
use Vezo\PimWorkspaceBundle\Query\FilterContext;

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

    public function getFilterWidgets(Data $definition): array
    {
        return ['multiselect', 'select'];
    }

    public function buildFilter(FilterContext $ctx, Data $definition, string $widget, array $filter): ?string
    {
        if (($filter['is'] ?? null) === 'empty') {
            return Filters::presence($ctx, $definition->getName(), ['is' => 'no']);
        }

        return Filters::in($ctx, $definition->getName(), $filter);
    }
}
