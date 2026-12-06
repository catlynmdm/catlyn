<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle;

use Catlyn\Db;
use Catlyn\Extension\Bundle\Installer\SettingsStoreAwareInstaller;
use Vezo\PimWorkspaceBundle\Migrations\Version20261206000000;
use Vezo\PimWorkspaceBundle\Migrations\Version20261206120000;
use Vezo\PimWorkspaceBundle\Migrations\Version20261207000000;
use Vezo\PimWorkspaceBundle\Migrations\Version20261208000000;
use Vezo\PimWorkspaceBundle\Migrations\Version20261209000000;
use Vezo\PimWorkspaceBundle\Security\Permissions;

class Installer extends SettingsStoreAwareInstaller
{
    /** Migrations up to this one are covered by install(); newer ones run via doctrine:migrations:migrate. */
    public function getLastMigrationVersionClassName(): ?string
    {
        return Version20261209000000::class;
    }

    public function install(): void
    {
        $db = Db::get();
        foreach ([...Version20261206000000::UP, ...Version20261206120000::UP, ...Version20261207000000::UP, ...Version20261208000000::UP, ...Version20261209000000::UP] as $sql) {
            $db->executeStatement($sql);
        }

        foreach (Permissions::ALL as $key) {
            $db->executeStatement(
                'INSERT IGNORE INTO users_permission_definitions (`key`, `category`) VALUES (?, ?)',
                [$key, Permissions::CATEGORY]
            );
        }

        parent::install();
    }

    public function uninstall(): void
    {
        $db = Db::get();
        foreach ([...Version20261209000000::DOWN, ...Version20261208000000::DOWN, ...Version20261207000000::DOWN, ...Version20261206120000::DOWN, ...Version20261206000000::DOWN] as $sql) {
            $db->executeStatement($sql);
        }
        foreach (Permissions::ALL as $key) {
            $db->executeStatement('DELETE FROM users_permission_definitions WHERE `key` = ?', [$key]);
        }

        parent::uninstall();
    }

    public function needsReloadAfterInstall(): bool
    {
        return true;
    }
}
