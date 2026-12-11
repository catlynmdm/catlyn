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

use Catlyn\Migration\Pimcore\ProjectFileRewriter;
use Catlyn\Migration\Pimcore\RenameMap;
use Catlyn\Tests\Support\Test\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class ProjectFileRewriterTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . '/catlyn-migrate-' . bin2hex(random_bytes(4));
        $files = [
            'composer.json' => json_encode([
                'name' => 'acme/shop',
                'require' => [
                    'php' => '~8.3.0',
                    'pimcore/pimcore' => '11.5.14.1',
                    'pimcore/platform-version' => '^2024.4',
                    'pimcore/admin-ui-classic-bundle' => '*',
                    'pimcore/data-hub' => '^1.6',
                    'symfony/dotenv' => '^6.2',
                    'symfony/webpack-encore-bundle' => '^2.2',
                    'symfony/monolog-bundle' => '^3.8',
                ],
                'autoload' => ['psr-4' => ['App\\' => 'src/', 'Pimcore\\Model\\DataObject\\' => 'var/classes/DataObject']],
                'scripts' => ['post-install-cmd' => ['Pimcore\\Composer::postInstall']],
                'extra' => new \stdClass(),
                'config' => ['platform' => ['php' => '8.3.0']],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
            '.env' => "PIMCORE_DEV_MODE=false\nDATABASE_URL=mysql://pimcore:secret@db/pimcore\n",
            'config/config.yaml' => "pimcore:\n    models:\n        class_overrides:\n            'Pimcore\\Model\\DataObject\\News': 'App\\Model\\News'\npimcore_data_hub:\n    graphql: {}\n",
            'config/packages/test/config.yaml' => "doctrine:\n    dbal:\n        connections:\n            default:\n                url: '%pimcore_test.db.dsn%'\n                host: ~\n                port: ~\n                dbname: ~\n                user: ~\n                password: ~\n",
            'config/packages/security.yaml' => "security:\n    enable_authenticator_manager: true\n    firewalls: {}\n",
            'config/routes.yaml' => "app:\n    resource: ../src/Controller/\n    type: annotation\n",
            'config/bundles.php' => "<?php\nreturn [\n    Pimcore\\Bundle\\SeoBundle\\PimcoreSeoBundle::class => ['all' => true],\n];\n",
            'config/pimcore/constants.php' => "<?php\ndefine('PIMCORE_X', 1);\n",
            'templates/default.html.twig' => "{{ pimcore_input('title') }}\n",
            'public/js/admin.js' => "pimcore.registerNS('pimcore.plugin.app');\n",
            'src/Kernel.php' => "<?php\nclass Kernel extends \\Pimcore\\Kernel {}\n",
            'src/Resources/config.yaml' => "services:\n    App\\Foo: { arguments: ['@pimcore.cache.core.handler'] }\n",
            'var/classes/definition_Product.php' => "<?php\nreturn \\Pimcore\\Model\\DataObject\\ClassDefinition::__set_state(['icon' => '/bundles/pimcoreadmin/img/x.svg']);\n",
            'var/config/staticroutes/a.yaml' => "pimcore_static_routes:\n    definitions: {}\n",
            'config/local/database.yaml' => "doctrine:\n    dbal:\n        connections:\n            default:\n                mapping_types:\n                    enum: string\n                    bit: boolean\n",
            'config/services.yaml' => "services:\n    App\\EventListener\\PimcoreAssetListener:\n        tags: [{ name: kernel.event_listener, event: pimcore.asset.postAdd }]\n",
            'src/AppBundle/Resources/config/pimcore/routing.yml' => "app:\n    resource: '@AppBundle/Controller/'\n    type:     annotation\n",
            'src/AppBundle/Resources/views/bundles/PimcoreAdminBundle/login.html.twig' => "{# login #}\n",
            'public/saml/pimcore-dev.xml' => "<md/>\n",
            'public/js/sso.js' => "const user = pimcore.globalmanager.get('user');\n",
            'vendor/pimcore/pimcore/x.yaml' => "pimcore: {}\n",
        ];
        foreach ($files as $path => $content) {
            (new Filesystem())->dumpFile($this->root . '/' . $path, $content);
        }
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
        parent::tearDown();
    }

    public function testDryRunPlansAndChangesNothing(): void
    {
        $rewriter = new ProjectFileRewriter(RenameMap::default());
        $changes = $rewriter->plan($this->root);
        $paths = array_map(static fn ($c) => $c->path, $changes);
        $this->assertContains('composer.json', $paths);
        $this->assertContains('config/pimcore/constants.php', $paths);
        $this->assertNotContains('src/Kernel.php', $paths, 'PHP in src/ is left to Rector');
        $this->assertNotContains('vendor/pimcore/pimcore/x.yaml', $paths);
        $this->assertContains('src/Resources/config.yaml', $paths);
        $this->assertStringContainsString('pimcore:', (string) file_get_contents($this->root . '/config/config.yaml'));
    }

    public function testApply(): void
    {
        $rewriter = new ProjectFileRewriter(RenameMap::default());
        $rewriter->apply($this->root, $rewriter->plan($this->root));

        $composer = json_decode((string) file_get_contents($this->root . '/composer.json'), true);
        $this->assertSame(['php' => '~8.4.0 || ~8.5.0', 'catlyn/catlyn' => '^1.0', 'catlyn/admin-ui-classic-bundle' => '^1.0', 'pimcore/data-hub' => '^1.6', 'symfony/dotenv' => '^7.4', 'symfony/webpack-encore-bundle' => '^2.2', 'symfony/monolog-bundle' => '^3.8'], $composer['require']);
        $this->assertSame('var/classes/DataObject', $composer['autoload']['psr-4']['Catlyn\\Model\\DataObject\\']);
        $this->assertSame(['Catlyn\\Composer::postInstall'], $composer['scripts']['post-install-cmd']);
        $this->assertSame('8.4.1', $composer['config']['platform']['php']);
        $this->assertStringContainsString('"extra": {}', (string) file_get_contents($this->root . '/composer.json'));

        $this->assertSame("CATLYN_DEV_MODE=false\nDATABASE_URL=mysql://pimcore:secret@db/pimcore\n", file_get_contents($this->root . '/.env'));
        $this->assertSame("catlyn:\n    models:\n        class_overrides:\n            'Catlyn\\Model\\DataObject\\News': 'App\\Model\\News'\npimcore_data_hub:\n    graphql: {}\n", file_get_contents($this->root . '/config/config.yaml'));
        $this->assertStringContainsString('Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle::class', (string) file_get_contents($this->root . '/config/bundles.php'));
        $this->assertFileDoesNotExist($this->root . '/config/pimcore/constants.php');
        $this->assertDirectoryDoesNotExist($this->root . '/config/pimcore');
        $this->assertSame("doctrine:\n    dbal:\n        connections:\n            default:\n                url: '%catlyn_test.db.dsn%'\n", file_get_contents($this->root . '/config/packages/test/config.yaml'));
        $this->assertSame("security:\n    firewalls: {}\n", file_get_contents($this->root . '/config/packages/security.yaml'));
        $this->assertSame("app:\n    resource: ../src/Controller/\n    type: attribute\n", file_get_contents($this->root . '/config/routes.yaml'));
        $this->assertStringContainsString('salt: pimcore', (string) file_get_contents($this->root . '/' . ProjectFileRewriter::PASSWORD_SALT_FILE));
        $this->assertSame("<?php\ndefine('CATLYN_X', 1);\n", file_get_contents($this->root . '/config/catlyn/constants.php'));
        $this->assertSame("{{ catlyn_input('title') }}\n", file_get_contents($this->root . '/templates/default.html.twig'));
        $this->assertSame("catlyn.registerNS('catlyn.plugin.app');\n", file_get_contents($this->root . '/public/js/admin.js'));
        $this->assertStringContainsString('\\Catlyn\\Model\\DataObject\\ClassDefinition', (string) file_get_contents($this->root . '/var/classes/definition_Product.php'));
        $this->assertStringContainsString('/bundles/catlynadmin/', (string) file_get_contents($this->root . '/var/classes/definition_Product.php'));
        $this->assertStringStartsWith('catlyn_static_routes:', (string) file_get_contents($this->root . '/var/config/staticroutes/a.yaml'));
        $this->assertStringContainsString('\\Pimcore\\Kernel', (string) file_get_contents($this->root . '/src/Kernel.php'));

        // a second run finds nothing to change
        $again = array_filter($rewriter->plan($this->root), static fn ($c) => $c->contentChanged() || $c->renamed());
        $this->assertSame([], array_values($again));
    }

    public function testProjectNamesStayAndSymfony7FixesReachOwnBundles(): void
    {
        $rewriter = new ProjectFileRewriter(RenameMap::default());
        $rewriter->apply($this->root, $rewriter->plan($this->root));

        $composer = json_decode((string) file_get_contents($this->root . '/composer.json'), true);
        // not released with Symfony: there is no ^7.4 of them
        $this->assertSame('^2.2', $composer['require']['symfony/webpack-encore-bundle']);
        $this->assertSame('^3.8', $composer['require']['symfony/monolog-bundle']);
        $this->assertSame('^7.4', $composer['require']['symfony/dotenv']);

        // the project's own class keeps its name, the event is Pimcore's
        $services = (string) file_get_contents($this->root . '/config/services.yaml');
        $this->assertStringContainsString('App\\EventListener\\PimcoreAssetListener:', $services);
        $this->assertStringContainsString('event: catlyn.asset.postAdd', $services);

        $this->assertSame("doctrine:\n    dbal:\n        connections:\n            default:\n                mapping_types:\n                    bit: boolean\n", file_get_contents($this->root . '/config/local/database.yaml'));
        $this->assertStringContainsString('type:     attribute', (string) file_get_contents($this->root . '/src/AppBundle/Resources/config/catlyn/routing.yml'));
        $this->assertFileExists($this->root . '/src/AppBundle/Resources/views/bundles/CatlynAdminBundle/login.html.twig');
        // named by the project: code refers to it with this name, so it stays
        $this->assertFileExists($this->root . '/public/saml/pimcore-dev.xml');
        $this->assertSame("const user = catlyn.globalmanager.get('user');\n", file_get_contents($this->root . '/public/js/sso.js'));
    }

    public function testOnlyVar(): void
    {
        $changes = (new ProjectFileRewriter(RenameMap::default()))->plan($this->root, [ProjectFileRewriter::SCOPE_VAR]);
        foreach ($changes as $change) {
            $this->assertStringStartsWith('var/', $change->path);
        }
        $this->assertCount(2, $changes);
    }

    public function testReadOnlyFilesAreReportedNotChanged(): void
    {
        $file = $this->root . '/templates/default.html.twig';
        chmod($file, 0444);
        if (is_writable($file)) {
            $this->markTestSkipped('Runs as root: every file is writable.');
        }
        $rewriter = new ProjectFileRewriter(RenameMap::default());
        $changes = $rewriter->plan($this->root);
        $template = array_values(array_filter($changes, static fn ($c) => $c->path === 'templates/default.html.twig'))[0];
        $this->assertFalse($template->contentChanged());
        $this->assertStringContainsString('read-only', $template->warnings[0]);
        $rewriter->apply($this->root, $changes);
        $this->assertSame("{{ pimcore_input('title') }}\n", file_get_contents($file));
        chmod($file, 0644);
    }
}
