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
