<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\QuantityValue\Unit;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;
use Vezo\PimWorkspaceBundle\Query\FilterContext;
use Vezo\PimWorkspaceBundle\Query\Filters;

class QuantityValueType extends AbstractFieldType
{
    /** @var array<string, ?string> unit id => abbreviation */
    private array $units = [];

    public function getTypes(): array
    {
        return ['quantityValue', 'inputQuantityValue'];
    }

    public function describe(Data $definition): array
    {
        return [
            'decimalPrecision' => method_exists($definition, 'getDecimalPrecision') ? $definition->getDecimalPrecision() : null,
            'numeric' => $definition instanceof Data\QuantityValue,
        ];
    }

    public function getQueryColumns(Data $definition): array
    {
        return [$definition->getName() . '__value', $definition->getName() . '__unit'];
    }

    public function toGridValue(array $row, Data $definition): mixed
    {
        $value = $row[$definition->getName() . '__value'] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        $unit = $row[$definition->getName() . '__unit'] ?? null;

        return [
            'value' => is_numeric($value) ? $value + 0 : $value,
            'unit' => $unit ? $this->unit((string) $unit) : null,
        ];
    }

    public function getFilterWidgets(Data $definition): array
    {
        return $definition instanceof Data\QuantityValue ? ['range'] : ['text'];
    }

    public function buildFilter(FilterContext $ctx, Data $definition, string $widget, array $filter): ?string
    {
        $column = $definition->getName() . '__value';

        return $widget === 'text' ? Filters::text($ctx, $column, $filter) : Filters::range($ctx, $column, $filter);
    }

    private function unit(string $id): ?string
    {
        if (!array_key_exists($id, $this->units)) {
            $unit = Unit::getById($id);
            $this->units[$id] = $unit ? ($unit->getAbbreviation() ?: $unit->getLongname()) : null;
        }

        return $this->units[$id];
    }
}
