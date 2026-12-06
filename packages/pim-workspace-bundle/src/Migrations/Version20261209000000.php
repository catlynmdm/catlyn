<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209000000 extends AbstractMigration
{
    public const UP = [
        'CREATE TABLE IF NOT EXISTS `vezo_pim_dashboard` (
            `user_id` INT UNSIGNED NOT NULL,
            `layout` JSON NOT NULL,
            `modified` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`user_id`)
        ) DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS `vezo_pim_object_source` (
            `object_id` INT UNSIGNED NOT NULL,
            `source` VARCHAR(20) NOT NULL,
            PRIMARY KEY (`object_id`),
            KEY `source` (`source`)
        ) DEFAULT CHARSET=utf8mb4',
        // objects that existed before: no owner means a script or import created them
        "INSERT IGNORE INTO `vezo_pim_object_source` (`object_id`, `source`)
            SELECT `id`, IF(IFNULL(`userOwner`, 0) = 0, 'import', 'admin') FROM `objects` WHERE `type` IN ('object', 'variant')",
    ];

    public const DOWN = [
        'DROP TABLE IF EXISTS `vezo_pim_object_source`',
        'DROP TABLE IF EXISTS `vezo_pim_dashboard`',
    ];

    public function getDescription(): string
    {
        return 'Product workspace: dashboard layouts and object sources';
    }

    public function up(Schema $schema): void
    {
        foreach (self::UP as $sql) {
            $this->addSql($sql);
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::DOWN as $sql) {
            $this->addSql($sql);
        }
    }
}
