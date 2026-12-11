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

namespace Catlyn\Tests\Unit\Helper;

use Catlyn\Helper\Mail as MailHelper;
use Catlyn\Tests\Support\Test\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Stylesheets of email <link> tags are only inlined from files inside the web root, nothing is fetched over the network.
 */
class MailCssTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = CATLYN_WEB_ROOT . '/var/tmp/mail-css-test-' . uniqid();
        (new Filesystem())->dumpFile($this->dir . '/mail.css', '.headline { color: #ff0000; }');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->dir);

        parent::tearDown();
    }

    private function localPath(): string
    {
        return substr($this->dir, strlen(CATLYN_WEB_ROOT)) . '/mail.css';
    }

    public function testLocalStylesheetIsInlined(): void
    {
        $html = '<html><head><link rel="stylesheet" href="' . $this->localPath() . '?v=2"></head><body><p class="headline">Hi</p></body></html>';

        $result = MailHelper::embedAndModifyCss($html);

        $this->assertStringNotContainsString('<link', $result);
        $this->assertStringContainsString('color: #ff0000', $result);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedLinks(): array
    {
        return [
            'remote host' => ['http://169.254.169.254/latest/meta-data/'],
            'remote css' => ['https://cdn.example.org/mail.css'],
            'protocol relative' => ['//127.0.0.1:6379/x.css'],
            'file scheme' => ['file:///etc/passwd'],
            'php stream' => ['php://filter/resource=/etc/passwd'],
            'ftp' => ['ftp://127.0.0.1/mail.css'],
            'path traversal' => ['/../../../../../../etc/hosts.css'],
            'not css' => ['/index.php'],
            'missing file' => ['/does-not-exist-' . uniqid() . '.css'],
        ];
    }

    /**
     * @dataProvider rejectedLinks
     */
    public function testOnlyLocalStylesheetsAreResolved(string $href): void
    {
        $this->assertNull(MailHelper::getLocalStylesheetInfo($href));

        $html = '<html><head><link rel="stylesheet" href="' . $href . '"></head><body><p>Hi</p></body></html>';
        $result = MailHelper::embedAndModifyCss($html);

        // the link was neither fetched nor inlined, it stays as it is
        $this->assertStringContainsString('<link', $result);
    }

    public function testLocalStylesheetResolvesInsideWebRoot(): void
    {
        $info = MailHelper::getLocalStylesheetInfo($this->localPath());

        $this->assertNotNull($info);
        $this->assertSame(realpath($this->dir . '/mail.css'), realpath($info['filePathNormalized']));
    }
}
