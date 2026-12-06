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

final class SystemEvents
{
    /**
     * This event is fired on shutdown (register_shutdown_function)
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const SHUTDOWN = 'catlyn.system.shutdown';

    /**
     * 	See Console / CLI | allow to register console commands (e.g. through plugins)
     *
     * @Event("Catlyn\Event\System\ConsoleEvent")
     *
     * @var string
     */
    const CONSOLE_INIT = 'catlyn.system.console.init';

    /**
     * This event is fired on maintenance mode activation
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const MAINTENANCE_MODE_ACTIVATE = 'catlyn.system.maintenance_mode.activate';

    /**
     * This event is fired on maintenance mode deactivation
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const MAINTENANCE_MODE_DEACTIVATE = 'catlyn.system.maintenance_mode.deactivate';

    /**
     * This event is fired when maintenance mode is scheduled for the next login
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const MAINTENANCE_MODE_SCHEDULE_LOGIN = 'catlyn.system.maintenance_mode.schedule_login';

    /**
     * This event is fired when maintenance mode is unscheduled
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const MAINTENANCE_MODE_UNSCHEDULE_LOGIN = 'catlyn.system.maintenance_mode.unschedule_login';

    /**
     * This event is fired on Full-Page Cache clear
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const CACHE_CLEAR_FULLPAGE_CACHE = 'catlyn.system.cache.clearFullpageCache';

    /**
     * This event is fired on Cache clear
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const CACHE_CLEAR = 'catlyn.system.cache.clear';

    /**
     * This event is fired on Temporary Files clear
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const CACHE_CLEAR_TEMPORARY_FILES = 'catlyn.system.cache.clearTemporaryFiles';

    /**
     * This event is fired before Catlyn adjusts element keys to generic rules
     *
     * @Event("\Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const SERVICE_PRE_GET_VALID_KEY = 'catlyn.system.service.preGetValidKey';

    /**
     * This event is fired before element service returns deep copy instance
     *
     * Arguments:
     *  - copier | deep copy instance
     *  - element | source element for deep copy
     *  - context | context info array i.e. 'source' => calling method, 'conversion' => 'marshal'/'unmarshal', 'defaultFilter' => true/false
     *
     * @Event("\Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const SERVICE_PRE_GET_DEEP_COPY = 'catlyn.system.service.preGetDeepCopy';

    /**
     * The SAVE_SYSTEM_SETTINGS event is triggered when the system settings are saved.
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const SAVE_ACTION_SYSTEM_SETTINGS = 'catlyn.system.settings.saveAction';

    /**
     * The GET_SYSTEM_CONFIGURATION event is triggered when the system configuration is requested.
     *
     * @Event("Symfony\Component\EventDispatcher\GenericEvent")
     *
     * @var string
     */
    const GET_SYSTEM_CONFIGURATION = 'catlyn.system.configuration.get';
}
