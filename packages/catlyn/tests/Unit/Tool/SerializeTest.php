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

namespace Catlyn\Tests\Unit\Tool;

use __PHP_Incomplete_Class;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Catlyn\Model\DataObject\Data\GeoCoordinates;
use Catlyn\Model\Element\Data\MarkerHotspotItem;
use Catlyn\Tests\Support\Helper\Serialize\ModelSubclassProbe;
use Catlyn\Tests\Support\Helper\Serialize\WakeupProbe;
use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\Tool\Serialize;

/**
 * @internal
 */
final class SerializeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WakeupProbe::$woken = false;
        Serialize::setAdditionalTrustedClasses([]);
    }

    protected function tearDown(): void
    {
        Serialize::setAdditionalTrustedClasses([]);
        parent::tearDown();
    }

    public function testUnserializeRestoresNoObjectsByDefault(): void
    {
        $result = Serialize::unserialize(serialize(['probe' => new WakeupProbe()]));

        $this->assertIsArray($result);
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $result['probe']);
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testUnserializeKeepsScalarsAndArrays(): void
    {
        $data = ['a' => 1, 'b' => ['c' => 'd'], 'e' => null, 'f' => 1.5, 'g' => true];

        $this->assertSame($data, Serialize::unserialize(serialize($data)));
        $this->assertNull(Serialize::unserialize(null));
        $this->assertSame('', Serialize::unserialize(''));
    }

    public function testUnserializeRestoresOnlyListedClasses(): void
    {
        $payload = serialize([new GeoCoordinates(1.0, 2.0), new WakeupProbe()]);

        $result = Serialize::unserialize($payload, [GeoCoordinates::class]);

        $this->assertInstanceOf(GeoCoordinates::class, $result[0]);
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $result[1]);
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testUnserializeTrustedRestoresModelAndDateClasses(): void
    {
        $payload = serialize([
            'item' => new MarkerHotspotItem(['name' => 'n', 'type' => 'textfield', 'value' => 'v']),
            'date' => Carbon::createFromTimestamp(1700000000),
            'override' => new ModelSubclassProbe(),
            'period' => CarbonPeriod::create('2024-01-01', '2024-01-05'),
        ]);

        $result = Serialize::unserializeTrusted($payload);

        $this->assertInstanceOf(MarkerHotspotItem::class, $result['item']);
        $this->assertSame('v', $result['item']->getValue());
        $this->assertInstanceOf(Carbon::class, $result['date']);
        $this->assertSame(1700000000, $result['date']->getTimestamp());
        $this->assertInstanceOf(ModelSubclassProbe::class, $result['override']);
        $this->assertInstanceOf(CarbonPeriod::class, $result['period']);
        $this->assertSame('2024-01-05', $result['period']->getEndDate()->format('Y-m-d'));
    }

    public function testUnserializeTrustedDoesNotRestoreOtherClasses(): void
    {
        $payload = serialize([
            'item' => new MarkerHotspotItem(['name' => 'n']),
            'probe' => new WakeupProbe(),
            // class names inside strings must not widen the list either
            'text' => 'O:' . strlen(WakeupProbe::class) . ':"' . WakeupProbe::class . '":0:{}',
        ]);

        $this->assertNotContains(WakeupProbe::class, Serialize::getTrustedClassesIn($payload));

        $result = Serialize::unserializeTrusted($payload);

        $this->assertInstanceOf(MarkerHotspotItem::class, $result['item']);
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $result['probe']);
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testUnserializeTrustedHonoursConfiguredClassesAndNamespaces(): void
    {
        $payload = serialize(new WakeupProbe());

        Serialize::setAdditionalTrustedClasses([WakeupProbe::class]);
        $this->assertInstanceOf(WakeupProbe::class, Serialize::unserializeTrusted($payload));

        Serialize::setAdditionalTrustedClasses(['Catlyn\\Tests\\Support\\Helper\\Serialize\\']);
        $this->assertInstanceOf(WakeupProbe::class, Serialize::unserializeTrusted($payload));

        Serialize::setAdditionalTrustedClasses([]);
        WakeupProbe::$woken = false;
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, Serialize::unserializeTrusted($payload));
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testIsTrustedClassRejectsMalformedNames(): void
    {
        $this->assertTrue(Serialize::isTrustedClass('Catlyn\\Model\\Asset'));
        $this->assertTrue(Serialize::isTrustedClass('catlyn\\model\\asset'));
        $this->assertFalse(Serialize::isTrustedClass("Catlyn\\Model\\Asset\n"));
        $this->assertFalse(Serialize::isTrustedClass('Catlyn\\Model\\Asset;'));
        $this->assertFalse(Serialize::isTrustedClass(WakeupProbe::class));
    }
}
