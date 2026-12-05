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

namespace Catlyn\Event;

final class DataObjectQuantityValueEvents
{
    /**
     * @Event("Catlyn\Event\Model\DataObject\QuantityValueUnitEvent")
     *
     * @var string
     */
    const UNIT_PRE_ADD = 'catlyn.dataobject.quantityvalue.unit.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\QuantityValueUnitEvent")
     *
     * @var string
     */
    const UNIT_POST_ADD = 'catlyn.dataobject.quantityvalue.unit.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\QuantityValueUnitEvent")
     *
     * @var string
     */
    const UNIT_PRE_UPDATE = 'catlyn.dataobject.quantityvalue.unit.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\QuantityValueUnitEvent")
     *
     * @var string
     */
    const UNIT_POST_UPDATE = 'catlyn.dataobject.quantityvalue.unit.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\QuantityValueUnitEvent")
     *
     * @var string
     */
    const UNIT_PRE_DELETE = 'catlyn.dataobject.quantityvalue.unit.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\QuantityValueUnitEvent")
     *
     * @var string
     */
    const UNIT_POST_DELETE = 'catlyn.dataobject.quantityvalue.unit.postDelete';
}
