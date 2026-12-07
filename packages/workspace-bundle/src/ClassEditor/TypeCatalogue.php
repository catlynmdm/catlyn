<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\ClassEditor;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\ClassDefinition\Layout;
use Composer\Autoload\ClassLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Every data and layout type the class editor can place, with the settings a new
 * node of that type starts with. Types come from Catlyn's loader config, so types
 * added by other bundles show up too.
 */
final class TypeCatalogue
{
    /** Layout nodes that hold no children. */
    private const LEAF_LAYOUTS = ['text', 'iframe'];

    /** Data types that hold child fields of their own. */
    private const DATA_CONTAINERS = ['localizedfields', 'block'];

    private const GROUPS = [
        'text' => ['input', 'textarea', 'wysiwyg', 'password', 'email', 'firstname', 'lastname', 'urlSlug', 'encryptedField'],
        'number' => ['numeric', 'numericRange', 'slider', 'quantityValue', 'quantityValueRange', 'inputQuantityValue'],
        'date' => ['date', 'datetime', 'time'],
        'select' => ['select', 'multiselect', 'checkbox', 'booleanSelect', 'country', 'countrymultiselect', 'language', 'languagemultiselect', 'gender', 'user', 'rgbaColor', 'consent'],
        'media' => ['image', 'imageGallery', 'hotspotimage', 'externalImage', 'video', 'link'],
        'relation' => ['manyToOneRelation', 'manyToManyRelation', 'manyToManyObjectRelation', 'advancedManyToManyRelation', 'advancedManyToManyObjectRelation', 'reverseObjectRelation'],
        'structured' => ['localizedfields', 'block', 'fieldcollections', 'objectbricks', 'classificationstore', 'structuredTable', 'table', 'calculatedValue'],
        'geo' => ['geopoint', 'geobounds', 'geopolygon', 'geopolyline'],
    ];

    /** @var array<string, array>|null */
    private ?array $types = null;

    public function __construct(#[Autowire('%catlyn.config%')] private array $config)
    {
    }

    /**
     * @return array<string, array{kind: string, type: string, group: string, container: bool, defaults: array}>
     */
    public function all(): array
    {
        if ($this->types !== null) {
            return $this->types;
        }

        $types = [];
        foreach ($this->classes('layout', Layout::class) as $type => $class) {
            $types[$type] = $this->entry('layout', $type, 'layout', !in_array($type, self::LEAF_LAYOUTS, true), new $class());
        }
        foreach ($this->classes('data', Data::class) as $type => $class) {
            try {
                $node = new $class();
            } catch (\Throwable) {
                continue;
            }
            $types[$type] = $this->entry('data', $type, $this->group($type), in_array($type, self::DATA_CONTAINERS, true), $node);
        }

        return $this->types = $types;
    }

    /**
     * Types Catlyn's loaders resolve: the configured map, plus every class in the
     * configured namespace prefixes (e.g. ...\ClassDefinition\Data\BooleanSelect).
     *
     * @return array<string, class-string>
     */
    private function classes(string $kind, string $base): array
    {
        $config = $this->config['objects']['class_definitions'][$kind] ?? [];
        $out = [];
        foreach ($config['prefixes'] ?? [] as $prefix) {
            $namespace = trim((string) $prefix, '\\') . '\\';
            foreach ($this->directories($namespace) as $dir) {
                foreach (glob($dir . '/*.php') ?: [] as $file) {
                    $class = $namespace . basename($file, '.php');
                    if (class_exists($class) && is_subclass_of($class, $base) && !(new \ReflectionClass($class))->isAbstract()) {
                        $out[lcfirst(basename($file, '.php'))] = $class;
                    }
                }
            }
        }
        foreach ($config['map'] ?? [] as $type => $class) {
            $class = ltrim((string) $class, '\\');
            if (class_exists($class) && is_subclass_of($class, $base)) {
                $out[(string) $type] = $class;
            }
        }
        ksort($out);

        return $out;
    }

    /** @return list<string> */
    private function directories(string $namespace): array
    {
        $dirs = [];
        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $prefix => $paths) {
                if (str_starts_with($namespace, $prefix)) {
                    $rest = str_replace('\\', '/', substr($namespace, strlen($prefix)));
                    foreach ($paths as $path) {
                        if (is_dir($path . '/' . $rest)) {
                            $dirs[] = rtrim($path . '/' . $rest, '/');
                        }
                    }
                }
            }
        }

        return array_values(array_unique($dirs));
    }

    public function get(string $type): ?array
    {
        return $this->all()[$type] ?? null;
    }

    private function entry(string $kind, string $type, string $group, bool $container, Data|Layout $node): array
    {
        $defaults = json_decode(json_encode($node, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        unset($defaults['children'], $defaults['childs']);

        return ['kind' => $kind, 'type' => $type, 'group' => $group, 'container' => $container, 'defaults' => $defaults];
    }

    private function group(string $type): string
    {
        foreach (self::GROUPS as $group => $members) {
            if (in_array($type, $members, true)) {
                return $group;
            }
        }

        return 'other';
    }
}
