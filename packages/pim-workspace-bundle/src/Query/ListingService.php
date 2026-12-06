<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Query;

use Catlyn\Model\Asset;
use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\User;
use Catlyn\Tool;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Vezo\PimWorkspaceBundle\FieldType\FieldTypeRegistry;
use Vezo\PimWorkspaceBundle\FieldType\ReferenceMap;

/**
 * Reads one grid page straight from the class query views, selecting only the
 * columns the grid needs. Full objects are never loaded here.
 */
class ListingService
{
    /** system field => column in the object views */
    private const SYSTEM_COLUMNS = [
        '@id' => 'id',
        '@key' => 'key',
        '@path' => 'path',
        '@published' => 'published',
        '@creationDate' => 'creationDate',
        '@modificationDate' => 'modificationDate',
        '@userModification' => 'userModification',
    ];

    public function __construct(
        private Connection $db,
        private FieldTypeRegistry $fieldTypes,
        private string $gridThumbnail,
    ) {
    }

    public function fetch(array $schema, array $config, ListingRequest $request): array
    {
        $class = ClassDefinition::getById($schema['class']['id']);
        $locale = $this->locale($request->locale, $schema);
        $fieldNames = $this->fieldNames($config, $request);

        $qb = $this->db->createQueryBuilder()
            ->from($this->db->quoteIdentifier($this->view($schema, $locale)), 'o')
            ->where('o.type IN (:types)')
            ->setParameter('types', ['object', 'variant'], Connection::PARAM_STR_ARRAY);

        $total = (int) (clone $qb)->select('COUNT(*)')->executeQuery()->fetchOne();

        $select = ['o.id', 'o.`key`', 'o.path', 'o.published', 'o.modificationDate'];
        foreach ($fieldNames as $name) {
            foreach ($this->columnsFor($name, $class) as $column) {
                $select[] = 'o.' . $this->db->quoteIdentifier($column);
            }
        }
        $qb->select(...array_unique($select));

        $this->applySort($qb, $schema, $config, $request, $class);
        $qb->setFirstResult(($request->page - 1) * $request->pageSize)->setMaxResults($request->pageSize);

        $rows = $qb->executeQuery()->fetchAllAssociative();

        return [
            'total' => $total,
            'page' => $request->page,
            'pageSize' => $request->pageSize,
            'locale' => $locale,
            'fields' => $fieldNames,
            'items' => $this->hydrate($rows, $fieldNames, $class),
        ];
    }

    private function fieldNames(array $config, ListingRequest $request): array
    {
        $names = array_map(static fn (array $c) => $c['field'], $config['grid']['columns']);
        foreach (['titleField', 'identifierField'] as $key) {
            if (!empty($config['grid'][$key])) {
                $names[] = $config['grid'][$key];
            }
        }
        if ($request->fields !== null) {
            $names = array_values(array_intersect($names, $request->fields));
        }

        return array_values(array_unique($names));
    }

    private function columnsFor(string $field, ClassDefinition $class): array
    {
        if (isset(self::SYSTEM_COLUMNS[$field])) {
            return [self::SYSTEM_COLUMNS[$field]];
        }
        $definition = $this->definition($class, $field);

        return $definition ? $this->fieldTypes->get($definition)->getQueryColumns($definition) : [];
    }

    private function applySort(QueryBuilder $qb, array $schema, array $config, ListingRequest $request, ClassDefinition $class): void
    {
        $field = $request->sortField ?? $config['grid']['defaultSort']['field'] ?? '@modificationDate';
        $direction = $request->sortField ? $request->sortDirection : ($config['grid']['defaultSort']['direction'] ?? 'desc');
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $info = $schema['systemFields'][$field] ?? $schema['fields'][$field] ?? null;
        if (!$info || empty($info['capabilities']['sortable'])) {
            $field = '@modificationDate';
        }
        $column = $this->columnsFor($field, $class)[0] ?? 'modificationDate';

        $qb->orderBy('o.' . $this->db->quoteIdentifier($column), $direction)->addOrderBy('o.id', $direction);
    }

    private function hydrate(array $rows, array $fieldNames, ClassDefinition $class): array
    {
        $items = [];
        $refs = ['asset' => [], 'object' => []];
        $userIds = [];

        foreach ($rows as $row) {
            $values = [];
            foreach ($fieldNames as $name) {
                if (isset(self::SYSTEM_COLUMNS[$name])) {
                    $values[$name] = $this->systemValue($name, $row[self::SYSTEM_COLUMNS[$name]] ?? null);
                    if ($name === '@userModification' && $values[$name]) {
                        $userIds[] = $values[$name];
                    }
                    continue;
                }
                $definition = $this->definition($class, $name);
                if (!$definition) {
                    continue;
                }
                $type = $this->fieldTypes->get($definition);
                $values[$name] = $type->toGridValue($row, $definition);
                foreach ($type->getReferences($values[$name], $definition) as $kind => $ids) {
                    array_push($refs[$kind], ...$ids);
                }
            }
            $items[] = [
                'id' => (int) $row['id'],
                'key' => $row['key'],
                'path' => $row['path'],
                'published' => (bool) $row['published'],
                'modificationDate' => (int) $row['modificationDate'],
                'values' => $values,
            ];
        }

        $map = new ReferenceMap($this->loadAssets(array_unique($refs['asset'])));
        $users = $this->loadUsers(array_unique($userIds));

        foreach ($items as &$item) {
            foreach ($item['values'] as $name => &$value) {
                if ($name === '@userModification') {
                    $value = $value ? ($users[$value] ?? ['id' => $value, 'name' => '#' . $value]) : null;
                    continue;
                }
                if (isset(self::SYSTEM_COLUMNS[$name])) {
                    continue;
                }
                $definition = $this->definition($class, $name);
                $value = $this->fieldTypes->get($definition)->resolveReferences($value, $definition, $map);
            }
        }

        return $items;
    }

    private function systemValue(string $name, mixed $raw): mixed
    {
        return match ($name) {
            '@id', '@userModification' => $raw === null ? null : (int) $raw,
            '@published' => (bool) $raw,
            '@creationDate', '@modificationDate' => $raw ? date(DATE_ATOM, (int) $raw) : null,
            default => $raw,
        };
    }

    /** @return array<int, array> */
    private function loadAssets(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $listing = new Asset\Listing();
        $listing->setCondition('id IN (' . implode(',', array_map('intval', $ids)) . ')');
        $out = [];
        foreach ($listing->getAssets() as $asset) {
            $out[$asset->getId()] = [
                'id' => $asset->getId(),
                'filename' => $asset->getFilename(),
                'path' => $asset->getRealFullPath(),
                'thumbnail' => $asset instanceof Asset\Image
                    ? $asset->getThumbnail($this->gridThumbnail)->getPath(['deferredAllowed' => true])
                    : null,
            ];
        }

        return $out;
    }

    /** @return array<int, array> */
    private function loadUsers(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $listing = new User\Listing();
        $listing->setCondition('id IN (' . implode(',', array_map('intval', $ids)) . ')');
        $out = [];
        foreach ($listing->getUsers() as $user) {
            $name = trim($user->getFirstname() . ' ' . $user->getLastname()) ?: $user->getName();
            $out[$user->getId()] = ['id' => $user->getId(), 'name' => $name];
        }

        return $out;
    }

    private function definition(ClassDefinition $class, string $field): ?ClassDefinition\Data
    {
        $definition = $class->getFieldDefinition($field);
        if (!$definition) {
            $localized = $class->getFieldDefinition('localizedfields');
            $definition = $localized instanceof ClassDefinition\Data\Localizedfields
                ? $localized->getFieldDefinition($field)
                : null;
        }

        return $definition;
    }

    private function locale(?string $requested, array $schema): string
    {
        $valid = Tool::getValidLanguages();

        return $requested && in_array($requested, $valid, true) ? $requested : ($valid[0] ?? 'en');
    }

    private function view(array $schema, string $locale): string
    {
        $id = $schema['class']['id'];

        return $schema['class']['hasLocalizedFields'] ? "object_localized_{$id}_{$locale}" : "object_{$id}";
    }
}
