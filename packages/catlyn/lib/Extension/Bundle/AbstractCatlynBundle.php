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

namespace Catlyn\Extension\Bundle;

use Catlyn;
use Symfony\Component\HttpKernel\Bundle\Bundle;

abstract class AbstractCatlynBundle extends Bundle implements CatlynBundleInterface
{
    /**
     * @deprecated
     */
    protected static ?CatlynBundleManager $bundleManager = null;

    public function getNiceName(): string
    {
        return $this->getName();
    }

    public function getDescription(): string
    {
        return '';
    }

    public function getVersion(): string
    {
        return '';
    }

    public function getInstaller(): ?Installer\InstallerInterface
    {
        return null;
    }

    public static function isInstalled(): bool
    {
        $bundleManager = Catlyn::getContainer()->get(CatlynBundleManager::class);
        static::$bundleManager = $bundleManager; // @TODO: compatibility layer to be removed in Catlyn 12
        $bundle = $bundleManager->getActiveBundle(static::class, false);

        return $bundleManager->isInstalled($bundle);
    }
}
