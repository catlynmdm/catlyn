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

final class TagEvents
{
    /**
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.tag.preAdd';

    /**
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.tag.postAdd';

    /**
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.tag.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.tag.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.tag.preDelete';

    /**
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.tag.postDelete';

    /**
     * Arguments:
     *  - elementType
     *  - elementId
     *
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const PRE_ADD_TO_ELEMENT = 'catlyn.tag.preAddToElement';

    /**
     * Arguments:
     *  - elementType
     *  - elementId
     *
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const POST_ADD_TO_ELEMENT = 'catlyn.tag.postAddToElement';

    /**
     * Arguments:
     *  - elementType
     *  - elementId
     *
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const PRE_REMOVE_FROM_ELEMENT = 'catlyn.tag.preRemoveFromElement';

    /**
     * Arguments:
     *  - elementType
     *  - elementId
     *
     * @Event("Catlyn\Event\Model\TagEvent")
     *
     * @var string
     */
    const POST_REMOVE_FROM_ELEMENT = 'catlyn.tag.postRemoveFromElement';
}
