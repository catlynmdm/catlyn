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

// Rector configuration for the Symfony 6.4 => 7.4 changes in a project's own PHP code. Run it after
// pimcore-to-catlyn.php, when "composer update" has installed Catlyn (the Symfony and Doctrine
// rules are chosen from the versions that are installed):
//
//   vendor/bin/rector process src tests --config vendor/catlyn/catlyn/rector/symfony-7.php
//
// It adds the return types Symfony 7 requires (Command::execute(): int and others), turns
// annotations into attributes, moves static $defaultName / $defaultDescription of commands into
// #[AsCommand] and replaces MessageHandlerInterface with #[AsMessageHandler]. The rule that turns Twig extensions into attribute classes is skipped: such an
// extension fails while config/services.yaml still tags it "twig.extension"
// (Twig\Environment::addExtension(): Argument #1 must be of type ExtensionInterface).
// A project of yours can copy this file to change it, for example ->withSkip([...]) for a folder
// with code that cannot be loaded.

use Catlyn\Rector\CommandDefaultsToAttributeRector;
use Catlyn\Rector\MessageHandlerInterfaceToAttributeRector;
use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\ClassMethod\AddReturnTypeDeclarationBasedOnParentClassMethodRector;

require_once __DIR__ . '/src/CommandDefaultsToAttributeRector.php';
require_once __DIR__ . '/src/MessageHandlerInterfaceToAttributeRector.php';

return RectorConfig::configure()
    ->withComposerBased(symfony: true, doctrine: true)
    ->withAttributesSets(symfony: true, doctrine: true)
    ->withSkip([
        'Rector\Symfony\Symfony73\Rector\Class_\GetFiltersAndFunctionsToAsTwigAttributeRector',
    ])
    ->withRules([
        AddReturnTypeDeclarationBasedOnParentClassMethodRector::class,
        CommandDefaultsToAttributeRector::class,
        MessageHandlerInterfaceToAttributeRector::class,
    ]);
