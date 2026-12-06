<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;
use Vezo\PimWorkspaceBundle\Query\Filters;
use Vezo\PimWorkspaceBundle\Query\FilterContext;

class TextType extends AbstractFieldType
{
    public function getTypes(): array
    {
        return ['input', 'textarea', 'email', 'firstname', 'lastname'];
    }

    public function describe(Data $definition): array
    {
        return [
            'maxLength' => method_exists($definition, 'getColumnLength') ? $definition->getColumnLength() : null,
            'multiline' => $definition instanceof Data\Textarea,
            'unique' => method_exists($definition, 'getUnique') && $definition->getUnique(),
        ];
    }

    public function getFilterWidgets(Data $definition): array
    {
        return ['text'];
    }

    public function buildFilter(FilterContext $ctx, Data $definition, string $widget, array $filter): ?string
    {
        return Filters::text($ctx, $definition->getName(), $filter);
    }

    public function getSearchColumns(Data $definition): array
    {
        return [$definition->getName()];
    }
}
