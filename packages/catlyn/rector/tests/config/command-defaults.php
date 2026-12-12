<?php

declare(strict_types=1);

// only the Catlyn rules of symfony-7.php: the Symfony sets depend on the installed versions
use Catlyn\Rector\CommandDefaultsToAttributeRector;
use Catlyn\Rector\MessageHandlerInterfaceToAttributeRector;
use Rector\Config\RectorConfig;

require_once __DIR__ . '/../../src/CommandDefaultsToAttributeRector.php';
require_once __DIR__ . '/../../src/MessageHandlerInterfaceToAttributeRector.php';

return RectorConfig::configure()->withRules([CommandDefaultsToAttributeRector::class, MessageHandlerInterfaceToAttributeRector::class]);
