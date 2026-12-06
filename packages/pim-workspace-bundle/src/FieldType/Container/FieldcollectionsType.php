<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Container;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\DataObject\Fieldcollection;
use Vezo\PimWorkspaceBundle\Schema\FieldDescriber;

/**
 * Field collections: an ordered list of items of the allowed types. Items keep their
 * original index so values in other languages survive an edit in one language.
 */
class FieldcollectionsType extends AbstractContainerType
{
    public function getTypes(): array
    {
        return ['fieldcollections'];
    }

    public function describeContainer(Data $definition, FieldDescriber $describer, string $prefix): array
    {
        $types = [];
        foreach ($this->allowed($definition) as $key => $collection) {
            $tree = $describer->tree($collection->getLayoutDefinitions(), $prefix . $key . '.');
            $types[] = ['type' => $key, 'title' => $collection->getTitle() ?: $key] + $tree;
        }

        return [
            'types' => $types,
            'maxItems' => $definition instanceof Data\Fieldcollections ? ($definition->getMaxItems() ?: null) : null,
        ];
    }

    public function getDetailValue(Concrete $object, Data $definition, ?string $locale): mixed
    {
        $collection = $this->read($object, $definition, $locale);
        $items = [];
        foreach ($collection instanceof Fieldcollection ? $collection->getItems() : [] as $index => $item) {
            $items[] = [
                'type' => $item->getType(),
                'index' => $index,
                'values' => $this->readValues($object, $item, $this->definitionsFor($definition, $item->getType()), $locale),
            ];
        }

        return ['items' => $items];
    }

    public function setDetailValue(Concrete $object, Data $definition, mixed $value, ?string $locale): void
    {
        $collection = $this->read($object, $definition, $locale);
        $old = $collection instanceof Fieldcollection ? $collection->getItems() : [];
        $allowed = $this->allowed($definition);
        $max = $definition instanceof Data\Fieldcollections ? (int) $definition->getMaxItems() : 0;

        $items = [];
        foreach ($this->items($value) as $submitted) {
            $type = (string) ($submitted['type'] ?? '');
            if (!isset($allowed[$type])) {
                throw new \InvalidArgumentException(sprintf('Type "%s" is not allowed here.', $type));
            }
            $index = $submitted['index'] ?? null;
            $item = is_int($index) && isset($old[$index]) && $old[$index]->getType() === $type ? $old[$index] : null;
            if (!$item) {
                $class = 'Catlyn\\Model\\DataObject\\Fieldcollection\\Data\\' . ucfirst($type);
                $item = new $class();
            }
            $item->setFieldname($definition->getName());
            $item->setObject($object);
            $this->writeValues($object, $item, $this->definitionsFor($definition, $type), $submitted['values'] ?? [], $locale);
            $items[] = $item;
        }
        if ($max && count($items) > $max) {
            throw new \InvalidArgumentException(sprintf('At most %d items are allowed.', $max));
        }

        $this->write($object, $definition, new Fieldcollection($items, $definition->getName()), $locale);
    }

    protected function definitionsFor(Data $definition, ?string $type): array
    {
        $collection = $type ? Fieldcollection\Definition::getByKey($type) : null;

        return $collection ? FieldDescriber::definitions($collection->getLayoutDefinitions()) : [];
    }

    /** @return array<string, Fieldcollection\Definition> */
    private function allowed(Data $definition): array
    {
        $keys = $definition instanceof Data\Fieldcollections ? $definition->getAllowedTypes() : [];
        if (!$keys) {
            $keys = array_map(static fn ($d) => $d->getKey(), (new Fieldcollection\Definition\Listing())->load());
        }
        $out = [];
        foreach ($keys as $key) {
            if ($collection = Fieldcollection\Definition::getByKey($key)) {
                $out[$key] = $collection;
            }
        }

        return $out;
    }
}
