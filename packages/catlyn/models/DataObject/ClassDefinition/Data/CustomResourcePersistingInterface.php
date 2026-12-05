<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\Model\DataObject\ClassDefinition\Data;

use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\DataObject\Localizedfield;
use Catlyn\Model\DataObject\Objectbrick\Data\AbstractData;

interface CustomResourcePersistingInterface
{
    public function save(Localizedfield|\Catlyn\Model\DataObject\Fieldcollection\Data\AbstractData|AbstractData|Concrete $object, array $params = []): void;

    public function load(Localizedfield|\Catlyn\Model\DataObject\Fieldcollection\Data\AbstractData|AbstractData|Concrete $object, array $params = []): mixed;

    public function delete(Localizedfield|\Catlyn\Model\DataObject\Fieldcollection\Data\AbstractData|AbstractData|Concrete $object, array $params = []): void;
}
