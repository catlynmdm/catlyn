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

use Exception;
use Catlyn\Console\AbstractCommand;
use Catlyn\Db;
use Catlyn\Model\Document;
use Catlyn\Tool;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @internal
 */
#[AsCommand(
    name: 'catlyn:documents:generate-page-previews',
    description: 'Generates the previews shown in the tree on hover'
)]
class GeneratePagePreviews extends AbstractCommand
{
    protected function configure(): void
    {
        $this
            ->addOption(
                'urlPrefix',
                'u',
                InputOption::VALUE_OPTIONAL,
                'Prefix for the document path, eg. https://example.com, if not specified, Catlyn will try use the main domain from system settings.',
                null
            )
            ->addOption(
                'parent',
                'p',
                InputOption::VALUE_OPTIONAL,
                'Only create preview of documents in parent hierarchy (ID|path).'
            )
            ->addOption(
                'exclude-patterns',
                'x',
                InputOption::VALUE_OPTIONAL,
                'Excludes all documents whose path property matches the regex pattern.'
            );
    }

    protected function fetchItems(InputInterface $input): Document\Listing
    {
        $docs = new Document\Listing();
        $db = Db::get();

        $parentIdOrPath = $input->getOption('parent');
        if ($parentIdOrPath) {
            if (is_numeric(($parentIdOrPath))) {
                $parent = Document::getById((int) $parentIdOrPath);
            } else {
                $parent = Document::getByPath($parentIdOrPath);
            }
            if ($parent instanceof Document) {
                $conditions[] = '`path` LIKE ' . $db->quote($parent->getRealFullPath() . '%');
            } else {
                $this->writeError($parentIdOrPath . ' is not a valid id or path!');
                exit(1);
            }
        }

        $regex = $input->getOption('exclude-patterns');
        if ($regex) {
            $conditions[] = '`path` NOT REGEXP ' . $db->quote((string) $regex);
        }

        $filter = "type = 'page'";
        if (isset($conditions)) {
            $filter = $filter . ' AND ' . implode(' AND ', $conditions);
        }
        $docs->setCondition($filter);
        $docs->load();

        return $docs;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $hostUrl = $input->getOption('urlPrefix');
        if (!$hostUrl) {
            $hostUrl = Tool::getHostUrl();
        }

        if (!$hostUrl) {
            $this->io->error('Unable to determine URL prefix, please use option -u or specify a main domain in system settings');

            return 1;
        }

        $docs = $this->fetchItems($input);
        foreach ($docs as $doc) {
            /**
             * @var Document\Page $doc
             */
            try {
                $success = Document\Service::generatePagePreview($doc->getId(), null, $hostUrl);
            } catch (Exception $e) {
                $this->io->error($e->getMessage());
            }
        }

        return 0;
    }
}
