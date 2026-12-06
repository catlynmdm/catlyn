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

namespace Catlyn\Tests\Model\WebsiteSetting;

use Catlyn\Model\WebsiteSetting;
use Catlyn\Tests\Support\Test\ModelTestCase;

class WebsiteSettingTest extends ModelTestCase
{
    public function test(): void
    {
        $a = new WebsiteSetting();
        $a->setType('text');
        $a->setName('test');
        $a->setData('a');
        $a->save();

        $b = new WebsiteSetting();
        $b->setType('text');
        $b->setName('test');
        $b->setData('b');
        $b->setSiteId(1);
        $b->save();

        $c = new WebsiteSetting();
        $c->setType('text');
        $c->setName('test');
        $c->setData('c');
        $c->setLanguage('en');
        $c->save();

        $d = new WebsiteSetting();
        $d->setType('text');
        $d->setName('test');
        $d->setData('d');
        $d->setLanguage('en');
        $d->setSiteId(1);
        $d->save();

        $this->assertEquals('a', WebsiteSetting::getByName('test')->getData());
        $this->assertEquals('b', WebsiteSetting::getByName('test', 1)->getData());
        $this->assertEquals('d', WebsiteSetting::getByName('test', 1, 'en')->getData());
        $this->assertEquals('b', WebsiteSetting::getByName('test', 1, 'de')->getData());
        $this->assertEquals('a', WebsiteSetting::getByName('test', 2)->getData());
        $this->assertEquals('c', WebsiteSetting::getByName('test', 2, 'en')->getData());
        $this->assertEquals('a', WebsiteSetting::getByName('test', 2, 'de')->getData());
        $this->assertEquals('c', WebsiteSetting::getByName('test', null, 'en')->getData());
        $this->assertEquals('a', WebsiteSetting::getByName('test', null, 'de')->getData());
        $this->assertEquals(null, WebsiteSetting::getByName('test2'));
    }
}
