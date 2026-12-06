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
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20230222075502 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Install google marketing bundle by default';
    }

    public function up(Schema $schema): void
    {
        if (!SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\GoogleMarketingBundle\\CatlynGoogleMarketingBundle', 'catlyn')) {
            SettingsStore::set('BUNDLE_INSTALLED__Catlyn\\Bundle\\GoogleMarketingBundle\\CatlynGoogleMarketingBundle', true, SettingsStore::TYPE_BOOLEAN, 'catlyn');
        }

        $this->addSql("INSERT IGNORE INTO `users_permission_definitions` (`key`, `category`) VALUES ('google_marketing', 'Catlyn Google Marketing Bundle')");

        // Append to the comma separated list whenever the permissions text field has 'system_settings' but not already google_marketing
        $this->addSql('UPDATE users SET permissions = CONCAT(permissions, \',google_marketing\') WHERE `permissions` REGEXP \'(?:^|,)system_settings(?:$|,)\'');

        $this->warnIf(
            null !== SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\GoogleMarketingBundle\\CatlynGoogleMarketingBundle', 'catlyn'),
            'Please make sure to enable the Catlyn\\Bundle\\GoogleMarketingBundle\\CatlynGoogleMarketingBundle manually in config/bundles.php'
        );
    }

    public function down(Schema $schema): void
    {
        if (SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\GoogleMarketingBundle\\CatlynGoogleMarketingBundle', 'catlyn')) {
            SettingsStore::delete('BUNDLE_INSTALLED__Catlyn\\Bundle\\GoogleMarketingBundle\\CatlynGoogleMarketingBundle', 'catlyn');
        }

        $this->addSql('UPDATE `users` SET `permissions`=REGEXP_REPLACE(`permissions`, \'(?:^|,)google_marketing(?:^|,)\', \'\') WHERE `permissions` REGEXP \'(?:^|,)google_marketing(?:$|,)\'');

        $this->addSql("DELETE FROM `users_permission_definitions` WHERE `key` = 'google_marketing'");

        $this->write('Please deactivate the Catlyn\\Bundle\\GoogleMarketingBundle\\CatlynGoogleMarketingBundle manually in config/bundles.php');
    }
}
