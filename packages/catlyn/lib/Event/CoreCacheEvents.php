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

final class CoreCacheEvents
{
    /**
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const INIT = 'catlyn.cache.core.init';

    /**
     * @Event("Symfony\Contracts\EventDispatcher\Event")
     *
     * @var string
     */
    const ENABLE = 'catlyn.cache.core.enable';

    /**
     * @Event("Symfony\Contracts\EventDispatcher\Event")
     *
     * @var string
     */
    const DISABLE = 'catlyn.cache.core.disable';
}
