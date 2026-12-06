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

namespace Catlyn\Tool;

use League\Flysystem\FilesystemOperator;
use Catlyn;
use Psr\Container\ContainerInterface;

/**
 * @internal
 */
class Storage
{
    private ContainerInterface $locator;

    public function __construct(ContainerInterface $locator)
    {
        $this->locator = $locator;
    }

    public function getStorage(string $name): FilesystemOperator
    {
        return $this->locator->get(sprintf('catlyn.%s.storage', $name));
    }

    public static function get(string $name): FilesystemOperator
    {
        $storage = Catlyn::getContainer()->get(self::class);

        return $storage->getStorage($name);
    }
}
