<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;
use Vezo\PimWorkspaceBundle\FieldType\ReferenceMap;
use Vezo\PimWorkspaceBundle\Query\FilterContext;
use Vezo\PimWorkspaceBundle\Query\Filters;

/**
 * Relations as stored in the query views:
 * many-to-one in name__id/name__type, object-only lists as ",12,", mixed lists as ",object|12,".
 */
class RelationType extends AbstractFieldType
{
    private const OBJECT_LISTS = ['manyToManyObjectRelation', 'advancedManyToManyObjectRelation'];
    private const MIXED_LISTS = ['manyToManyRelation', 'advancedManyToManyRelation'];

    public function getTypes(): array
    {
        return ['manyToOneRelation', ...self::OBJECT_LISTS, ...self::MIXED_LISTS];
    }

    public function getCapabilities(Data $definition): array
    {
        return ['grid' => true, 'sortable' => false, 'filterable' => true, 'editable' => false];
    }

    public function describe(Data $definition): array
    {
        return ['multiple' => $definition->getFieldtype() !== 'manyToOneRelation'];
    }

    public function getQueryColumns(Data $definition): array
    {
        $name = $definition->getName();

        return $this->isSingle($definition) ? [$name . '__id', $name . '__type'] : [$name];
    }

    /** @return list<array{type: string, id: int}> */
    public function toGridValue(array $row, Data $definition): mixed
    {
        $name = $definition->getName();
        if ($this->isSingle($definition)) {
            $id = $row[$name . '__id'] ?? null;

            return $id ? [['type' => (string) ($row[$name . '__type'] ?? 'object'), 'id' => (int) $id]] : [];
        }

        $refs = [];
        foreach (array_filter(explode(',', (string) ($row[$name] ?? '')), 'strlen') as $part) {
            [$type, $id] = str_contains($part, '|') ? explode('|', $part, 2) : ['object', $part];
            $refs[] = ['type' => $type, 'id' => (int) $id];
        }

        return $refs;
    }

    public function getReferences(mixed $value, Data $definition): array
    {
        $out = [];
        foreach ((array) $value as $ref) {
            if (in_array($ref['type'], ['object', 'asset'], true)) {
                $out[$ref['type']][] = $ref['id'];
            }
        }

        return $out;
    }

    public function resolveReferences(mixed $value, Data $definition, ReferenceMap $references): mixed
    {
        return array_map(static function (array $ref) use ($references) {
            $data = match ($ref['type']) {
                'object' => $references->object($ref['id']),
                'asset' => $references->asset($ref['id']),
                default => null,
            };

            return $ref + [
                'label' => $data['label'] ?? $data['filename'] ?? ('#' . $ref['id']),
                'path' => $data['path'] ?? null,
            ];
        }, (array) $value);
    }

    public function getFilterWidgets(Data $definition): array
    {
        return ['relation', 'presence'];
    }

    public function buildFilter(FilterContext $ctx, Data $definition, string $widget, array $filter): ?string
    {
        $name = $definition->getName();
        if ($widget === 'presence') {
            return Filters::presence($ctx, $this->isSingle($definition) ? $name . '__id' : $name, $filter);
        }

        $ids = array_map('intval', Filters::values($filter));
        if (!$ids) {
            return null;
        }
        if ($this->isSingle($definition)) {
            return '(' . $ctx->column($name . '__id') . ' IN (' . $ctx->listParam($ids, true) . ') AND '
                . $ctx->column($name . '__type') . " = 'object')";
        }

        return Filters::anyInList($ctx, $name, $ids, in_array($definition->getFieldtype(), self::MIXED_LISTS, true) ? 'object|' : '');
    }

    private function isSingle(Data $definition): bool
    {
        return $definition->getFieldtype() === 'manyToOneRelation';
    }
}
