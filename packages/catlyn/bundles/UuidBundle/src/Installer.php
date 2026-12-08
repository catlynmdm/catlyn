<?php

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

namespace Catlyn\Bundle\UuidBundle;

use Catlyn\Extension\Bundle\Installer\SettingsStoreAwareInstaller;

class Installer extends SettingsStoreAwareInstaller
{
    public function install(): void
    {
        $this->installDatabaseTable();
        parent::install();
    }

    /** install.sql already has the latest table, so installing marks the migrations as done */
    public function getLastMigrationVersionClassName(): ?string
    {
        return Migrations\Version20230203160742::class;
    }

    public function uninstall(): void
    {
        $this->uninstallDatabaseTable();
        parent::uninstall();
    }

    private function runSqlQueries(array $sqlFileNames): void
    {
        $sqlPath = __DIR__ . '/Resources/';
        $db = \Catlyn\Db::get();

        foreach ($sqlFileNames as $fileName) {
            $statement = file_get_contents($sqlPath.$fileName);
            $db->executeQuery($statement);
        }
    }

    protected function installDatabaseTable(): void
    {
        $this->runSqlQueries(['install/install.sql']);
    }

    protected function uninstallDatabaseTable(): void
    {
        $this->runSqlQueries(['uninstall/uninstall.sql']);
    }
}
