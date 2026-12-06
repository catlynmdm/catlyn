<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;
use Catlyn\Model\DataObject\Concrete;
use Vezo\PimWorkspaceBundle\Query\Filters;
use Vezo\PimWorkspaceBundle\Query\FilterContext;

class MultiselectType extends AbstractFieldType
{
    public function getTypes(): array
    {
        return ['multiselect', 'countrymultiselect', 'languagemultiselect'];
    }

    public function getCapabilities(Data $definition): array
    {
        return ['grid' => true, 'sortable' => false, 'filterable' => true, 'editable' => true];
    }

    public function describe(Data $definition): array
    {
        return ['options' => OptionsHelper::options($definition)];
    }

    public function toGridValue(array $row, Data $definition): mixed
    {
        $raw = $row[$definition->getName()] ?? null;

        // query tables store multiselects as ",a,b,"
        return $raw === null || $raw === '' ? [] : array_values(array_filter(explode(',', $raw), static fn (string $v): bool => $v !== ''));
    }

    public function getFilterWidgets(Data $definition): array
    {
        return ['multiselect'];
    }

    public function buildFilter(FilterContext $ctx, Data $definition, string $widget, array $filter): ?string
    {
        if (($filter['is'] ?? null) === 'empty') {
            return Filters::presence($ctx, $definition->getName(), ['is' => 'no']);
        }

        return Filters::anyInList($ctx, $definition->getName(), Filters::values($filter));
    }

    public function getDetailValue(Concrete $object, Data $definition, ?string $locale): mixed
    {
        return array_values(array_map('strval', (array) ($this->read($object, $definition, $locale) ?? [])));
    }

    public function setDetailValue(Concrete $object, Data $definition, mixed $value, ?string $locale): void
    {
        $values = array_values(array_filter(array_map('strval', (array) $value), static fn (string $v): bool => $v !== ''));
        $this->write($object, $definition, $values ?: null, $locale);
    }
}
