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
 * Seo will be enabled by default
 */
final class Version20221216140012 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        if (!SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle', 'catlyn')) {
            SettingsStore::set('BUNDLE_INSTALLED__Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle', true, SettingsStore::TYPE_BOOLEAN, 'catlyn');
        }

        // updating description  of permissions
        $this->addSql("UPDATE `users_permission_definitions` SET `category` = 'Catlyn Seo Bundle' WHERE `key` IN('robots.txt', 'seo_document_editor', 'http_errors')");

        $this->warnIf(
            null !== SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle', 'catlyn'),
            'Please make sure to enable the Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle manually in config/bundles.php'
        );
    }

    public function down(Schema $schema): void
    {
        if (SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle', 'catlyn')) {
            SettingsStore::delete('BUNDLE_INSTALLED__Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle', 'catlyn');
        }

        // restoring the permission
        $this->addSql("UPDATE `users_permission_definitions` SET `category` = '' WHERE `key` IN('robots.txt', 'seo_document_editor', 'http_errors')");

        $this->write('Please deactivate the Catlyn\\Bundle\\SeoBundle\\CatlynSeoBundle manually in config/bundles.php');
    }
}
