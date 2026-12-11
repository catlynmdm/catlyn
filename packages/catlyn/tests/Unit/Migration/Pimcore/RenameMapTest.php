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

namespace Catlyn\Tests\Unit\Migration\Pimcore;

use Catlyn\Migration\Pimcore\RenameMap;
use Catlyn\Tests\Support\Test\TestCase;
use Composer\Autoload\ClassLoader;

class RenameMapTest extends TestCase
{
    public function testEveryMappedClassExistsInCatlyn(): void
    {
        $loaders = ClassLoader::getRegisteredLoaders();
        $missing = [];
        foreach (RenameMap::default()->classes() as $old => $new) {
            $this->assertStringStartsWith('Pimcore', $old);
            $found = false;
            foreach ($loaders as $loader) {
                if ($loader->findFile($new) !== false) {
                    $found = true;

                    break;
                }
            }
            if (!$found) {
                $missing[] = $new;
            }
        }
        $this->assertSame([], $missing);
        $this->assertGreaterThan(1500, count(RenameMap::default()->classes()));
    }

    public function testComposerPackages(): void
    {
        $packages = RenameMap::default()->composerPackages();
        $this->assertSame('catlyn/catlyn', $packages['pimcore/pimcore']);
        $this->assertSame('catlyn/admin-ui-classic-bundle', $packages['pimcore/admin-ui-classic-bundle']);
        $this->assertSame('catlyn/quill-bundle', $packages['pimcore/quill-bundle']);
        $this->assertNull($packages['pimcore/platform-version']);
    }

    public function testRenameClass(): void
    {
        $map = RenameMap::default();
        $this->assertSame('Catlyn\Bundle\AdminBundle\CatlynAdminBundle', $map->renameClass('Pimcore\Bundle\AdminBundle\PimcoreAdminBundle'));
        $this->assertSame('Catlyn\Model\DataObject\Concrete', $map->renameClass('\Pimcore\Model\DataObject\Concrete'));
        $this->assertSame('Catlyn', $map->renameClass('Pimcore'));
        // generated classes only change the root namespace
        $this->assertSame('Catlyn\Model\DataObject\PimcoreProduct\Listing', $map->renameClass('Pimcore\Model\DataObject\PimcoreProduct\Listing'));
        // bundles that Catlyn does not include
        $this->assertNull($map->renameClass('Pimcore\Bundle\DataHubBundle\PimcoreDataHubBundle'));
        $this->assertSame('Datahub', $map->unsupportedBundle('Pimcore\Bundle\DataHubBundle\Configuration'));
        $this->assertNull($map->renameClass('Pimcore\Bundle\SomeCommunityBundle\Foo'));
        $this->assertNull($map->renameClass('App\Model\Product'));
    }

    public function testOldAliasClassesGetTheRealClass(): void
    {
        $map = RenameMap::default();
        $this->assertSame('Catlyn\\Bundle\\ApplicationLoggerBundle\\ApplicationLogger', $map->renameClass('Pimcore\\Log\\ApplicationLogger'));
        $this->assertSame('Catlyn\\Model\\DataObject\\Data\\GeoCoordinates', $map->renameClass('\\Pimcore\\Model\\DataObject\\Data\\Geopoint'));
        foreach ($map->legacyClasses() as $old => $new) {
            $this->assertArrayNotHasKey($old, $map->classes(), $old . ' is a real class');
            $this->assertContains($new, $map->classes(), $new);
        }
        $this->assertContains('admin', $map->nameWords());
        $this->assertNotContains('path', $map->nameWords());
    }

    public function testDerivedNames(): void
    {
        $map = RenameMap::default();
        $this->assertSame('catlyn', $map->configRoots()['pimcore']);
        $this->assertSame('catlyn_admin', $map->configRoots()['pimcore_admin']);
        $this->assertSame('CATLYN_PROJECT_ROOT', $map->environmentVariables()['PIMCORE_PROJECT_ROOT']);
        $this->assertSame('catlyn_system_settings', $map->settingsStoreScopes()['pimcore_system_settings']);
        $this->assertSame('catlyn_core', $map->messengerTransports()['pimcore_core']);
        $this->assertSame('Catlyn\Bundle\CoreBundle\Migrations', $map->migrationNamespaces()['Pimcore\Bundle\CoreBundle\Migrations']);
        $this->assertSame('/bundles/catlynadmin/', $map->assetPaths()['/bundles/pimcoreadmin/']);
        $this->assertSame('catlyn:deployment:classes-rebuild', $map->get('commands')['pimcore:deployment:classes-rebuild']);
        $this->assertSame('catlyn_editable', $map->get('twig_functions')['pimcore_editable'] ?? 'catlyn_editable');
        $this->assertSame('Catlyn Seo Bundle', $map->get('permission_categories')['Pimcore Seo Bundle']);
    }

    public function testReplaceKeepsSpelling(): void
    {
        $this->assertSame('catlyn Catlyn CATLYN', RenameMap::replace('pimcore Pimcore PIMCORE'));
    }
}
