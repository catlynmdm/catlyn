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

// Rector set that renames Pimcore 11.5 names to Catlyn names in a project's PHP code:
// classes, interfaces, traits and namespaces (also in docblocks, use statements and ::class),
// methods, properties and constants that had "Pimcore" in their name, the PIMCORE_* constants,
// and the Pimcore names in strings (service ids, routes, config keys, templates, attributes).
//
//   composer require --dev rector/rector
//   vendor/bin/rector process src --config vendor/catlyn/catlyn/rector/pimcore-to-catlyn.php --dry-run
//
// Generated data object classes (Pimcore\Model\DataObject\Product) are renamed by namespace.
// The names come from the rename map shared with the database
// migration (bin/console catlyn:migrate:from-pimcore) and vendor/bin/catlyn-migrate-project.

use Catlyn\Migration\Pimcore\RenameMap;
use Catlyn\Rector\PimcoreClassNameRector;
use Catlyn\Rector\PimcoreMemberNameRector;
use Catlyn\Rector\PimcoreNamesInStringsRector;
use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\ConstFetch\RenameConstantRector;

foreach (['RenameMap', 'TextRewriteResult', 'TextRewriter'] as $class) {
    require_once __DIR__ . '/../lib/Migration/Pimcore/' . $class . '.php';
}
foreach (['PimcoreClassNameRector', 'PimcoreMemberNameRector', 'PimcoreNamesInStringsRector'] as $class) {
    require_once __DIR__ . '/src/' . $class . '.php';
}

return RectorConfig::configure()
    ->withConfiguredRule(RenameConstantRector::class, RenameMap::default()->environmentVariables())
    ->withRules([
        PimcoreClassNameRector::class,
        PimcoreMemberNameRector::class,
        PimcoreNamesInStringsRector::class,
    ]);
