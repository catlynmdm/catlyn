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

namespace Catlyn\Helper;

use Exception;
use Gotenberg\Gotenberg as GotenbergAPI;
use Gotenberg\Stream;
use Catlyn\Config;

/**
 * @internal
 */
class GotenbergHelper
{
    private static bool $validPing = false;

    /**
     *
     * @throws Exception
     */
    public static function isAvailable(): bool
    {
        if (self::$validPing) {
            return true;
        }

        if (!class_exists(GotenbergAPI::class, true)) {
            return false;
        }

        $request = null;

        /** @var GotenbergAPI|object $chrome */
        $chrome = GotenbergAPI::chromium(Config::getSystemConfiguration('gotenberg')['base_url']);
        if (method_exists($chrome, 'html')) {
            // gotenberg/gotenberg-php API Client v1
            $request = $chrome->html(Stream::string('dummy.html', '<body></body>'));
        } elseif (method_exists($chrome, 'screenshot')) {
            $request = $chrome->screenshot()->html(Stream::string('dummy.html', '<body></body>'));
        }

        if ($request) {
            try {
                GotenbergAPI::send($request);
                self::$validPing = true;

                return true;
            } catch (Exception $e) {
                // nothing to do
            }
        }

        return false;
    }
}
