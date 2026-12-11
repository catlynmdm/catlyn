<?php

declare(strict_types=1);

// the monorepo's vendor, or the package's own when it is checked out alone
foreach ([__DIR__ . '/../../../../vendor/autoload.php', __DIR__ . '/../../vendor/autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;

        return;
    }
}

throw new RuntimeException('Run composer install first.');
