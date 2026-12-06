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

namespace Catlyn\Tests\Model\Tool;

use Catlyn\Cache\RuntimeCache;
use Catlyn\Model\Document;
use Catlyn\Model\Site;
use Catlyn\Tests\Support\Test\ModelTestCase;
use Catlyn\Tool\Text;

class TextTest extends ModelTestCase
{
    private Document\Page $testingDocument;

    protected function setUp(): void
    {
        parent::setUp();

        $site1 = $this->createSite('site', 'example.com');
        $site2 = $this->createSite('site2', 'example2.com');
        $this->testingDocument = $this->createDocument('testing', $site2->getRootDocument()->getId());
    }

    protected function needsDb(): bool
    {
        return true;
    }

    public function testWysiwygText(): void
    {
        RuntimeCache::clear();

        $text = sprintf(
            'Link to a document <a href="%s" catlyn_id="%s" catlyn_type="document">The link</a>',
            $this->testingDocument->getFullPath(),
            $this->testingDocument->getId()
        );
        $expected = sprintf(
            'Link to a document <a href="http://example2.com/testing" catlyn_id="%s" catlyn_type="document">The link</a>',
            $this->testingDocument->getId()
        );

        $this->assertEquals($expected, Text::wysiwygText($text));
    }

    private function createDocument(string $key, int $parentId): Document\Page
    {
        $document = new Document\Page();
        $document->setKey($key);
        $document->setPublished(true);
        $document->setParentId($parentId);
        $document->setUserOwner(1);
        $document->setUserModification(1);
        $document->setCreationDate(time());
        $document->save();

        return $document;
    }

    private function createSite(string $key, string $mainDomain): Site
    {
        $site = new Site();
        $site->setRootDocument($this->createDocument($key, 1));
        $site->setMainDomain($mainDomain);
        $site->setRootPath('/');
        $site->save();

        return $site;
    }
}
