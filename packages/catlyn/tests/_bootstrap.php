<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

use Catlyn\Tests\Support\Util\Autoloader;

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    define('CATLYN_PROJECT_ROOT', __DIR__ . '/..');
} elseif (file_exists(__DIR__ . '/../../../../vendor/autoload.php')) {
    define('CATLYN_PROJECT_ROOT', __DIR__ . '/../../../..');
} elseif (getenv('CATLYN_PROJECT_ROOT')) {
    if (file_exists(getenv('CATLYN_PROJECT_ROOT') . '/vendor/autoload.php')) {
        define('CATLYN_PROJECT_ROOT', getenv('CATLYN_PROJECT_ROOT'));
    } else {
        throw new \Exception('Invalid Catlyn project root "' . getenv('CATLYN_PROJECT_ROOT') . '"');
    }
} else {
    throw new \Exception('Unknown configuration! Catlyn project root not found, please set env variable CATLYN_PROJECT_ROOT.');
}

include CATLYN_PROJECT_ROOT . '/vendor/autoload.php';
\Catlyn\Bootstrap::setProjectRoot();
\Catlyn\Bootstrap::bootstrap();

Autoloader::addNamespace('Catlyn\Model\DataObject', __DIR__ . '/_output/var/classes/DataObject');
Autoloader::addNamespace('Catlyn\Tests', __DIR__);

if (!defined('CATLYN_TEST')) {
    define('CATLYN_TEST', true);
}
