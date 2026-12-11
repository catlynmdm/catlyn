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

namespace Catlyn\Tests\Model\DataObject;

use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\DataObject\ClassDefinition\Data;
use Catlyn\Model\Element\Data\MarkerHotspotItem;
use Catlyn\Model\Element\Service as ElementService;
use Catlyn\Model\Tool\TmpStore;
use Catlyn\Tests\Support\Helper\Serialize\WakeupProbe;
use Catlyn\Tests\Support\Test\ModelTestCase;
use Catlyn\Tests\Support\Util\TestHelper;
use Exception;

/**
 * Stored values and class definitions must not lead to arbitrary objects being restored or to code being generated.
 *
 * @group model.dataobject.security
 */
class StoredDataSecurityTest extends ModelTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        TestHelper::cleanUp();
        WakeupProbe::$woken = false;
    }

    public function testHotspotimageRestoresHotspotsButNoOtherClasses(): void
    {
        $image = TestHelper::createImageAsset();
        $target = TestHelper::createImageAsset();

        $fieldDefinition = new Data\Hotspotimage();
        $fieldDefinition->setName('img');

        $value = new DataObject\Data\Hotspotimage($image, [[
            'name' => 'spot',
            'data' => [
                new MarkerHotspotItem(['name' => 'text', 'type' => 'textfield', 'value' => 'value']),
                new MarkerHotspotItem(['name' => 'asset', 'type' => 'asset', 'value' => $target]),
            ],
        ]]);
        $stored = $fieldDefinition->getDataForResource($value);

        $restored = $fieldDefinition->getDataFromResource($stored);
        $this->assertInstanceOf(DataObject\Data\Hotspotimage::class, $restored);
        $items = $restored->getHotspots()[0]['data'];
        $this->assertInstanceOf(MarkerHotspotItem::class, $items[0]);
        $this->assertSame('value', $items[0]->getValue());
        $this->assertInstanceOf(Asset::class, $items[1]->getValue());
        $this->assertSame($target->getId(), $items[1]->getValue()->getId());

        $restored = $fieldDefinition->getDataFromResource([
            'img__image' => $image->getId(),
            'img__hotspots' => serialize(new WakeupProbe()),
        ]);
        $this->assertInstanceOf(DataObject\Data\Hotspotimage::class, $restored);
        $this->assertSame([], $restored->getHotspots());

        $fieldDefinition->getDataFromResource([
            'img__image' => $image->getId(),
            'img__hotspots' => serialize(['hotspots' => [['name' => 'spot', 'data' => [new WakeupProbe()]]]]),
        ]);

        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testImageGalleryDoesNotRestoreOtherClasses(): void
    {
        $image = TestHelper::createImageAsset();

        $fieldDefinition = new Data\ImageGallery();
        $fieldDefinition->setName('gallery');

        $restored = $fieldDefinition->getDataFromResource([
            'gallery__images' => ',' . $image->getId() . ',',
            'gallery__hotspots' => serialize([new WakeupProbe()]),
        ]);
        $this->assertCount(1, $restored->getItems());

        $fieldDefinition->getDataFromResource([
            'gallery__images' => ',' . $image->getId() . ',',
            'gallery__hotspots' => serialize(new WakeupProbe()),
        ]);

        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testTmpStoreDoesNotRestoreOtherClasses(): void
    {
        TmpStore::set('serialize-probe-model', ['item' => new MarkerHotspotItem(['name' => 'n'])]);
        $this->assertInstanceOf(MarkerHotspotItem::class, TmpStore::get('serialize-probe-model')->getData()['item']);

        TmpStore::set('serialize-probe', ['probe' => new WakeupProbe()]);
        $this->assertNotInstanceOf(WakeupProbe::class, TmpStore::get('serialize-probe')->getData()['probe']);
        $this->assertFalse(WakeupProbe::$woken);

        TmpStore::delete('serialize-probe-model');
        TmpStore::delete('serialize-probe');
    }

    public function testElementSessionRoundTripAndRejection(): void
    {
        $object = TestHelper::createEmptyObject();

        ElementService::saveElementToSession($object, 'serialize-probe-session');
        $restored = ElementService::getElementFromSession('object', $object->getId(), 'serialize-probe-session');
        $this->assertInstanceOf(DataObject\Concrete::class, $restored);
        $this->assertSame($object->getId(), $restored->getId());

        $key = ElementService::getSessionKey('object', $object->getId(), 'serialize-probe-forged');
        TmpStore::set($key, serialize(new WakeupProbe()));
        $this->assertNull(ElementService::getElementFromSession('object', $object->getId(), 'serialize-probe-forged'));
        $this->assertFalse(WakeupProbe::$woken);
    }

    public function testClassDefinitionWithInvalidFieldNameIsNotSaved(): void
    {
        $input = new Data\Input();
        $input->setName('pwn; public function __construct(){ } private $z');

        $panel = new ClassDefinition\Layout\Panel();
        $panel->setName('main');
        $panel->addChild($input);

        $class = new ClassDefinition();
        $class->setName('securityProbe');
        $class->setLayoutDefinitions($panel);

        try {
            $class->save();
            $this->fail('A class definition with an invalid field name must not be saved');
        } catch (Exception $e) {
            $this->assertStringContainsString('Invalid name', $e->getMessage());
        }

        $this->assertNull(ClassDefinition::getByName('securityProbe'));
        $this->assertFileDoesNotExist($class->getPhpClassFile());
    }

    public function testClassDefinitionImportWithInvalidFieldNameIsRejected(): void
    {
        $json = json_encode([
            'layoutDefinitions' => [
                'name' => 'catlyn_root',
                'datatype' => 'layout',
                'fieldtype' => 'panel',
                'children' => [[
                    'name' => 'x`; DROP TABLE objects; --',
                    'title' => 'Injected',
                    'datatype' => 'data',
                    'fieldtype' => 'input',
                ]],
            ],
        ]);

        $class = new ClassDefinition();
        $class->setName('securityImportProbe');

        $this->expectException(Exception::class);
        ClassDefinition\Service::importClassDefinitionFromJson($class, $json, true);
    }
}
