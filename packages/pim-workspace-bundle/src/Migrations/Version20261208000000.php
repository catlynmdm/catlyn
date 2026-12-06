<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208000000 extends AbstractMigration
{
    public const UP = [
        'CREATE TABLE IF NOT EXISTS `vezo_pim_job` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `type` VARCHAR(50) NOT NULL,
            `user_id` INT UNSIGNED NOT NULL,
            `class_id` VARCHAR(50) NULL,
            `label` VARCHAR(255) NOT NULL,
            `status` VARCHAR(20) NOT NULL,
            `total` INT UNSIGNED NOT NULL DEFAULT 0,
            `processed` INT UNSIGNED NOT NULL DEFAULT 0,
            `failed` INT UNSIGNED NOT NULL DEFAULT 0,
            `payload` JSON NOT NULL,
            `result` JSON NULL,
            `created` INT UNSIGNED NOT NULL,
            `finished` INT UNSIGNED NULL,
            PRIMARY KEY (`id`),
            KEY `user_created` (`user_id`, `created`)
        ) DEFAULT CHARSET=utf8mb4',
    ];

    public const DOWN = ['DROP TABLE IF EXISTS `vezo_pim_job`'];

    public function getDescription(): string
    {
        return 'Product workspace: background jobs';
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
