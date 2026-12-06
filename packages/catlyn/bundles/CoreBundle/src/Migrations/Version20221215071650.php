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
 * Checking if glossary tables already exist
 */
final class Version20221215071650 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'In case the glossary table already exists, it marks the GlossaryBundle as installed';
    }

    public function up(Schema $schema): void
    {
        if (!SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\GlossaryBundle\\CatlynGlossaryBundle', 'catlyn')) {
            SettingsStore::set('BUNDLE_INSTALLED__Catlyn\\Bundle\\GlossaryBundle\\CatlynGlossaryBundle', true, SettingsStore::TYPE_BOOLEAN, 'catlyn');
        }

        // updating description  of permissions
        $this->addSql("UPDATE `users_permission_definitions` SET `category` = 'Catlyn Glossary Bundle' WHERE `key` = 'glossary'");

        $this->warnIf(
            null !== SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\GlossaryBundle\\CatlynGlossaryBundle', 'catlyn'),
            'Please make sure to enable the Catlyn\\Bundle\\GlossaryBundle\\CatlynGlossaryBundle manually in config/bundles.php'
        );
    }

    public function down(Schema $schema): void
    {
        if (SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\GlossaryBundle\\CatlynGlossaryBundle', 'catlyn')) {
            SettingsStore::delete('BUNDLE_INSTALLED__Catlyn\\Bundle\\GlossaryBundle\\CatlynGlossaryBundle', 'catlyn');
        }

        // restoring the permission
        $this->addSql("UPDATE `users_permission_definitions` SET `category` = '' WHERE `key` = 'glossary'");

        $this->write('Please deactivate the Catlyn\\Bundle\\GlossaryBundle\\CatlynGlossaryBundle manually in config/bundles.php');
    }
}
