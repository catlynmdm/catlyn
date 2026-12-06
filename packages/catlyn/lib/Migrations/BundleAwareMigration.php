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

namespace Catlyn\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Catlyn;
use Catlyn\Extension\Bundle\CatlynBundleInterface;

abstract class BundleAwareMigration extends AbstractMigration
{
    abstract protected function getBundleName(): string;

    protected function checkBundleInstalled(): bool
    {
        $bundle = Catlyn::getKernel()->getBundle($this->getBundleName());
        if ($bundle instanceof CatlynBundleInterface) {
            $installer = $bundle->getInstaller();
            $this->skipIf($installer && !$installer->isInstalled(), 'Bundle not installed.');
        }

        return true;
    }

    public function preUp(Schema $schema): void
    {
        $this->checkBundleInstalled();
        parent::preUp($schema);
    }

    public function preDown(Schema $schema): void
    {
        $this->checkBundleInstalled();
        parent::preDown($schema);
    }
}
