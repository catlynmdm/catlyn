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

final class ReportEvents
{
    /**
     * The SAVE_SETTINGS event is triggered when reports settings are saved
     *
     * @Event("Catlyn\Event\Report\SettingsEvent")
     *
     * @var string
     */
    const SAVE_SETTINGS = 'catlyn.reports.save_settings';
}
