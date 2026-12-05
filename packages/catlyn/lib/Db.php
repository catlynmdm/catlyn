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
