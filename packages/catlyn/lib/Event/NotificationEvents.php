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

final class NotificationEvents
{
    /**
     * @Event("Catlyn\Event\Model\NotificationEvent")
     *
     * @var string
     */
    const PRE_SAVE = 'catlyn.notification.preSave';

    /**
     * @Event("Catlyn\Event\Model\NotificationEvent")
     *
     * @var string
     */
    const POST_SAVE = 'catlyn.notification.postSave';

    /**
     * @Event("Catlyn\Event\Model\NotificationEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.notification.preDelete';

    /**
     * @Event("Catlyn\Event\Model\NotificationEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.notification.postDelete';
}
