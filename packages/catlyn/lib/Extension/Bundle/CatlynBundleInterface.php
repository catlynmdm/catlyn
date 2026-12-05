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

use Catlyn\Extension\Bundle\Installer\InstallerInterface;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

interface CatlynBundleInterface extends BundleInterface
{
    /**
     * Bundle name as shown in extension manager
     *
     */
    public function getNiceName(): string;

    /**
     * Bundle description as shown in extension manager
     *
     */
    public function getDescription(): string;

    /**
     * Bundle version as shown in extension manager
     *
     */
    public function getVersion(): string;

    /**
     * If the bundle has an installation routine, an installer is responsible of handling installation related tasks
     *
     */
    public function getInstaller(): ?InstallerInterface;
}
