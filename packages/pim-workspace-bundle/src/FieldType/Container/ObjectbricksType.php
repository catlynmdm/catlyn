<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Container;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\DataObject\Objectbrick;
use Vezo\PimWorkspaceBundle\Schema\FieldDescriber;

/** Object bricks: at most one brick per allowed type, each with its own fields. */
class ObjectbricksType extends AbstractContainerType
{
    public function getTypes(): array
    {
        return ['objectbricks'];
    }

    public function describeContainer(Data $definition, FieldDescriber $describer, string $prefix): array
    {
        $types = [];
        foreach ($this->allowed($definition) as $key => $brick) {
            $tree = $describer->tree($brick->getLayoutDefinitions(), $prefix . $key . '.');
            $types[] = ['type' => $key, 'title' => $brick->getTitle() ?: $key] + $tree;
        }

        return ['types' => $types];
    }

    public function getDetailValue(Concrete $object, Data $definition, ?string $locale): mixed
    {
        $container = $this->read($object, $definition, $locale);
        $items = [];
        foreach (array_keys($this->allowed($definition)) as $key) {
            $brick = $container instanceof Objectbrick ? $container->get($key) : null;
            if ($brick instanceof Objectbrick\Data\AbstractData && !$brick->getDoDelete()) {
                $items[] = ['type' => $key, 'values' => $this->readValues($object, $brick, $this->definitionsFor($definition, $key), $locale)];
            }
        }

        return ['items' => $items];
    }

    /** Listed types are added or updated, missing ones are removed. */
    public function setDetailValue(Concrete $object, Data $definition, mixed $value, ?string $locale): void
    {
        $container = $this->read($object, $definition, $locale);
        if (!$container instanceof Objectbrick) {
            throw new \RuntimeException('Object bricks are not available here.');
        }
        $submitted = [];
        foreach ($this->items($value) as $item) {
            $submitted[(string) ($item['type'] ?? '')] = $item['values'] ?? [];
        }

        foreach (array_keys($this->allowed($definition)) as $key) {
            $brick = $container->get($key);
            if (array_key_exists($key, $submitted)) {
                if (!$brick instanceof Objectbrick\Data\AbstractData) {
                    $class = 'Catlyn\\Model\\DataObject\\Objectbrick\\Data\\' . ucfirst($key);
                    $brick = new $class($object);
                    $brick->setFieldname($definition->getName());
                    $container->set($key, $brick);
                }
                $brick->setDoDelete(false);
                $this->writeValues($object, $brick, $this->definitionsFor($definition, $key), $submitted[$key], $locale);
            } elseif ($brick instanceof Objectbrick\Data\AbstractData) {
                $brick->setDoDelete(true);
            }
        }
        $this->write($object, $definition, $container, $locale);
    }

    protected function definitionsFor(Data $definition, ?string $type): array
    {
        $brick = $type ? Objectbrick\Definition::getByKey($type) : null;

        return $brick ? FieldDescriber::definitions($brick->getLayoutDefinitions()) : [];
    }

    /** @return array<string, Objectbrick\Definition> */
    private function allowed(Data $definition): array
    {
        $out = [];
        foreach ($definition instanceof Data\Objectbricks ? $definition->getAllowedTypes() : [] as $key) {
            if ($brick = Objectbrick\Definition::getByKey($key)) {
                $out[$key] = $brick;
            }
        }

        return $out;
    }
}
