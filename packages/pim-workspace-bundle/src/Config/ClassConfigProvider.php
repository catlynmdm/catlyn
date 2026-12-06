<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Config;

/**
 * Stored configuration merged over a default derived from the class schema.
 * Columns that point at fields which no longer exist are dropped, so a class
 * change never breaks the grid.
 */
class ClassConfigProvider
{
    public function __construct(
        private ClassConfigRepository $repository,
        private DefaultConfigFactory $defaults,
        private int $defaultPageSize,
    ) {
    }

    public function get(array $schema): array
    {
        $stored = $this->repository->find($schema['class']['id']);
        $config = $stored ? array_replace_recursive($this->defaults->create($schema), $stored) : $this->defaults->create($schema);

        // lists are replaced, not merged
        if ($stored) {
            foreach (['columns', 'groups'] as $key) {
                if (isset($stored['grid'][$key])) {
                    $config['grid'][$key] = $stored['grid'][$key];
                }
            }
        }

        $known = $schema['fields'] + $schema['systemFields'];
        $config['grid']['columns'] = array_values(array_filter(
            $config['grid']['columns'],
            static fn (array $c) => isset($known[$c['field']])
        ));
        $config['grid']['pageSize'] ??= $this->defaultPageSize;
        $config['isDefault'] = $stored === null;

        return $config;
    }
}
