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
 * UUID bundle will be enabled by default will be enabled by default
 */
final class Version20230113165612 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enable UUID bundle if if not enabled already';
    }

    public function up(Schema $schema): void
    {
        if (!SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\UuidBundle\\CatlynUuidBundle', 'catlyn')) {
            SettingsStore::set('BUNDLE_INSTALLED__Catlyn\\Bundle\\UuidBundle\\CatlynUuidBundle', true, SettingsStore::TYPE_BOOLEAN, 'catlyn');
        }

        $this->warnIf(
            null !== SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\UuidBundle\\CatlynUuidBundle', 'catlyn'),
            'Please make sure to enable the Catlyn\\Bundle\\UuidBundle\\CatlynUuidBundle manually in config/bundles.php'
        );
    }

    public function down(Schema $schema): void
    {
        if (SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\UuidBundle\\CatlynUuidBundle', 'catlyn')) {
            SettingsStore::delete('BUNDLE_INSTALLED__Catlyn\\Bundle\\UuidBundle\\CatlynUuidBundle', 'catlyn');
        }
        $this->write('Please deactivate the Catlyn\\Bundle\\UuidBundle\\CatlynUuidBundle manually in config/bundles.php');
    }
}
