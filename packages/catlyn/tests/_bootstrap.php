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
