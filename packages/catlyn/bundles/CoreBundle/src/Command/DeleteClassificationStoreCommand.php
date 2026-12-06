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

namespace Catlyn\Bundle\CoreBundle\Command;

use Exception;
use Catlyn\Cache;
use Catlyn\Console\AbstractCommand;
use Catlyn\Db;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @internal
 */
#[AsCommand(
    name: 'catlyn:classificationstore:delete-store',
    description: 'Delete Classification Store',
    aliases: ['classificationstore:delete-store']
)]
class DeleteClassificationStoreCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this
            ->addArgument('storeId', InputArgument::REQUIRED, 'The store ID to delete')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $storeId = $input->getArgument('storeId');

        if (!is_numeric($storeId)) {
            throw new Exception('Invalid store ID');
        }

        $db = Db::get();

        $tableList = $db->fetchAllAssociative("show tables like 'object_classificationstore_data_%'");
        foreach ($tableList as $table) {
            $theTable = current($table);
            $sql = 'delete from ' . $theTable . ' where keyId In (select id from classificationstore_keys where storeId = ' . $db->quote((string) $storeId) . ')';
            echo $sql . "\n";
            $db->executeQuery($sql);
        }

        $tableList = $db->fetchAllAssociative("show tables like 'object_classificationstore_groups_%'");
        foreach ($tableList as $table) {
            $theTable = current($table);
            $sql = 'delete from ' . $theTable . ' where groupId In (select id from classificationstore_groups where storeId = ' . $db->quote((string) $storeId) . ')';
            echo $sql . "\n";
            $db->executeQuery($sql);
        }

        $sql = 'delete from classificationstore_keys where storeId = ' . $db->quote((string) $storeId);
        echo $sql . "\n";
        $db->executeQuery($sql);

        $sql = 'delete from classificationstore_groups where storeId = ' . $db->quote((string) $storeId);
        echo $sql . "\n";
        $db->executeQuery($sql);

        $sql = 'delete from classificationstore_collections where storeId = ' . $db->quote((string) $storeId);
        echo $sql . "\n";
        $db->executeQuery($sql);

        $sql = 'delete from classificationstore_stores where id = ' . $db->quote((string) $storeId);
        echo $sql . "\n";
        $db->executeQuery($sql);

        Cache::clearAll();

        return 0;
    }
}
