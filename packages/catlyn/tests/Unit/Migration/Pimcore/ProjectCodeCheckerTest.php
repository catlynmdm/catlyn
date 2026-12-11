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

use Catlyn\Migration\Pimcore\ProjectCodeChecker;
use Catlyn\Tests\Support\Test\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class ProjectCodeCheckerTest extends TestCase
{
    public function testFindsWhatFailsOnCatlyn(): void
    {
        $code = <<<'PHP'
            <?php
            use GuzzleHttp\Exception\RequestException;
            use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
            class A extends Command implements MessageHandlerInterface
            {
                protected static $defaultName = 'app:a';
                public function run($asset, $e)
                {
                    if ($e->hasResponse()) { $e->getResponse(); }
                    $asset->setProperty('dms_id', 'input', 1);
                    $asset->setProperty('ok', 'text', 1);
                }
            }
            PHP;
        $found = (new ProjectCodeChecker())->checkFile($code);
        $this->assertCount(4, $found);
        $text = implode("\n", array_column($found, 0));
        foreach (['Guzzle 8', '$defaultName', 'MessageHandlerInterface', 'Strict SQL mode'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        $this->assertSame('9', $found[0][1]);
        $this->assertSame('10', $found[3][1]);
        $this->assertSame([], (new ProjectCodeChecker())->checkFile("<?php\n\$asset->setProperty('a', 'bool', true);\n"));
    }

    public function testReportsLeftoverDefaultDescription(): void
    {
        $found = (new ProjectCodeChecker())->checkFile("<?php\n#[AsCommand(name: 'a')]\nclass A { function configure() { \$this->setDescription(self::\$defaultDescription); } }\n");
        $this->assertCount(1, $found);
        $this->assertStringContainsString('not declared', $found[0][0]);
    }

    public function testChecksPackagesAndBundles(): void
    {
        $root = sys_get_temp_dir() . '/catlyn-check-' . bin2hex(random_bytes(4));
        $files = new Filesystem();
        $files->dumpFile($root . '/composer.json', '{"require": {"catlyn/catlyn": "^1.0"}}');
        $files->dumpFile($root . '/config/bundles.php', "<?php\nreturn [];\n");
        $files->dumpFile($root . '/src/Service/Api.php', "<?php\nuse Symfony\\Contracts\\HttpClient\\HttpClientInterface;\nuse Pimcore\\Log\\ApplicationLogger;\n");
        $found = (new ProjectCodeChecker())->check($root);
        $this->assertCount(2, $found);
        $this->assertStringContainsString('symfony/http-client', $found[0]['message']);
        $this->assertStringContainsString('CatlynApplicationLoggerBundle', $found[1]['message']);
        $this->assertSame(['src/Service/Api.php'], $found[0]['where']);

        $files->dumpFile($root . '/composer.json', '{"require": {"symfony/http-client": "^7.4"}}');
        $files->dumpFile($root . '/config/bundles.php', "<?php\nreturn [Catlyn\\Bundle\\ApplicationLoggerBundle\\CatlynApplicationLoggerBundle::class => ['all' => true]];\n");
        $this->assertSame([], (new ProjectCodeChecker())->check($root));
        $files->remove($root);
    }
}
