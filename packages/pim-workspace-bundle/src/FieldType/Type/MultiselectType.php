<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;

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
        return $raw === null || $raw === '' ? [] : array_values(array_filter(explode(',', $raw), 'strlen'));
    }
}
