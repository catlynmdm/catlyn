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
use Catlyn;
use Symfony\Component\Filesystem\Filesystem;

final class Version20230525131748 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Move config folders with content to new folders';
    }

    public function up(Schema $schema): void
    {
        $this->renameConfigFolder(['image-thumbnails', 'video-thumbnails'], '-', '_');

        $folders = [
            'custom-reports' => 'custom_reports',
            'document-types' => 'document_types',
            'web-to-print' => 'web_to_print',
            'predefined-properties' => 'predefined_properties',
            'predefined-asset-metadata' => 'predefined_asset_metadata',
            'custom-views' => 'custom_views',
            'object-custom-layouts' => 'object_custom_layouts',
        ];

        $this->moveConfigFromFolders($folders);
    }

    public function down(Schema $schema): void
    {
        $this->renameConfigFolder(['image_thumbnails', 'video_thumbnails'], '_', '-');

        $folders = [
            'custom_reports' => 'custom-reports',
            'document_types' => 'document-types',
            'web_to_print' => 'web-to-print',
            'predefined_properties' => 'predefined-properties',
            'predefined_asset_metadata' => 'predefined-asset-metadata',
            'custom_views' => 'custom-views',
            'object_custom_layouts' => 'object-custom-layouts',
        ];

        $this->moveConfigFromFolders($folders);
    }

    private function renameConfigFolder(array $folders, string $search, string $replace): void
    {
        $configDir = Catlyn::getContainer()->getParameter('kernel.project_dir') . '/var/config/';
        foreach ($folders as $folder) {
            if (is_dir($configDir . $folder)) {
                rename($configDir . $folder, $configDir . str_replace($search, $replace, $folder));
            }
        }
    }

    private function moveConfigFromFolders(array $folders): void
    {
        $configDir = Catlyn::getContainer()->getParameter('kernel.project_dir') . '/var/config/';
        $filesystem = new Filesystem();
        foreach ($folders as $srcFolder => $targetFolder) {
            $configFolder = $configDir . $srcFolder;
            if (is_dir($configFolder)) {
                $newConfigFolder = $configDir . $targetFolder;
                if (!is_dir($newConfigFolder)) {
                    $filesystem->mkdir($newConfigFolder);
                }

                $files = array_diff(scandir($configFolder), ['.', '..']);
                foreach ($files as $file) {
                    rename($configFolder . '/' . $file, $newConfigFolder . '/' . $file);
                }

                rmdir($configFolder);
            }
        }
    }
}
