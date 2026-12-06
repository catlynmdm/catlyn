<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Config;

/**
 * A usable configuration for any class, built only from its schema.
 */
class DefaultConfigFactory
{
    private const MAX_DEFAULT_FIELDS = 6;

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
        ];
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
