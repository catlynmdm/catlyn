<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207000000 extends AbstractMigration
{
    public const UP = [
        'CREATE TABLE IF NOT EXISTS `vezo_pim_channel` (
            `code` VARCHAR(50) NOT NULL,
            `name` VARCHAR(100) NOT NULL,
            `icon` VARCHAR(255) NULL,
            `locales` JSON NOT NULL,
            `sort` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`code`)
        ) DEFAULT CHARSET=utf8mb4',
        "INSERT IGNORE INTO `vezo_pim_channel` (`code`, `name`, `locales`, `sort`) VALUES ('default', 'Default', '[]', 0)",
        'CREATE TABLE IF NOT EXISTS `vezo_pim_completeness_rule` (
            `class_id` VARCHAR(50) NOT NULL,
            `channel` VARCHAR(50) NOT NULL,
            `locale` VARCHAR(10) NOT NULL,
            `fields` JSON NOT NULL,
            PRIMARY KEY (`class_id`, `channel`, `locale`)
        ) DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS `vezo_pim_completeness` (
            `object_id` INT UNSIGNED NOT NULL,
            `channel` VARCHAR(50) NOT NULL,
            `locale` VARCHAR(10) NOT NULL,
            `class_id` VARCHAR(50) NOT NULL,
            `score` TINYINT UNSIGNED NOT NULL,
            `missing` JSON NOT NULL,
            `updated` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`object_id`, `channel`, `locale`),
            KEY `class_score` (`class_id`, `channel`, `locale`, `score`)
        ) DEFAULT CHARSET=utf8mb4',
    ];

    public const DOWN = [
        'DROP TABLE IF EXISTS `vezo_pim_completeness`',
        'DROP TABLE IF EXISTS `vezo_pim_completeness_rule`',
        'DROP TABLE IF EXISTS `vezo_pim_channel`',
    ];

    public function getDescription(): string
    {
        return 'Product workspace: channels and completeness';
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
