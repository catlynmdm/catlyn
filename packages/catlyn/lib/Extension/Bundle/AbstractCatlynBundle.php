<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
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
