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

final class SiteEvents
{
    /**
     * @Event("Catlyn\Event\Model\SiteEvent")
     *
     * @var string
     */
    const PRE_SAVE = 'catlyn.site.preSave';

    /**
     * @Event("Catlyn\Event\Model\SiteEvent")
     *
     * @var string
     */
    const POST_SAVE = 'catlyn.site.postSave';

    /**
     * @Event("Catlyn\Event\Model\SiteEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.site.preDelete';

    /**
     * @Event("Catlyn\Event\Model\SiteEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.site.postDelete';
}
