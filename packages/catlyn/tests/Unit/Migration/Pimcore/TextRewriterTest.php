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
use Catlyn\Migration\Pimcore\TextRewriter;
use Catlyn\Tests\Support\Test\TestCase;

class TextRewriterTest extends TestCase
{
    private function rewrite(string $text): string
    {
        return (new TextRewriter(RenameMap::default()))->rewrite($text)->text();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideNames(): array
    {
        return [
            'config root' => ["pimcore:\n    assets: {}", "catlyn:\n    assets: {}"],
            'bundle config root' => ['pimcore_static_routes:', 'catlyn_static_routes:'],
            'class' => ["id: Pimcore\\Security\\User\\UserProvider", "id: Catlyn\\Security\\User\\UserProvider"],
            'escaped class' => ['"Pimcore\\\\Model\\\\DataObject\\\\": "var/classes"', '"Catlyn\\\\Model\\\\DataObject\\\\": "var/classes"'],
            'bundle class' => ['Pimcore\Bundle\SeoBundle\PimcoreSeoBundle::class', 'Catlyn\Bundle\SeoBundle\CatlynSeoBundle::class'],
            'twig function' => ["{{ pimcore_editable('input', 'title') }}", "{{ catlyn_editable('input', 'title') }}"],
            'twig namespace' => ["{% extends '@PimcoreCore/layout.html.twig' %}", "{% extends '@CatlynCore/layout.html.twig' %}"],
            'service id' => ["'@pimcore.cache.core.handler'", "'@catlyn.cache.core.handler'"],
            'parameter' => ["'%pimcore_admin_bundle.firewall_settings%'", "'%catlyn_admin_bundle.firewall_settings%'"],
            'env variable' => ['PIMCORE_DEV_MODE=false', 'CATLYN_DEV_MODE=false'],
            'env reference' => ['${PIMCORE_TEST_DB_DSN:-x}', '${CATLYN_TEST_DB_DSN:-x}'],
            'role' => ['roles: ROLE_PIMCORE_USER', 'roles: ROLE_CATLYN_USER'],
            'command' => ['bin/console pimcore:deployment:classes-rebuild', 'bin/console catlyn:deployment:classes-rebuild'],
            'js namespace' => ['pimcore.registerNS("pimcore.plugin.app");', 'catlyn.registerNS("catlyn.plugin.app");'],
            'asset path' => ['/bundles/pimcoreadmin/img/logo.svg', '/bundles/catlynadmin/img/logo.svg'],
            'config directory' => ['config/pimcore/constants.php', 'config/catlyn/constants.php'],
            'global class' => ['\Pimcore::getKernel()', '\Catlyn::getKernel()'],
            'package' => ['"pimcore/pimcore": "^1.0"', '"catlyn/catlyn": "^1.0"'],
            'bundle name on its own' => ['templates/bundles/PimcoreAdminBundle/login.html.twig', 'templates/bundles/CatlynAdminBundle/login.html.twig'],
            'method that had Pimcore in its name' => ['{{ helper.setPimcoreSerializer(x) }}', '{{ helper.setCatlynSerializer(x) }}'],
            'request attribute' => ["_pimcore_context: admin", "_catlyn_context: admin"],
            'test parameter' => ["url: '%pimcore_test.db.dsn%'", "url: '%catlyn_test.db.dsn%'"],
            'javascript call after "user ="' => ["const user = pimcore.globalmanager.get('user');", "const user = catlyn.globalmanager.get('user');"],
            'old alias class' => ['Pimcore\Log\ApplicationLogger', 'Catlyn\Bundle\ApplicationLoggerBundle\ApplicationLogger'],
        ];
    }

    public function testRenamesNames(): void
    {
        foreach (self::provideNames() as $case => [$before, $after]) {
            $this->assertSame($after, $this->rewrite($before), $case);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideUnchanged(): array
    {
        return [
            'prose' => ['Built with Pimcore, the pimcore way.'],
            'web address' => ['<a href="https://pimcore.com/docs/pimcore/current/">docs</a> https://github.com/pimcore/pimcore/issues/1'],
            'database name' => ['MYSQL_DATABASE=pimcore'],
            'database settings' => ['dbname: pimcore_prod, user: pimcore_user'],
            'database url' => ['DATABASE_URL=mysql://pimcore:pimcore@db/pimcore_live'],
            'docker volume' => ['- pimcore-database:/var/lib/mysql'],
            'docker image' => ['image: pimcore/pimcore:php8.3-latest'],
            'unsupported bundle' => ['Pimcore\Bundle\DataHubBundle\PimcoreDataHubBundle::class'],
            'unsupported config' => ['pimcore_data_hub:'],
            'unsupported package' => ['"pimcore/data-hub": "^1.6"'],
            'class of the project' => ['id: App\Security\PimcoreAdminBridgeUserProvider'],
            'class of the project, absolute' => ['\App\EventListener\PimcoreAssetListener::class'],
            'class of another vendor' => ['Basilicom\PimcoreDataQualityBundle\Foo'],
            'word inside a name' => ['p.isActiveInPimcore, c.lastUpdatedOnPimcore, PimcoreAssetListener'],
            'name Pimcore does not have' => ["subscription_name: 'pimcore_local', column: pimcore_path"],
            'file named by the project' => ['saml/pimcore-dev.xml'],
            'name that is as often the project\'s' => ['?pimcore_status=done&pimcore_id=5'],
        ];
    }

    public function testKeeps(): void
    {
        foreach (self::provideUnchanged() as $case => [$text]) {
            $this->assertSame($text, $this->rewrite($text), $case);
        }
    }

    public function testReportsUnsupportedAndCounts(): void
    {
        $result = (new TextRewriter(RenameMap::default()))->rewrite("pimcore:\npimcore_data_hub:\nimage: pimcore/pimcore:php8.3-latest\nx: Pimcore\\Bundle\\DataHubBundle\\Foo");
        $this->assertSame(1, $result->replacements());
        $this->assertContains('pimcore_data_hub', $result->unsupported());
        $this->assertContains('Pimcore\Bundle\DataHubBundle\Foo (Datahub)', $result->unsupported());
        $this->assertCount(1, $result->warnings());
    }

    public function testCodeStringsOnlyRenameKnownNames(): void
    {
        $rewriter = new TextRewriter(RenameMap::default(), true);
        $names = [
            // routes, parameters, icon classes and Twig functions of Pimcore
            'pimcore_admin_login' => 'catlyn_admin_login',
            'pimcore_admin_bundle.firewall_settings' => 'catlyn_admin_bundle.firewall_settings',
            'pimcore_icon_object pimcore_nav_icon_tag' => 'catlyn_icon_object catlyn_nav_icon_tag',
            'pimcore.cache.core.handler' => 'catlyn.cache.core.handler',
            'PIMCORE_DEV_MODE' => 'CATLYN_DEV_MODE',
            // columns of the project's own tables and names in other systems
            'pimcore_id' => 'pimcore_id',
            'SELECT pimcore_path, pimcore_object_id FROM import WHERE isActiveInPimcore = 1' => 'SELECT pimcore_path, pimcore_object_id FROM import WHERE isActiveInPimcore = 1',
            'pimcore_local' => 'pimcore_local',
            "['pimcore_user' => 1, 'pimcore_object' => 2]" => "['pimcore_user' => 1, 'pimcore_object' => 2]",
        ];
        foreach ($names as $before => $after) {
            $this->assertSame($after, $rewriter->rewrite($before)->text(), $before);
        }
    }

    public function testNamesLeftUnchangedAreReported(): void
    {
        $result = (new TextRewriter(RenameMap::default()))->rewrite("queue: pimcore_local\nroot: pimcore_admin");
        $this->assertSame("queue: pimcore_local\nroot: catlyn_admin", $result->text());
        $this->assertCount(1, $result->warnings());
        $this->assertStringContainsString('"pimcore_local"', $result->warnings()[0]);
    }

    public function testRunningTwiceChangesNothing(): void
    {
        $once = $this->rewrite("pimcore:\n  x: '@pimcore.foo'\nPimcore\\Model\\Asset");
        $this->assertSame($once, $this->rewrite($once));
    }
}
