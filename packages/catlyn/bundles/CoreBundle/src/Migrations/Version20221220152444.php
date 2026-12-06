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
 * Set installed if not set yet
 */
final class Version20221220152444 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Checks if Web2Print is installed in Settingsstore';
    }

    public function up(Schema $schema): void
    {
        $enableBundle = false;
        if (!SettingsStore::get('BUNDLE_INSTALLED__Catlyn\\Bundle\\WebToPrintBundle\\CatlynWebToPrintBundle', 'catlyn')) {
            // remove enableInDefaultView setting
            $settings = SettingsStore::get('web_to_print', 'catlyn_web_to_print');
            if ($settings) {
                $data = json_decode($settings->getData(), true);

                if (isset($data['enableInDefaultView'])) {
                    $enableBundle = $data['enableInDefaultView'];
                    unset($data['enableInDefaultView']);
                    $data = json_encode($data);
                    SettingsStore::set('web_to_print', $data, SettingsStore::TYPE_STRING, 'catlyn_web_to_print');
                }
            }

            // updating description  of permissions
            $this->addSql("UPDATE `users_permission_definitions` SET `category` = 'Catlyn Web2Print Bundle' WHERE `key` = 'web2print_settings'");

            SettingsStore::set('BUNDLE_INSTALLED__Catlyn\\Bundle\\WebToPrintBundle\\CatlynWebToPrintBundle', $enableBundle, SettingsStore::TYPE_BOOLEAN, 'catlyn');
        }

        $this->warnIf(
            $enableBundle,
            'Please make sure to enable the Catlyn\\Bundle\\WebToPrintBundle\\CatlynWebToPrintBundle manually in config/bundles.php'
        );
    }

    public function down(Schema $schema): void
    {
        // restoring the permission
        $this->addSql("UPDATE `users_permission_definitions` SET `category` = '' WHERE `key` = 'web2print_settings'");
        // restoring the enableInDefaultView might be with wrong value
        SettingsStore::delete('BUNDLE_INSTALLED__Catlyn\\Bundle\\WebToPrintBundle\\CatlynWebToPrintBundle', 'catlyn');
        $settings = SettingsStore::get('web_to_print', 'catlyn_web_to_print');

        if ($settings) {
            $data = json_decode($settings->getData(), true);
            if (!isset($data['enableInDefaultView'])) {
                // we do not know the original value so we set it to false
                $data['enableInDefaultView'] = false;
                $data = json_encode($data);
                SettingsStore::set('web_to_print', $data, SettingsStore::TYPE_STRING, 'catlyn_web_to_print');
            }
        }
        // always warn
        $this->warnIf(
            true,
            "Please check your Web2Print settings and permissions. The 'Enable Web2Print documents in default documents view' will be disabled"
        );
        $this->write('Please deactivate the Catlyn\\Bundle\\WebToPrintBundle\\CatlynWebToPrintBundle manually in config/bundles.php');
    }
}
