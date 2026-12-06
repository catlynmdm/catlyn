<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206120000 extends AbstractMigration
{
    public const UP = [
        'CREATE TABLE IF NOT EXISTS `vezo_pim_view` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `class_id` VARCHAR(50) NOT NULL,
            `user_id` INT UNSIGNED NOT NULL,
            `name` VARCHAR(190) NOT NULL,
            `state` JSON NOT NULL,
            `shared_roles` JSON NOT NULL,
            `class_default` TINYINT(1) NOT NULL DEFAULT 0,
            `creation_date` INT UNSIGNED NOT NULL,
            `modification_date` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`id`),
            KEY `class_user` (`class_id`, `user_id`)
        ) DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS `vezo_pim_view_default` (
            `user_id` INT UNSIGNED NOT NULL,
            `class_id` VARCHAR(50) NOT NULL,
            `view_id` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`user_id`, `class_id`)
        ) DEFAULT CHARSET=utf8mb4',
    ];

    public const DOWN = [
        'DROP TABLE IF EXISTS `vezo_pim_view_default`',
        'DROP TABLE IF EXISTS `vezo_pim_view`',
    ];

    public function getDescription(): string
    {
        return 'Product workspace: saved views';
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
