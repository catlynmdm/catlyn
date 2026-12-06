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
use Catlyn\Model\Tool\SettingsStore;

/**
 * Granting Word export permission for translation permission!
 */
final class Version20230111074323 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Grant Word export permission to those who already had "translation" permission, due Word export functionalities being moved out to be Standalone from Core Translation';
    }

    public function up(Schema $schema): void
    {
        if (!SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\WordExportBundle\\CatlynWordExportBundle', 'catlyn')) {
            SettingsStore::set('BUNDLE_INSTALLED__Catlyn\\Bundle\\WordExportBundle\\CatlynWordExportBundle', true, SettingsStore::TYPE_BOOLEAN, 'catlyn');
        }

        // Append to the comma separated list whenever the permissions text field has 'translation' but not already word_export
        $this->addSql("INSERT INTO `users_permission_definitions` (`key`, `category`) VALUES ('word_export', 'Catlyn Word Export Bundle') ON DUPLICATE KEY UPDATE `category` = 'Catlyn Word Export Bundle';");

        $this->addSql('UPDATE `users` SET `permissions`=CONCAT(`permissions`, \',word_export\') WHERE `permissions` REGEXP \'(?:^|,)translations(?:$|,)\'');

        $this->warnIf(
            null !== SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\WordExportBundle\\CatlynWordExportBundle', 'catlyn'),
            'Please make sure to enable the Catlyn\\Bundle\\WordExportBundle\\CatlynWordExportBundle manually in config/bundles.php'
        );
    }

    public function down(Schema $schema): void
    {
        if (SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\WordExportBundle\\CatlynWordExportBundle', 'catlyn')) {
            SettingsStore::delete('BUNDLE_INSTALLED__Catlyn\\Bundle\\WordExportBundle\\CatlynWordExportBundle', 'catlyn');
        }

        // Replace to remove permission when the comma is suffixed (eg. first of the list or any order)
        $this->addSql('UPDATE `users` SET `permissions`=REGEXP_REPLACE(`permissions`, \'(?:^|,)word_export(?:^|,)\', \'\') WHERE `permissions` REGEXP \'(?:^|,)word_export(?:$|,)\'');

        $this->addSql("DELETE FROM `users_permission_definitions` WHERE `key` = 'word_export'");

        $this->write('Please deactivate the Catlyn\\Bundle\\WordExportBundle\\CatlynWordExportBundle manually in config/bundles.php');
    }
}
