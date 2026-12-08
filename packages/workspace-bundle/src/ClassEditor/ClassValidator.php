<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\ClassEditor;

use Catlyn\Helper\ReservedWordsHelper;
use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Loader\ImplementationLoader\LoaderInterface;
use Catlyn\Model\DataObject\ClassDefinition\Data;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Checks a class document before it reaches ClassDefinition::save(), so mistakes come
 * back as field errors (keyed by node path, e.g. layout.0.3.name) instead of exceptions.
 */
final class ClassValidator
{
    public const CLASS_NAME = '/^[A-Za-z][A-Za-z0-9_]{0,62}$/';
    public const CLASS_ID = '/^[A-Za-z0-9_]{1,20}$/';
    public const FIELD_NAME = '/^[A-Za-z][A-Za-z0-9_]{0,62}$/';

    private const CONTEXT_NAMES = ['object' => 'class', 'objectbrick' => 'object brick', 'fieldcollection' => 'field collection', 'classificationstore' => 'classification store key'];

    public function __construct(
        private TypeCatalogue $types,
        #[Autowire(service: 'catlyn.implementation_loader.object.data')] private LoaderInterface $dataTypes,
    ) {
    }

    /** @return array<string, string> */
    public function className(string $name, ?string $ownId = null): array
    {
        if (!preg_match(self::CLASS_NAME, $name)) {
            return ['name' => 'Start with a letter; use letters, digits and underscores only (at most 63).'];
        }
        if ((new ReservedWordsHelper())->isReservedWord($name)) {
            return ['name' => sprintf('"%s" is a reserved word.', $name)];
        }
        $other = ClassDefinition::getByName($name);
        if ($other && (string) $other->getId() !== $ownId) {
            return ['name' => 'A class with this name exists.'];
        }

        return [];
    }

    /** @return array<string, string> */
    public function classId(string $id): array
    {
        if (!preg_match(self::CLASS_ID, $id)) {
            return ['id' => 'Use 1 to 20 letters, digits or underscores.'];
        }
        if (ClassDefinition::getById($id)) {
            return ['id' => 'A class with this ID exists.'];
        }

        return [];
    }

    /** @return array<string, string> */
    public function document(array $doc, ?string $ownId): array
    {
        $errors = $this->className((string) ($doc['name'] ?? ''), $ownId);
        $layout = $doc['layoutDefinitions'] ?? null;
        if (!is_array($layout)) {
            return $errors + ['layout' => 'The layout is missing.'];
        }

        return $errors + $this->layout($layout, 'object');
    }

    /**
     * Checks the nodes of a layout tree for a class, object brick or field collection.
     *
     * @return array<string, string>
     */
    public function layout(array $layout, string $context): array
    {
        $errors = [];
        $seen = [];
        ClassDocument::each($layout, function (array $node, string $path, bool $inLocalized) use (&$errors, &$seen, $context): void {
            if ($path === 'layout') {
                return;
            }
            $type = (string) ($node['fieldtype'] ?? '');
            $kind = (string) ($node['datatype'] ?? '');
            $entry = $this->types->get($type);
            if (!$entry || $entry['kind'] !== $kind) {
                $errors[$path . '.fieldtype'] = sprintf('Unknown %s type "%s".', $kind ?: 'node', $type);

                return;
            }
            if ($kind === 'layout') {
                return;
            }
            if (!$this->types->allows($type, $context)) {
                $errors[$path . '.fieldtype'] = sprintf('A %s cannot hold a "%s" field.', self::CONTEXT_NAMES[$context] ?? $context, $type);

                return;
            }

            $name = (string) ($node['name'] ?? '');
            // several localized containers are fine: Catlyn merges them into one
            if ($type === 'localizedfields') {
                if ($inLocalized) {
                    $errors[$path . '.fieldtype'] = 'Localized fields cannot be nested.';
                }

                return;
            }
            if (!preg_match(self::FIELD_NAME, $name)) {
                $errors[$path . '.name'] = 'Start with a letter; use letters, digits and underscores only (at most 63).';

                return;
            }
            $fd = $this->instance($type);
            if ($fd) {
                $fd->setName($name);
                if ($fd->isForbiddenName()) {
                    $errors[$path . '.name'] = sprintf('"%s" is reserved by Catlyn.', $name);

                    return;
                }
            }
            if (isset($seen[strtolower($name)])) {
                $errors[$path . '.name'] = 'Another field already uses this name.';

                return;
            }
            $seen[strtolower($name)] = $path;
            $errors += $this->typeRules($node, $path);
        });
        return $errors;
    }

    /** @return array<string, string> */
    private function typeRules(array $node, string $path): array
    {
        $errors = [];
        if (is_array($node['options'] ?? null) && empty($node['optionsProviderClass'])) {
            $values = [];
            foreach ($node['options'] as $i => $option) {
                $value = (string) ($option['value'] ?? '');
                if (isset($values[$value])) {
                    $errors[$path . '.options.' . $i] = sprintf('The value "%s" is used twice.', $value);
                }
                $values[$value] = true;
            }
        }
        if (($node['optionsProviderType'] ?? null) === 'select_options'
            && (($node['optionsProviderClass'] ?? null) !== SelectOptionSets::PROVIDER || SelectOptionSets::byEnumName((string) ($node['optionsProviderData'] ?? '')) === null)) {
            $errors[$path . '.optionsProviderData'] = 'Choose select options.';
        }
        if (($node['regex'] ?? '') !== '' && @preg_match('/' . str_replace('/', '\/', (string) $node['regex']) . '/', '') === false) {
            $errors[$path . '.regex'] = 'This is not a valid regular expression.';
        }
        foreach (['minValue', 'maxValue', 'maxItems', 'columnLength', 'decimalSize', 'decimalPrecision', 'width', 'height'] as $key) {
            $value = $node[$key] ?? null;
            if ($value !== null && $value !== '' && !is_numeric($value)) {
                $errors[$path . '.' . $key] = 'Enter a number.';
            }
        }
        if (is_numeric($node['minValue'] ?? null) && is_numeric($node['maxValue'] ?? null) && $node['minValue'] > $node['maxValue']) {
            $errors[$path . '.maxValue'] = 'The maximum is below the minimum.';
        }

        return $errors;
    }

    private function instance(string $type): ?Data
    {
        $fd = $this->dataTypes->supports($type) ? $this->dataTypes->build($type) : null;

        return $fd instanceof Data ? $fd : null;
    }
}
