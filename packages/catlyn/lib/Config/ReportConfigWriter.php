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

namespace Catlyn\Config;

use Exception;
use Catlyn\Event\Report\SettingsEvent;
use Catlyn\Event\ReportEvents;
use Catlyn\Model\Tool\SettingsStore;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Handles writing/merging report config and emitting an event on config save.
 *
 * @internal
 */
final class ReportConfigWriter
{
    const REPORT_SETTING_ID = 'reports';

    const REPORT_SETTING_SCOPE = 'catlyn';

    private EventDispatcherInterface $eventDispatcher;

    public function __construct(EventDispatcherInterface $eventDispatcher)
    {
        $this->eventDispatcher = $eventDispatcher;
    }

    /**
     * @throws Exception
     */
    public function write(array $settings): void
    {
        $settingsEvent = new SettingsEvent($settings);
        $this->eventDispatcher->dispatch(
            $settingsEvent,
            ReportEvents::SAVE_SETTINGS
        );

        $settings = $settingsEvent->getSettings();

        SettingsStore::set(
            self::REPORT_SETTING_ID,
            json_encode($settings),
            SettingsStore::TYPE_STRING,
            self::REPORT_SETTING_SCOPE
        );
    }

    public function mergeConfig(array $values): void
    {
        // the config returned from getReportConfig is readonly
        // so we create a new writable one here
        $config = \Catlyn\Config::getReportConfig();
        $config = array_merge($config, $values);

        $this->write($config);
    }
}
