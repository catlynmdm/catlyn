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

final class Version20230406113010 extends AbstractMigration
{
    protected const USER_PERMISSION_CATEGORY = 'Catlyn Newsletter Bundle';

    protected const USER_PERMISSION = 'newsletters';

    public function getDescription(): string
    {
        return 'Install newsletter bundle by default if it was in use';
    }

    public function up(Schema $schema): void
    {
        $db = \Catlyn\Db::get();

        // check if there are any existing newsletters, if found, it was in use and we activate bundle by default
        $newsletters = $db->fetchFirstColumn('SELECT id FROM documents WHERE type = ?', ['newsletter']);
        if (!$newsletters) {
            return;
        }

        $this->addSql(
            sprintf(
                'INSERT IGNORE INTO `users_permission_definitions` (`key`, `category`) VALUES (\'%s\', \'%s\');',
                self::USER_PERMISSION, self::USER_PERMISSION_CATEGORY
            )
        );

        $this->addSql('UPDATE users SET permissions = CONCAT(permissions, \',' . self::USER_PERMISSION . '\') WHERE `permissions` REGEXP \'(?:^|,)emails(?:$|,)\'');

        if (!SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\NewsletterBundle\\CatlynNewsletterBundle', 'catlyn')) {
            SettingsStore::set('BUNDLE_INSTALLED__Catlyn\\Bundle\\NewsletterBundle\\CatlynNewsletterBundle', true, SettingsStore::TYPE_BOOLEAN, 'catlyn');
        }

        $this->warnIf(
            null !== SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\NewsletterBundle\\CatlynNewsletterBundle', 'catlyn'),
            'Please make sure to enable the Catlyn\\Bundle\\NewsletterBundle\\CatlynNewsletterBundle manually in config/bundles.php'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE `users` SET `permissions`=REGEXP_REPLACE(`permissions`, \'(?:^|,)' . self::USER_PERMISSION . '(?:^|,)\', \'\') WHERE `permissions` REGEXP \'(?:^|,)' . self::USER_PERMISSION . '(?:$|,)\'');

        $this->addSql(sprintf('DELETE FROM users_permission_definitions WHERE `key` = \'%s\';', self::USER_PERMISSION));

        if (SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\NewsletterBundle\\CatlynNewsletterBundle', 'catlyn')) {
            SettingsStore::delete('BUNDLE_INSTALLED__Catlyn\\Bundle\\NewsletterBundle\\CatlynNewsletterBundle', 'catlyn');
        }

        $this->write('Please deactivate the Catlyn\\Bundle\\NewsletterBundle\\CatlynNewsletterBundle manually in config/bundles.php');
    }
}
