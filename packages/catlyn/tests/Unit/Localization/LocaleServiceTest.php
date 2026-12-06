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

namespace Catlyn\Tests\Unit\Localization;

use Catlyn\Localization\LocaleService;
use Catlyn\Tests\Support\Test\TestCase;

class LocaleServiceTest extends TestCase
{
    public function testDisplayRegions(): void
    {
        $service = new LocaleService();

        $english = $service->getDisplayRegions('en');
        $this->assertCount(249, $english);
        $this->assertSame('Germany', $english['DE']);

        $this->assertSame('Deutschland', $service->getDisplayRegions('de')['DE']);
        $this->assertSame('Österreich', $service->getDisplayRegions('de_AT')['AT']);
    }

    public function testUnknownLocaleFallsBack(): void
    {
        $service = new LocaleService();

        $this->assertSame('Deutschland', $service->getDisplayRegions('de_XX')['DE']);
        $this->assertSame('Germany', $service->getDisplayRegions('xx')['DE']);
    }
}
