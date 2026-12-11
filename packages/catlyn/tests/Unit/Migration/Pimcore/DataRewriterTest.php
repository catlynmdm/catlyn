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

use Catlyn\Migration\Pimcore\DataRewriter;
use Catlyn\Migration\Pimcore\RenameMap;
use Catlyn\Tests\Support\Test\TestCase;

class DataRewriterTest extends TestCase
{
    private function rewriter(): DataRewriter
    {
        return new DataRewriter(RenameMap::default());
    }

    public function testRewritesSerializedObjectsAndLengths(): void
    {
        $value = 'O:34:"Pimcore\Model\DataObject\Data\Link":2:{s:7:"' . "\0*\0" . 'text";s:4:"Site";s:27:"' . "\0" . 'Pimcore\Model\Asset' . "\0" . 'stream";N;}';
        $new = $this->rewriter()->rewrite($value);
        $this->assertSame('O:33:"Catlyn\Model\DataObject\Data\Link":2:{s:7:"' . "\0*\0" . 'text";s:4:"Site";s:26:"' . "\0" . 'Catlyn\Model\Asset' . "\0" . 'stream";N;}', $new);
        $this->assertNotFalse(unserialize((string) $new, ['allowed_classes' => false]));
    }

    public function testRewritesNestedSerializedStrings(): void
    {
        $inner = serialize(['class' => 'Pimcore\Model\Asset\Image', 'n' => 1.5, 'b' => true]);
        $value = serialize(['data' => $inner, 'list' => [1, null, 'Pimcore\Model\Document']]);
        $new = (string) $this->rewriter()->rewrite($value);
        $decoded = unserialize($new);
        $this->assertSame(['class' => 'Catlyn\Model\Asset\Image', 'n' => 1.5, 'b' => true], unserialize($decoded['data']));
        $this->assertSame('Catlyn\Model\Document', $decoded['list'][2]);
    }

    public function testRewritesEnumsAndCustomSerialization(): void
    {
        $value = 'a:2:{i:0;E:29:"Pimcore\Model\Foo\Status:Done";i:1;C:24:"Pimcore\Model\Asset\Data":33:{a:1:{i:0;s:15:"Pimcore\Model\X";}}}';
        $new = (string) $this->rewriter()->rewrite($value);
        $this->assertStringContainsString('E:28:"Catlyn\Model\Foo\Status:Done"', $new);
        $this->assertStringContainsString('C:23:"Catlyn\Model\Asset\Data":32:{a:1:{i:0;s:14:"Catlyn\Model\X";}}', $new);
    }

    public function testJsonAndText(): void
    {
        $this->assertSame('{"class":"Catlyn\\\\Model\\\\DataObject\\\\Product"}', $this->rewriter()->rewrite('{"class":"Pimcore\\\\Model\\\\DataObject\\\\Product"}'));
        $this->assertSame('{"iconCls":"catlyn_icon_object","icon":"/bundles/catlynadmin/img/x.svg"}', $this->rewriter()->rewrite('{"iconCls":"pimcore_icon_object","icon":"/bundles/pimcoreadmin/img/x.svg"}'));
        $this->assertSame('BUNDLE_INSTALLED__Catlyn\Bundle\SeoBundle\CatlynSeoBundle', $this->rewriter()->rewrite('BUNDLE_INSTALLED__Pimcore\Bundle\SeoBundle\PimcoreSeoBundle'));
    }

    public function testEditorAttributesOfLinksAndImages(): void
    {
        $rewriter = new DataRewriter(RenameMap::default());
        $html = '<p>See <a href="/a.pdf" pimcore_id="12" pimcore_type="asset">this</a> <img pimcore_disable_thumbnail="true" pimcore_type="asset" pimcore_id="7" src="/b.jpg" /></p>';
        $this->assertSame(
            '<p>See <a href="/a.pdf" catlyn_id="12" catlyn_type="asset">this</a> <img catlyn_disable_thumbnail="true" catlyn_type="asset" catlyn_id="7" src="/b.jpg" /></p>',
            $rewriter->rewrite($html)
        );
        // escaped in JSON, as in a block or a classification store value
        $this->assertSame('{"text":"<a pimcore_local=\\"1\\" catlyn_id=\\"3\\" catlyn_type=\\"document\\">x<\\/a>"}', $rewriter->rewrite('{"text":"<a pimcore_local=\\"1\\" pimcore_id=\\"3\\" pimcore_type=\\"document\\">x<\\/a>"}'));
        // only inside links and images: a column or a query parameter of that name is the project's
        $this->assertNull($rewriter->rewrite('pimcore_id=5 and <span pimcore_id="1">x</span>'));
        // inside a serialized value the length follows
        $this->assertSame(serialize(['text' => '<a catlyn_id="1" catlyn_type="object">x</a>']), $rewriter->rewrite(serialize(['text' => '<a pimcore_id="1" pimcore_type="object">x</a>'])));
    }

    public function testLeavesOtherValuesAlone(): void
    {
        $rewriter = $this->rewriter();
        $this->assertNull($rewriter->rewrite('We moved from Pimcore to Catlyn.'));
        $this->assertNull($rewriter->rewrite('no mention'));
        $this->assertNull($rewriter->rewrite('O:30:"Pimcore\Bundle\DataHubBundle\X":0:{}'));
        // looks serialized, but the length is wrong: left alone and counted
        $this->assertNull($rewriter->rewrite('s:99:"Pimcore\Model\Asset";'));
        $this->assertSame(1, $rewriter->unparsableCount());
        // binary
        $this->assertNull($rewriter->rewrite("\xff\xfePimcore\\Model\\Asset"));
    }

    public function testRunningTwiceChangesNothing(): void
    {
        $once = (string) $this->rewriter()->rewrite(serialize(['Pimcore\Model\Asset' => 'Pimcore\Model\Document']));
        $this->assertNull($this->rewriter()->rewrite($once));
    }

    public function testMessengerBody(): void
    {
        $body = addslashes(serialize(['message' => 'Pimcore\Messenger\VersionDeleteMessage', "\0" => 1]));
        $new = (string) $this->rewriter()->rewriteMessengerBody($body);
        $this->assertSame(['message' => 'Catlyn\Messenger\VersionDeleteMessage', "\0" => 1], unserialize(stripslashes($new)));
    }

    public function testCollectsClassesOfStoredObjects(): void
    {
        $rewriter = $this->rewriter();
        $inner = serialize(['p' => 'x']);
        $rewriter->collectClasses('a:2:{i:0;O:13:"App\Model\Foo":0:{}i:1;s:' . strlen('O:8:"stdClass":0:{}') . ':"O:8:"stdClass":0:{}";}');
        $rewriter->collectClasses('O:13:"App\Model\Foo":1:{s:1:"a";' . serialize($inner) . '}');
        $rewriter->collectClasses('plain text with O:3:"Foo" in it');
        $this->assertSame(['App\Model\Foo' => 2, 'stdClass' => 1], $rewriter->classes());
    }
}
