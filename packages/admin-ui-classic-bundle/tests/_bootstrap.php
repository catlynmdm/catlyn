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

// Reuse the core test bootstrap and helpers (fresh database per run).
require_once __DIR__ . '/../../catlyn/tests/Support/Util/Autoloader.php';
require_once __DIR__ . '/../../catlyn/tests/_bootstrap.php';

\Catlyn\Tests\Support\Util\Autoloader::addNamespace('Catlyn\Bundle\AdminBundle\Tests', __DIR__);
