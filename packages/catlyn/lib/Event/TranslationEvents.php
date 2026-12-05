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

final class TranslationEvents
{
    /**
     * @Event("Catlyn\Event\Model\TranslationEvent")
     *
     * @var string
     */
    const PRE_SAVE = 'catlyn.translation.preSave';

    /**
     * @Event("Catlyn\Event\Model\TranslationEvent")
     *
     * @var string
     */
    const POST_SAVE = 'catlyn.translation.postSave';

    /**
     * @Event("Catlyn\Event\Model\TranslationEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.translation.preDelete';

    /**
     * @Event("Catlyn\Event\Model\TranslationEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.translation.postDelete';
}
