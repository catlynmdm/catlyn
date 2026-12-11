<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace Catlyn\Model\DataObject\ClassDefinition\Data\Extension;

use Catlyn;
use Catlyn\Loader\ImplementationLoader\Exception\UnsupportedException;
use Catlyn\Model\Asset;
use Catlyn\Model\DataObject\AbstractObject;
use Catlyn\Model\DataObject\ClassDefinition\Service;
use Catlyn\Model\Document;
use Catlyn\Model\Document\Page;
use Catlyn\Model\Document\Snippet;
use Catlyn\Model\Factory;
use Catlyn\Resolver\ClassResolver;

trait Relation
{
    /**
     * @internal
     */
    protected function getPhpDocClassString(bool $asArray = false): string
    {
        $types = [];
        $factory = Catlyn::getContainer()->get('catlyn.model.factory');

        // add documents
        if ($this->getDocumentsAllowed()) {
            if ($documentTypes = $this->getDocumentTypes()) {
                $resolver = Catlyn::getContainer()->get('catlyn.class.resolver.document');
                foreach ($documentTypes as $item) {
                    if ($className = $this->resolveClassName($factory, $resolver, $item['documentTypes'])) {
                        if (str_starts_with($className, '\\') === false) {
                            $className = '\\' . $className;
                        }
                        $types[] = $className;
                    }
                }
            } else {
                $types[] = '\\' . Page::class;
                $types[] = '\\' . Snippet::class;
                $types[] = '\\' . Document::class;
            }
        }

        // add assets
        if ($this->getAssetsAllowed()) {
            if ($assetTypes = $this->getAssetTypes()) {
                $resolver = Catlyn::getContainer()->get('catlyn.class.resolver.asset');
                foreach ($assetTypes as $item) {
                    if ($className = $this->resolveClassName($factory, $resolver, $item['assetTypes'])) {
                        if (str_starts_with($className, '\\') === false) {
                            $className = '\\' . $className;
                        }
                        $types[] = $className;
                    }
                }
            } else {
                $types[] = '\\' . Asset::class;
            }
        }

        // add objects
        if ($this->getObjectsAllowed()) {
            if ($classes = $this->getClasses()) {
                $classMap = $factory->getClassMap();
                foreach ($classes as $item) {
                    // the configured name is written into generated code, skip anything that is not a class name
                    if (!is_string($item['classes'] ?? null) || !Service::isValidIdentifier($item['classes'])) {
                        continue;
                    }
                    /**
                     * Don´t use the factory method getClassNameFor here, because it will actually load the requested class and this could
                     * lead to problems during classes-rebuild command.
                     */
                    $className = sprintf('Catlyn\Model\DataObject\%s', ucfirst($item['classes']));
                    $className = $classMap[$className] ?? $className;

                    if (str_starts_with($className, '\\') === false) {
                        $className = '\\' . $className;
                    }

                    $types[] = $className;
                }
            } else {
                $types[] = '\\' . AbstractObject::class;
            }
        }

        if ($asArray) {
            $types = array_map(static fn (string $type): string => $type . '[]', $types);
        }

        return implode('|', $types);
    }

    /**
     * @return array<array{classes: string}>
     */
    public function getClasses(): array
    {
        return $this->classes ?: [];
    }

    /**
     * @return array<array{assetTypes: string}>
     */
    public function getAssetTypes(): array
    {
        return [];
    }

    /**
     * @return array<array{documentTypes: string}>
     */
    public function getDocumentTypes(): array
    {
        return [];
    }

    public function getDocumentsAllowed(): bool
    {
        return false;
    }

    public function getAssetsAllowed(): bool
    {
        return false;
    }

    public function getObjectsAllowed(): bool
    {
        return false;
    }

    private function resolveClassName(Factory $factory, ClassResolver $resolver, string $type): ?string
    {
        if ($className = $resolver->resolve($type)) {
            try {
                return $factory->getClassNameFor($className);
            } catch (UnsupportedException) {
                return null;
            }
        }

        return null;
    }
}
