<?php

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

namespace Catlyn\Bundle\InstallBundle\Event;

class InstallEvents
{
    /**
     * Event gets fire for every installer step e.g. install assets, install db
     */
    public const EVENT_NAME_STEP = 'catlyn.installer.step';

    /**
     * Event is fired before bundle selection in installer. Bundles and Recommendations can be added or removed here
     */
    public const EVENT_BUNDLE_SETUP = 'catlyn.installer.setup_bundles';
}
