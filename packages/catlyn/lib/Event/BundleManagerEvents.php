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

class BundleManagerEvents
{
    /**
     * The CSS_PATHS event is triggered for paths to CSS files which are about to be loaded for the admin interface.
     *
     * @Event("Catlyn\Event\BundleManager\PathsEvent")
     *
     * @var string
     */
    const CSS_PATHS = 'catlyn.bundle_manager.paths.css';

    /**
     * The JS_PATHS event is triggered for paths to JS files which are about to be loaded for the admin interface.
     *
     * @Event("Catlyn\Event\BundleManager\PathsEvent")
     *
     * @var string
     */
    const JS_PATHS = 'catlyn.bundle_manager.paths.js';

    /**
     * The EDITMODE_CSS_PATHS event is triggered for paths to CSS files which are about to be loaded in editmode.
     *
     * @Event("Catlyn\Event\BundleManager\PathsEvent")
     *
     * @var string
     */
    const EDITMODE_CSS_PATHS = 'catlyn.bundle_manager.paths.editmode_css';

    /**
     * The EDITMODE_JS_PATHS event is triggered for paths to JS files which are about to be loaded in editmode.
     *
     * @Event("Catlyn\Event\BundleManager\PathsEvent")
     *
     * @var string
     */
    const EDITMODE_JS_PATHS = 'catlyn.bundle_manager.paths.editmode_js';
}
