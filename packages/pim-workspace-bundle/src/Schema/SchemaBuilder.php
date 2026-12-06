<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Schema;

use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\ClassDefinition\Layout;
use Catlyn\Tool;
use Vezo\PimWorkspaceBundle\FieldType\FieldTypeRegistry;

/**
 * Turns a class definition into the normalised JSON schema the workspace works from.
 * Nothing here knows about a specific class.
 */
class SchemaBuilder
{
    public const SYSTEM_FIELDS = [
        '@id' => ['type' => 'system.id', 'title' => 'ID'],
        '@key' => ['type' => 'system.key', 'title' => 'Key'],
        '@path' => ['type' => 'system.path', 'title' => 'Path'],
        '@published' => ['type' => 'system.published', 'title' => 'Published'],
        '@creationDate' => ['type' => 'system.datetime', 'title' => 'Created'],
        '@modificationDate' => ['type' => 'system.datetime', 'title' => 'Modified'],
        '@userModification' => ['type' => 'system.user', 'title' => 'Modified by'],
    ];

    public function __construct(private FieldTypeRegistry $fieldTypes)
    {
    }

    public function build(ClassDefinition $class): array
    {
        $fields = [];
        $layout = $class->getLayoutDefinitions();
        $sections = $layout ? $this->walk($layout, $fields, false) : [];

        $system = [];
        foreach (self::SYSTEM_FIELDS as $name => $info) {
            $system[$name] = $info + ['name' => $name, 'system' => true, 'localized' => false,
                'capabilities' => ['grid' => true, 'sortable' => true, 'filterable' => true, 'editable' => false]];
        }

        return [
            'class' => [
                'id' => $class->getId(),
                'name' => $class->getName(),
                'title' => $class->getTitle() ?: $class->getName(),
                'icon' => $class->getIcon() ?: null,
                'modificationDate' => $class->getModificationDate(),
                'hasLocalizedFields' => $this->hasLocalized($fields),
            ],
            'locales' => Tool::getValidLanguages(),
            'fields' => $fields,
            'systemFields' => $system,
            'layout' => $sections,
        ];
    }

    /**
     * Returns the layout children of $node as normalised nodes and collects field definitions into $fields.
     */
    private function walk(Data|Layout $node, array &$fields, bool $localized): array
    {
        $out = [];
        foreach ($node->getChildren() as $child) {
            if ($child instanceof Data\Localizedfields) {
                // localized fields keep their own layout; flatten it into the parent
                array_push($out, ...$this->walk($child, $fields, true));
                continue;
            }
            if ($child instanceof Data) {
                $fields[$child->getName()] = $this->describeField($child, $localized);
                $out[] = ['kind' => 'field', 'field' => $child->getName()];
                continue;
            }
            if ($child instanceof Layout) {
                $out[] = $this->describeLayout($child, $fields, $localized);
            }
        }

        return $out;
    }

    private function describeLayout(Layout $layout, array &$fields, bool $localized): array
    {
        $kind = match (true) {
            $layout instanceof Layout\Tabpanel => 'tabpanel',
            $layout instanceof Layout\Accordion => 'accordion',
            $layout instanceof Layout\Fieldset => 'fieldset',
            $layout instanceof Layout\Region => 'region',
            $layout instanceof Layout\Fieldcontainer => 'fieldcontainer',
            $layout instanceof Layout\Text => 'text',
            $layout instanceof Layout\Panel => 'panel',
            default => 'container',
        };

        $node = [
            'kind' => $kind,
            'name' => $layout->getName(),
            'title' => $layout->getTitle() ?: null,
            'icon' => method_exists($layout, 'getIcon') ? ($layout->getIcon() ?: null) : null,
        ];
        if ($layout instanceof Layout\Text) {
            $node['html'] = $layout->getHtml();
        }
        if ($layout->getChildren()) {
            $node['children'] = $this->walk($layout, $fields, $localized);
        }

        return $node;
    }

    private function describeField(Data $fd, bool $localized): array
    {
        $type = $this->fieldTypes->get($fd);

        $field = [
            'name' => $fd->getName(),
            'type' => $fd->getFieldtype(),
            'title' => $fd->getTitle() ?: $fd->getName(),
            'tooltip' => $fd->getTooltip() ?: null,
            'mandatory' => (bool) $fd->getMandatory(),
            'localized' => $localized,
            'noteditable' => (bool) $fd->getNoteditable(),
            'invisible' => (bool) $fd->getInvisible(),
            'width' => method_exists($fd, 'getWidth') ? ($fd->getWidth() ?: null) : null,
            'supported' => $this->fieldTypes->isSupported($fd),
            'capabilities' => $type->getCapabilities($fd),
            'config' => $type->describe($fd),
        ];

        if ($fd instanceof Data\Relations\AbstractRelation) {
            $field['relation'] = [
                'objects' => (bool) $fd->getObjectsAllowed(),
                'assets' => (bool) $fd->getAssetsAllowed(),
                'documents' => (bool) $fd->getDocumentsAllowed(),
                'classes' => array_values(array_map(static fn ($c) => $c['classes'] ?? $c, $fd->getClasses() ?: [])),
            ];
        }

        return $field;
    }

    private function hasLocalized(array $fields): bool
    {
        foreach ($fields as $field) {
            if ($field['localized']) {
                return true;
            }
        }

        return false;
    }
}
