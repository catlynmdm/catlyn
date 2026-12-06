<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206000000 extends AbstractMigration
{
    public const UP = [
        'CREATE TABLE IF NOT EXISTS `vezo_pim_class_config` (
            `class_id` VARCHAR(50) NOT NULL,
            `config` JSON NOT NULL,
            `modification_date` INT UNSIGNED NOT NULL,
            `user_modification` INT UNSIGNED NULL,
            PRIMARY KEY (`class_id`)
        ) DEFAULT CHARSET=utf8mb4',
    ];

    public const DOWN = [
        'DROP TABLE IF EXISTS `vezo_pim_class_config`',
    ];

    public function getDescription(): string
    {
        return 'Product workspace: per-class configuration';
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
