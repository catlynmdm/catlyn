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

final class UserRoleEvents
{
    /**
     * @Event("Catlyn\Event\Model\UserRoleEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.user.preAdd';

    /**
     * @Event("Catlyn\Event\Model\UserRoleEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.user.postAdd';

    /**
     * @Event("Catlyn\Event\Model\UserRoleEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.user.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\UserRoleEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.user.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\UserRoleEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.user.preDelete';

    /**
     * @Event("Catlyn\Event\Model\UserRoleEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.user.postDelete';
}
