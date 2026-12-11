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

namespace Catlyn\Tests\Unit\Model\DataObject;

use Carbon\Carbon;
use Catlyn\DataObject\ClassificationstoreDataMarshaller\QuantityValueRange;
use Catlyn\DataObject\ClassificationstoreDataMarshaller\Table as ClassificationstoreTable;
use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\DataObject\Data\GeoCoordinates;
use Catlyn\Model\DataObject\Data\Link;
use Catlyn\Model\Property;
use Catlyn\Model\Site;
use Catlyn\Tests\Support\Helper\Serialize\WakeupProbe;
use Catlyn\Tests\Support\Test\TestCase;

/**
 * Values read back from the database must never restore arbitrary classes.
 *
 * @internal
 */
final class StoredDataUnserializeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WakeupProbe::$woken = false;
    }

    private function probe(): string
    {
        return serialize(new WakeupProbe());
    }

    private function nestedProbe(): string
    {
        return serialize([['probe' => new WakeupProbe()]]);
    }

    public function testLink(): void
    {
        $link = new Link();
        $link->setText('text');
        $link->setDirect('https://example.org');

        $fieldDefinition = new Data\Link();
        $fieldDefinition->setName('link');

        $restored = $fieldDefinition->getDataFromResource(serialize($link));
        $this->assertInstanceOf(Link::class, $restored);
        $this->assertSame('text', $restored->getText());

        $this->assertNull($fieldDefinition->getDataFromResource($this->probe()));
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testTable(): void
    {
        $fieldDefinition = new Data\Table();
        $fieldDefinition->setName('table');

        $this->assertSame([['a', 'b']], $fieldDefinition->getDataFromResource(serialize([['a', 'b']])));
        $this->assertSame([], $fieldDefinition->getDataFromResource($this->probe()));
        $fieldDefinition->getDataFromResource($this->nestedProbe());
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testVideo(): void
    {
        $fieldDefinition = new Data\Video();
        $fieldDefinition->setName('video');

        $this->assertNull($fieldDefinition->getDataFromResource($this->probe()));
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testGeoPolygonAndPolyline(): void
    {
        $points = serialize([new GeoCoordinates(1.0, 2.0), new GeoCoordinates(3.0, 4.0)]);

        foreach ([new Data\Geopolygon(), new Data\Geopolyline()] as $fieldDefinition) {
            $fieldDefinition->setName('geo');

            $restored = $fieldDefinition->getDataFromResource($points);
            $this->assertInstanceOf(GeoCoordinates::class, $restored[0]);
            $this->assertSame(3.0, $restored[1]->getLatitude());

            $this->assertNull($fieldDefinition->getDataFromResource($this->probe()));
            $fieldDefinition->getDataFromResource($this->nestedProbe());
        }

        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testBlock(): void
    {
        $fieldDefinition = new Data\Block();
        $fieldDefinition->setName('block');

        $this->assertSame([], $fieldDefinition->getDataFromResource($this->probe()));
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testClassificationstoreMarshallers(): void
    {
        $this->assertSame([['a']], (new ClassificationstoreTable())->unmarshal(['value' => serialize([['a']])]));
        (new ClassificationstoreTable())->unmarshal(['value' => $this->nestedProbe()]);

        $range = (new QuantityValueRange())->unmarshal(['value' => $this->probe(), 'value2' => 1]);
        $this->assertNull($range['minimum']);

        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testDateProperty(): void
    {
        $date = Carbon::createFromTimestamp(1700000000);

        $property = new Property();
        $property->setType('date');
        $property->setDataFromResource(serialize($date));
        $this->assertInstanceOf(Carbon::class, $property->getData());
        $this->assertSame(1700000000, $property->getData()->getTimestamp());

        $property->setDataFromResource($this->probe());
        $this->assertNull($property->getData());
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testDatePropertyFromEditmodeIsNotStoredVerbatim(): void
    {
        $property = new Property();
        $property->setType('date');

        $property->setDataFromEditmode($this->probe());
        $this->assertNull($property->getData());

        $property->setDataFromEditmode('1700000000');
        $this->assertInstanceOf(Carbon::class, $property->getData());
        $this->assertSame(1700000000, $property->getData()->getTimestamp());
    }

    public function testSiteDomains(): void
    {
        $site = new Site();
        $site->setDomains(serialize(['example.org', 'www.example.org']));
        $this->assertSame(['example.org', 'www.example.org'], $site->getDomains());

        $site->setLocalizedErrorDocuments(serialize(['en' => '/error']));
        $this->assertSame(['en' => '/error'], $site->getLocalizedErrorDocuments());

        $this->assertFalse(WakeupProbe::$woken);
    }
}
