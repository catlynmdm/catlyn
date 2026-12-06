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

namespace Catlyn\Bundle\CoreBundle\Command\Document;

use Catlyn\Console\AbstractCommand;
use Catlyn\Db;
use Catlyn\Model\Version;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;

#[AsCommand(
    name: 'catlyn:documents:migrate-elements',
    description: 'Migrates document elements to editables.
    See issue https://github.com/pimcore/pimcore/issues/7384 first'
)]
class MigrateElementsCommand extends AbstractCommand
{
    private bool $runCommand = true;

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->runCommand) {
            return 0;
        }

        $db = Db::get();
        $versionsRaw = $db->fetchAllAssociative("SELECT v.id AS vId, d.id as dId, d.key as `dKey` FROM versions v, documents d WHERE ctype = 'document' AND v.cid = d.`id` AND (d.`type`  = 'snippet' OR d.`type` = 'page')");

        foreach ($versionsRaw as $versionRaw) {
            $this->processVersionRow($versionRaw);
        }

        return 0;
    }

    private function processVersionRow(array $row): void
    {
        $vId = $row['vId'];
        $documentId = $row['dId'];
        $dKey = $row['dKey'];
        $this->output->writeln(sprintf('processing version %d, document id: %d, document key: %s', $vId, $documentId, $dKey));
        $version = Version::getById($vId);
        $version->loadData();
        $version->save();
        $this->output->writeln(sprintf('saved version %d, document id: %d, document key: %s', $vId, $documentId, $dKey));
    }

    protected function interact(InputInterface $input, OutputInterface $output): void
    {
        /** @var QuestionHelper $helper */
        $helper = $this->getHelper('question');

        $this->output->writeln('<error>WARNING:</error> This command is potentially dangerous. Please use with caution and make sure you have a proper backup! '
            . 'See issue https://github.com/pimcore/pimcore/issues/7384 first');
        $this->io->newLine();
        $question = new ConfirmationQuestion('Do you want to continue? (y/n) ', false);

        $this->runCommand = $helper->ask($input, $output, $question);

        $this->io->newLine();
    }
}
