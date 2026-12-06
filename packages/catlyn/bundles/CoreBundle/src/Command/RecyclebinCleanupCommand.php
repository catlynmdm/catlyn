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

use DateTime;
use Exception;
use Catlyn\Console\AbstractCommand;
use Catlyn\Logger;
use Catlyn\Model\Element\Recyclebin;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @internal
 */
#[AsCommand(
    name: 'catlyn:recyclebin:cleanup',
    description: 'Cleanup recyclebin entries'
)]
class RecyclebinCleanupCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this
            ->addOption(
                'older-than-days',
                'd',
                InputOption::VALUE_REQUIRED,
                'Older than X Days to delete recyclebin entries'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $daysAgo = $input->getOption('older-than-days');

        if (!isset($daysAgo)) {
            throw new Exception('Missing option "--older-than-days"');
        } elseif (!is_numeric($daysAgo)) {
            throw new Exception('The "--older-than-days" option value should be numeric');
        }

        $date = new DateTime("-{$daysAgo} days");
        $dateTimestamp = $date->getTimestamp();
        $recyclebinItems = new Recyclebin\Item\Listing();
        $recyclebinItems->setCondition("date < $dateTimestamp");

        foreach ($recyclebinItems->load() as $recyclebinItem) {
            try {
                $recyclebinItem->delete();
            } catch (Exception $e) {
                $msg = "Could not delete {$recyclebinItem->getPath()} ({$recyclebinItem->getId()}) because of: {$e->getMessage()}";
                Logger::error($msg);
                $this->output->writeln($msg);
            }
        }

        $this->output->writeln('Recyclebin cleanup done!');

        return 0;
    }
}
