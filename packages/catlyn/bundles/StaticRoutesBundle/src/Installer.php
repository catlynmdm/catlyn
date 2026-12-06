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

namespace Catlyn\Bundle\StaticRoutesBundle;

use Catlyn\Extension\Bundle\Installer\SettingsStoreAwareInstaller;
use Catlyn\Model\Tool\SettingsStore;

/**
 * @internal
 */
class Installer extends SettingsStoreAwareInstaller
{
    protected const SETTINGS_STORE_SCOPE = 'catlyn_staticroutes';

    protected const USER_PERMISSION_CATEGORY = 'Catlyn Static Routes Bundle';

    protected const USER_PERMISSIONS = [
        'routes',
    ];

    public function install(): void
    {
        $this->addUserPermission();
        parent::install();
    }

    public function uninstall(): void
    {
        $this->removeUserPermission();
        $this->removeRoutesFromSettingsStore();
        parent::uninstall();
    }

    private function addUserPermission(): void
    {
        $db = \Catlyn\Db::get();

        foreach (self::USER_PERMISSIONS as $permission) {
            $db->insert('users_permission_definitions', [
                $db->quoteSingleIdentifier('key') => $permission,
                $db->quoteSingleIdentifier('category') => self::USER_PERMISSION_CATEGORY,
            ]);
        }
    }

    private function removeUserPermission(): void
    {
        $db = \Catlyn\Db::get();

        foreach (self::USER_PERMISSIONS as $permission) {
            $db->delete('users_permission_definitions', [
                $db->quoteSingleIdentifier('key') => $permission,
            ]);
        }
    }

    private function removeRoutesFromSettingsStore(): void
    {
        $staticRoutes = SettingsStore::getIdsByScope(self::SETTINGS_STORE_SCOPE);
        if (!empty($staticRoutes)) {
            foreach ($staticRoutes as $staticRoute) {
                SettingsStore::delete($staticRoute, self::SETTINGS_STORE_SCOPE);
            }
        }
    }
}
