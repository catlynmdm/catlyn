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

namespace Catlyn;

use Doctrine\DBAL\Connection;
use Catlyn;

class Db
{
    public static function getConnection(): Connection
    {
        return self::get();
    }

    public static function reset(): Connection
    {
        self::close();

        return self::get();
    }

    public static function get(): Connection
    {
        /** @var Connection $db */
        $db = Catlyn::getContainer()->get('doctrine.dbal.default_connection');

        return $db;
    }

    public static function close(): void
    {
        $db = Catlyn::getContainer()->get('doctrine.dbal.default_connection');
        $db->close();
    }
}
