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

final class FieldcollectionDefinitionEvents
{
    /**
     * @Event("Catlyn\Event\Model\DataObject\FieldcollectionDefinitionEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.fieldcollection.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\FieldcollectionDefinitionEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.fieldcollection.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\FieldcollectionDefinitionEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.fieldcollection.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\FieldcollectionDefinitionEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.fieldcollection.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\FieldcollectionDefinitionEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.fieldcollection.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\FieldcollectionDefinitionEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.fieldcollection.postDelete';
}
