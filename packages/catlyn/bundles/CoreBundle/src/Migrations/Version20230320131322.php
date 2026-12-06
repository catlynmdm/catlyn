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

namespace Catlyn\Bundle\CoreBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Catlyn\Cache;
use Catlyn\Db;
use Catlyn\Model\DataObject\ClassDefinition\Data\Localizedfields;
use Catlyn\Model\DataObject\ClassDefinition\Listing;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\DataObject\Localizedfield;
use Catlyn\Model\DataObject\Objectbrick\Data\AbstractData;

final class Version20230320131322 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Repair localized relations in object bricks';
    }

    public function up(Schema $schema): void
    {
        $classDefinitionListing = new Listing();
        foreach ($classDefinitionListing->getClasses() as $classDefinition) {
            $relations = Db::get()->fetchAllAssociative('SELECT src_id, ownername, fieldname, position FROM object_relations_'.$classDefinition->getId().' WHERE ownertype=\'localizedfield\' AND ownername LIKE \'/objectbrick~%\'');
            foreach ($relations as $relationItem) {
                if (preg_match('/^\/objectbrick~([^\/]+)/', $relationItem['ownername'], $match)) {
                    $object = Concrete::getById($relationItem['src_id']);
                    if (!$object instanceof Concrete) {
                        continue;
                    }
                    $objectBrickContainerField = $match[1];
                    $brickGetter = 'get'.$objectBrickContainerField;

                    /** @var \Catlyn\Model\DataObject\Objectbrick $brickContainer */
                    $brickContainer = $object->$brickGetter();

                    /** @var AbstractData $objectBrick */
                    foreach ($brickContainer->getItems() as $objectBrick) {
                        $brickDefinition = $objectBrick->getDefinition();
                        $localizedFieldDefinition = $brickDefinition->getFieldDefinition('localizedfields');
                        if ($localizedFieldDefinition instanceof Localizedfields) {
                            if ($localizedFieldDefinition->getFieldDefinition($relationItem['fieldname'])) {
                                $fieldGetter = 'get'.$relationItem['fieldname'];
                                $fieldSetter = 'set'.$relationItem['fieldname'];
                                $objectBrick->$fieldSetter($objectBrick->$fieldGetter($relationItem['position']), $relationItem['position']);
                                $objectBrick->markFieldDirty('localizedfields');
                                $objectBrick->markFieldDirty($relationItem['fieldname']);
                                if (!method_exists($objectBrick, 'getLocalizedfields')) {
                                    // this cannot happen, because we already checked that there are localized fields via $brickDefinition->getFieldDefinition('localizedfields') but PhpStan complains...
                                    continue;
                                }
                                /** @var Localizedfield $localizedFields */
                                $localizedFields = $objectBrick->getLocalizedfields();
                                $localizedFields->markLanguageAsDirty($relationItem['position']);
                                $localizedFields->markFieldDirty($relationItem['fieldname']);

                                Db::get()->executeStatement('DELETE FROM object_relations_'.$classDefinition->getId().' WHERE src_id=? AND fieldname=? AND ownertype=\'localizedfield\' AND ownername LIKE \'/objectbrick~%\'', [$object->getId(), $relationItem['fieldname']]);

                                $objectBrick->save($object, [
                                    'isUntouchable' => false,
                                    'isUpdate' => true,
                                    'context' => [
                                        'containerType' => 'object',
                                    ],
                                    'owner' => $object,
                                    'fieldname' => $objectBrickContainerField,
                                    'saveRelationalData' => ['saveLocalizedRelations' => true],
                                ]);

                                continue 2;
                            }
                        }
                    }

                    Cache::remove('object_'.$object->getId());
                }
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->up($schema);
    }
}
