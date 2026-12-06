<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;

class DateType extends AbstractFieldType
{
    public function getTypes(): array
    {
        return ['date', 'datetime'];
    }

    public function describe(Data $definition): array
    {
        return ['withTime' => $definition instanceof Data\Datetime];
    }

    /** Sent as an ISO 8601 string; the UI formats it for the user's locale. */
    public function toGridValue(array $row, Data $definition): mixed
    {
        $value = $row[$definition->getName()] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);

        return $ts === false ? null : date(DATE_ATOM, $ts);
    }
}
