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

final class WebsiteSettingEvents
{
    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const PRE_ADD = 'catlyn.websiteSetting.preAdd';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const POST_ADD = 'catlyn.websiteSetting.postAdd';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const PRE_UPDATE = 'catlyn.websiteSetting.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const POST_UPDATE = 'catlyn.websiteSetting.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const PRE_DELETE = 'catlyn.websiteSetting.preDelete';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const POST_DELETE = 'catlyn.websiteSetting.postDelete';
}
