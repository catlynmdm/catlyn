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

namespace Catlyn\Bundle\CoreBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Catlyn\Config;

final class Version20221025165133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename settings.yml to settings.yaml';
    }

    public function up(Schema $schema): void
    {
        $this->renameSystemFileExtension('yml', 'yaml');
    }

    public function down(Schema $schema): void
    {
        $this->renameSystemFileExtension('yaml', 'yml');
    }

    private function renameSystemFileExtension(string $fromExtension, string $toExtension): void
    {
        $file = Config::locateConfigFile('system.' . $fromExtension);
        if (file_exists($file)) {
            $pathParts = pathinfo($file);
            rename($file, $pathParts['dirname'] . '/' . $pathParts['filename'] . '.' . $toExtension);
        }
    }
}
