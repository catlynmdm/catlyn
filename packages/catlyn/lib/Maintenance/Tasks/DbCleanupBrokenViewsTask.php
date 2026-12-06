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

namespace Catlyn\Maintenance\Tasks;

use Doctrine\DBAL\Connection;
use Exception;
use Catlyn\Maintenance\TaskInterface;
use Psr\Log\LoggerInterface;

/**
 * @internal
 */
class DbCleanupBrokenViewsTask implements TaskInterface
{
    private Connection $db;

    private LoggerInterface $logger;

    public function __construct(Connection $db, LoggerInterface $logger)
    {
        $this->db = $db;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        $tables = $this->db->fetchAllAssociative('SHOW FULL TABLES');
        foreach ($tables as $table) {
            reset($table);
            $name = current($table);
            $type = next($table);

            if ($type === 'VIEW') {
                try {
                    $createStatement = $this->db->fetchAssociative('SHOW FIELDS FROM '.$name);
                } catch (Exception $e) {
                    if (str_contains($e->getMessage(), 'references invalid table')) {
                        $this->logger->error('view '.$name.' seems to be a broken one, it will be removed');
                        $this->logger->error('error message was: '.$e->getMessage());

                        $this->db->executeQuery('DROP VIEW '.$name);
                    } else {
                        $this->logger->error((string) $e);
                    }
                }
            }
        }
    }
}
