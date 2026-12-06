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

namespace Catlyn\Tests\Model\Document;

use Catlyn\Db;
use Catlyn\Model\Document;
use Catlyn\Tests\Support\Test\ModelTestCase;
use Catlyn\Tests\Support\Util\TestHelper;

/**
 * Class ListingTest
 *
 * @package Catlyn\Tests\Model\Document
 *
 * @group model.document.document
 */
class ListingTest extends ModelTestCase
{
    public function testListCount(): void
    {
        $db = Db::get();

        $count = $db->fetchOne('SELECT count(*) from documents');
        $this->assertEquals(1, $count, 'expected 1 document');

        for ($i = 0; $i < 5; $i++) {
            TestHelper::createEmptyDocumentPage('', true, true);
        }

        $count = $db->fetchOne('SELECT count(*) from documents');
        $this->assertEquals(6, $count, 'expected 6 documents');

        $list = new Document\Listing();
        $totalCount = $list->getTotalCount();
        $this->assertEquals(6, $totalCount, 'expected 6 documents');

        $list = new Document\Listing();
        $list->setLimit(3);
        $list->setOffset(1);
        $count = $list->getCount();
        $this->assertEquals(3, $count, 'expected 3 documents');

        $list = new Document\Listing();
        $list->setLimit(10);
        $list->setOffset(1);
        $count = $list->getCount();
        $this->assertEquals(5, $count, 'expected 5 documents');

        $list = new Document\Listing();
        $list->setLimit(10);
        $list->setOffset(1);
        $list->load();                      // with load
        $count = $list->getCount();
        $this->assertEquals(5, $count, 'expected 5 documents');
        $totalCount = $list->getTotalCount();
        $this->assertEquals(6, $totalCount, 'expected 6 documents');
    }
}
