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

namespace Catlyn\HttpKernel\CacheWarmer;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * Creates needed catlyn directories when warming up the cache
 *
 * @internal
 */
class MkdirCacheWarmer implements CacheWarmerInterface
{
    private int $mode;

    public function __construct(int $mode = 0775)
    {
        $this->mode = $mode;
    }

    public function isOptional(): bool
    {
        return false;
    }

    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $directories = [
            // var
            CATLYN_CLASS_DIRECTORY,
            CATLYN_CONFIGURATION_DIRECTORY,
            CATLYN_LOG_DIRECTORY,
            CATLYN_SYSTEM_TEMP_DIRECTORY,
        ];

        // Since #12392, CATLYN_CLASS_DEFINITION_WRITABLE = 0 doesn't allow creation in var/classes but is allowed when not set or 1.
        if (true == ($_SERVER['CATLYN_CLASS_DEFINITION_WRITABLE'] ?? true)) {
            $directories[] = CATLYN_CLASS_DEFINITION_DIRECTORY;
        }

        $fs = new Filesystem();
        foreach (array_unique($directories) as $directory) {
            if (!$fs->exists($directory)) {
                $fs->mkdir($directory, $this->mode);
            }
        }

        return [];
    }
}
