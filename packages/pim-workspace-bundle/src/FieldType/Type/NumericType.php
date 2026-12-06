<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;

class NumericType extends AbstractFieldType
{
    public function getTypes(): array
    {
        return ['numeric', 'slider'];
    }

    public function describe(Data $definition): array
    {
        $get = fn (string $m) => method_exists($definition, $m) ? $definition->$m() : null;

        return [
            'integer' => (bool) $get('getInteger'),
            'decimalPrecision' => $get('getDecimalPrecision'),
            'min' => $get('getMinValue'),
            'max' => $get('getMaxValue'),
            'unsigned' => (bool) $get('getUnsigned'),
        ];
    }

    public function toGridValue(array $row, Data $definition): mixed
    {
        $value = $row[$definition->getName()] ?? null;

        return $value === null ? null : $value + 0;
    }
}
