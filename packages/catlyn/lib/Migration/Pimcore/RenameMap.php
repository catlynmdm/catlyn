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

namespace Catlyn\Migration\Pimcore;

/**
 * The names Catlyn renamed from Pimcore 11.5, read from rename-map.php.
 *
 * The map is generated from the upstream and the Catlyn sources by
 * scripts/generate-pimcore-rename-map.php. Catlyn renamed by replacing "pimcore" with "catlyn"
 * in every spelling (pimcore, Pimcore, PIMCORE). The lists in the map are the names that exist
 * in both code bases; everything else of Pimcore's that is not in a bundle listed as unsupported
 * follows the same rule.
 *
 * @internal
 */
final class RenameMap
{
    private static ?self $default = null;

    /** @var array<string, mixed> */
    private array $data;

    /** @var array<string, string> lower-cased bundle namespace segment => true */
    private array $supportedBundleSegments = [];

    /**
     * @param array<string, mixed>|null $data
     */
    public function __construct(?array $data = null)
    {
        $this->data = $data ?? require __DIR__ . '/rename-map.php';
        foreach (array_keys($this->data['namespaces']) as $namespace) {
            if (preg_match('/^Pimcore\\\\Bundle\\\\(\w+)$/', $namespace, $m)) {
                $this->supportedBundleSegments[$m[1]] = $m[1];
            }
        }
    }

    public static function default(): self
    {
        return self::$default ??= new self();
    }

    /**
     * Replaces pimcore with catlyn, keeping the spelling.
     */
    public static function replace(string $value): string
    {
        return str_replace(['PIMCORE', 'Pimcore', 'pimcore', 'PimCore'], ['CATLYN', 'Catlyn', 'catlyn', 'Catlyn'], $value);
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * @return array<string, string>
     */
    public function get(string $section): array
    {
        $value = $this->data[$section] ?? [];

        return is_array($value) ? $value : [];
    }

    /**
     * @return array<string, string|null> Pimcore package => Catlyn package (null: remove it)
     */
    public function composerPackages(): array
    {
        return $this->data['composer'];
    }

    /**
     * @return array<string, string> Pimcore class => Catlyn class, for every class Catlyn kept
     */
    public function classes(): array
    {
        return $this->data['classes'];
    }

    /**
     * The Catlyn name of a fully qualified Pimcore class or namespace, or null when it has none
     * (not a Pimcore name, or one of a bundle that Catlyn does not include).
     */
    public function renameClass(string $name): ?string
    {
        $name = ltrim($name, '\\');
        if (isset($this->data['classes'][$name])) {
            return $this->data['classes'][$name];
        }
        if (isset($this->data['legacy_classes'][$name])) {
            // a Pimcore 10 name that Pimcore 11 only kept as an alias (pimcore/compatibility-bridge-v10)
            return $this->data['legacy_classes'][$name];
        }
        if ($name === 'Pimcore') {
            return 'Catlyn';
        }
        if (!str_starts_with($name, 'Pimcore\\') || $this->unsupportedBundle($name) !== null) {
            return null;
        }
        if (preg_match('/^Pimcore\\\\Bundle\\\\(\w+)/', $name, $m) && !isset($this->supportedBundleSegments[$m[1]])) {
            // a Pimcore\Bundle namespace that is neither in Catlyn nor known as unsupported
            return null;
        }

        // classes Catlyn does not have (such as generated data object classes) only change the root,
        // so a data object class named "PimcoreProduct" keeps its name
        return 'Catlyn' . substr($name, strlen('Pimcore'));
    }

    /**
     * The display name of the unsupported Pimcore bundle a class or namespace belongs to.
     */
    public function unsupportedBundle(string $name): ?string
    {
        $name = ltrim($name, '\\');
        if (preg_match('/^Pimcore\\\\Bundle\\\\(\w+)/', $name, $m)) {
            if (isset($this->data['unsupported']['bundles'][$m[1]])) {
                return $this->data['unsupported']['bundles'][$m[1]];
            }
            if (!isset($this->supportedBundleSegments[$m[1]])) {
                return $m[1];
            }

            return null;
        }
        $first = explode('\\', $name)[0];

        return $this->data['unsupported']['namespaces'][$first] ?? null;
    }

    /**
     * True for a Pimcore\Bundle\<segment> that Catlyn includes.
     */
    public function isSupportedBundleSegment(string $segment): bool
    {
        return isset($this->supportedBundleSegments[$segment]);
    }

    /**
     * @return array<string, string> Pimcore migration namespace => Catlyn migration namespace
     */
    public function migrationNamespaces(): array
    {
        return $this->data['migration_namespaces'];
    }

    /**
     * @return array<string, string> settings store scope => Catlyn scope
     */
    public function settingsStoreScopes(): array
    {
        return $this->data['settings_store_scopes'];
    }

    /**
     * @return array<string, string> messenger queue name => Catlyn queue name
     */
    public function messengerTransports(): array
    {
        return $this->data['messenger_transports'];
    }

    /**
     * @return array<string, string> admin translation key => Catlyn key
     */
    public function translationKeys(): array
    {
        return $this->data['translation_keys'];
    }

    /**
     * @return array<string, string> public bundle asset path => Catlyn path
     */
    public function assetPaths(): array
    {
        return $this->data['asset_paths'];
    }

    /**
     * @return array<string, string> Pimcore 10 class name that Pimcore 11 kept as an alias => Catlyn class
     */
    public function legacyClasses(): array
    {
        return $this->data['legacy_classes'] ?? [];
    }

    /**
     * The words that follow "pimcore_" in the names of Pimcore itself: pimcore_admin, pimcore_icon_x.
     *
     * @return list<string>
     */
    public function nameWords(): array
    {
        return $this->data['name_words'] ?? [];
    }

    /**
     * @return array<string, string> configuration root => Catlyn root
     */
    public function configRoots(): array
    {
        return $this->data['config_roots'];
    }

    /**
     * @return array<string, string> environment variable or constant => Catlyn name
     */
    public function environmentVariables(): array
    {
        return $this->data['env'] + $this->data['constants'];
    }

    /**
     * @return array{bundles: array<string, string>, namespaces: array<string, string>, config_roots: array<string, string>, tables: array<string, string>}
     */
    public function unsupported(): array
    {
        return $this->data['unsupported'];
    }
}
