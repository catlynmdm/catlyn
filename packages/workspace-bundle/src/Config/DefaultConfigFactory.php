<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Config;

/**
 * A usable configuration for any class, built only from its schema.
 */
class DefaultConfigFactory
{
    private const MAX_DEFAULT_FIELDS = 6;
    private const MAX_VISIBLE_FILTERS = 4;

    public function create(array $schema): array
    {
        $fields = array_filter(
            $schema['fields'],
            static fn (array $f) => $f['capabilities']['grid'] && !$f['invisible']
        );

        $image = $this->first($fields, static fn ($f) => $f['type'] === 'image');
        $title = $this->first($fields, static fn ($f) => $f['type'] === 'input' && $f['localized'])
            ?? $this->first($fields, static fn ($f) => $f['type'] === 'input');
        $identifier = $this->first($fields, static fn ($f) => $f['type'] === 'input' && !empty($f['config']['unique']))
            ?? $this->first($fields, static fn ($f) => $f['type'] === 'input' && !$f['localized'] && $f['mandatory'] && $f['name'] !== $title);

        $columns = [];
        $groups = [['id' => 'main', 'label' => $schema['class']['title']]];

        if ($image) {
            $columns[] = ['field' => $image, 'group' => 'main', 'width' => 64, 'renderer' => 'thumbnail'];
        }
        if ($identifier) {
            $columns[] = ['field' => $identifier, 'group' => 'main', 'width' => 160, 'renderer' => 'mono'];
        }
        $columns[] = ['field' => $title ?? '@key', 'group' => 'main', 'width' => 320];

        $used = array_filter([$image, $identifier, $title]);
        $count = 0;
        foreach ($fields as $name => $field) {
            if (in_array($name, $used, true) || in_array($field['type'], ['wysiwyg', 'textarea'], true)) {
                continue;
            }
            if (++$count > self::MAX_DEFAULT_FIELDS) {
                break;
            }
            $columns[] = ['field' => $name, 'group' => 'main'];
        }

        $groups[] = ['id' => 'system', 'label' => 'System'];
        $columns[] = ['field' => '@published', 'group' => 'system', 'width' => 110, 'renderer' => 'badge'];
        $columns[] = ['field' => '@modificationDate', 'group' => 'system', 'width' => 150, 'renderer' => 'relative'];

        return [
            'grid' => [
                'titleField' => $title ?? '@key',
                'identifierField' => $identifier,
                'groups' => $groups,
                'columns' => $columns,
                'defaultSort' => ['field' => '@modificationDate', 'direction' => 'desc'],
            ],
            'filters' => $this->filters($schema, $columns),
            'search' => ['fields' => array_values(array_filter([$identifier, $title, '@key']))],
            'detail' => ['sections' => []],
        ];
    }

    /** Filters for the shown columns that make good facets; text fields go under "More". */
    public function filters(array $schema, array $columns): array
    {
        $all = $schema['fields'] + $schema['systemFields'];
        $facets = ['multiselect', 'select', 'boolean', 'range', 'daterange', 'relation'];
        $filters = [];
        $visible = 0;

        foreach ($columns as $column) {
            $field = $all[$column['field']] ?? null;
            $widget = $field['filterWidgets'][0] ?? null;
            if (!$widget || empty($field['capabilities']['filterable']) || $column['field'] === '@modificationDate') {
                continue;
            }
            $isFacet = in_array($widget, $facets, true);
            $filters[] = [
                'field' => $column['field'],
                'widget' => $widget,
                'more' => !$isFacet || ++$visible > self::MAX_VISIBLE_FILTERS,
            ];
        }
        $filters[] = ['field' => '@modificationDate', 'widget' => 'daterange', 'more' => true];

        return $filters;
    }

    private function first(array $fields, callable $match): ?string
    {
        foreach ($fields as $name => $field) {
            if ($match($field)) {
                return $name;
            }
        }

        return null;
    }
}
