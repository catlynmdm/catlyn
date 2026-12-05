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

namespace Catlyn\Bundle\SeoBundle\Event;

final class RedirectEvents
{
    /**
     * @Event("Catlyn\Event\Model\RedirectEvent")
     *
     * @var string
     */
    const PRE_SAVE = 'catlyn.redirect.preSave';

    /**
     * @Event("Catlyn\Event\Model\RedirectEvent")
     *
     * @var string
     */
    const POST_SAVE = 'catlyn.redirect.postSave';

    /**
     * @Event("Catlyn\Event\Model\RedirectEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.redirect.preDelete';

    /**
     * @Event("Catlyn\Event\Model\RedirectEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.redirect.postDelete';

    /**
     * @Event("Catlyn\Event\Model\RedirectEvent")
     *
     * @var string
     */
    const PRE_BUILD = 'catlyn.redirect.preBuild';
}
