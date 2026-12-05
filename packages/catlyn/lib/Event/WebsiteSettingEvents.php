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
