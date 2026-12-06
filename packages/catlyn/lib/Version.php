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

namespace Catlyn;

use Composer\InstalledVersions;
use OutOfBoundsException;

/**
 * @internal
 */
final class Version
{
    const PACKAGE_NAME = 'catlyn/catlyn';

    private const PLATFORM_VERSION_PACKAGE_NAME = 'catlyn/platform-version';

    private const MAJOR_VERSION = 1;

    public static function getMajorVersion(): int
    {
        return self::MAJOR_VERSION;
    }

    public static function getVersion(): string
    {
        return InstalledVersions::getPrettyVersion(self::PACKAGE_NAME);
    }

    public static function getRevision(): string
    {
        return InstalledVersions::getReference(self::PACKAGE_NAME);
    }

    public static function getPlatformVersion(): ?string
    {
        try {
            return InstalledVersions::getPrettyVersion(self::PLATFORM_VERSION_PACKAGE_NAME);
        } catch (OutOfBoundsException $e) {
            return null;
        }
    }
}
