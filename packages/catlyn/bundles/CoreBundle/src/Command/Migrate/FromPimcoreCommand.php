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

namespace Catlyn\Bundle\CoreBundle\Command\Migrate;

use Catlyn\Config;
use Catlyn\Console\AbstractCommand;
use Catlyn\Migration\Pimcore\DatabaseMigrator;
use Catlyn\Migration\Pimcore\ProjectFileRewriter;
use Catlyn\Migration\Pimcore\RenameMap;
use Catlyn\Migration\Pimcore\StorageRewriter;
use Catlyn\Tool\Serialize;
use Catlyn\Tool\Storage;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * @internal
 */
#[AsCommand(
    name: 'catlyn:migrate:from-pimcore',
    description: 'Convert a Pimcore 11 database, its versions and recycle bin, and var/classes and var/config to Catlyn names'
)]
class FromPimcoreCommand extends AbstractCommand
{
    public function __construct(private readonly Connection $db, private readonly Storage $storage)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change, change nothing')
            ->addOption('show-sql', null, InputOption::VALUE_NONE, 'List every SQL statement and file that changes (also with -v)')
            ->addOption('skip-storage', null, InputOption::VALUE_NONE, 'Do not convert the versions and recycle bin storages')
            ->addOption('skip-files', null, InputOption::VALUE_NONE, 'Do not convert var/classes and var/config')
            ->setHelp(<<<'HELP'
Converts a Pimcore 11.5 database that was restored into this project's database to Catlyn's names.
Run it after the project's code was converted (Rector and vendor/bin/catlyn-migrate-project), and
before bin/console doctrine:migrations:sync-metadata-storage and doctrine:migrations:migrate.

It renames the recorded doctrine migrations (Pimcore\... => Catlyn\...), the bundle installation
flags and scopes in settings_store, permission categories, queued messages, and the class names
in serialized and JSON data of all tables, the versions and the recycle bin. Catlyn kept Pimcore's
table and column names, so the schema is not touched here.

Run it with --dry-run first. It can be run again: what was converted is not changed twice.
Tables and settings of Pimcore bundles that Catlyn does not include are reported and left alone.
HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool) $input->getOption('dry-run');
        $showSql = (bool) $input->getOption('show-sql') || $output->isVerbose();
        $map = RenameMap::default();
        $migrator = new DatabaseMigrator($this->db, $map);

        $this->io->title(sprintf('Pimcore => Catlyn%s', $dryRun ? ' (dry run: nothing is changed)' : ''));
        $params = $this->db->getParams();
        $this->io->text(sprintf('Database: <info>%s</info> on %s', (string) $this->db->getDatabase(), (string) ($params['host'] ?? $params['unix_socket'] ?? 'localhost')));

        $report = $migrator->inspect();
        foreach ($report->facts() as $name => $value) {
            $this->io->text(sprintf('%s: <info>%s</info>', $name, $value));
        }
        if ($report->errors() !== []) {
            $this->io->error(array_merge(['Not converted:'], $report->errors()));

            return self::FAILURE;
        }
        $this->showUnsupported($report->unsupportedBundles());

        try {
            $report = $migrator->migrate($dryRun);
        } catch (Throwable $e) {
            $this->io->error(sprintf('The database conversion failed and was rolled back: %s', $e->getMessage()));

            return self::FAILURE;
        }

        if ($showSql && $report->operations() !== []) {
            $this->io->section('SQL');
            foreach ($report->operations() as $operation) {
                $this->io->writeln('  ' . $operation . ';');
            }
        }

        $rows = [];
        foreach ($report->changes() as $step => $count) {
            if (str_starts_with($step, 'data: ')) {
                continue;
            }
            $rows[] = [$step, $count];
            if ($step === 'data') {
                // the tables below their total
                foreach ($report->changes() as $table => $tableCount) {
                    if (str_starts_with($table, 'data: ')) {
                        $rows[] = ['  ' . substr($table, 6), $tableCount];
                    }
                }
            }
        }

        $classes = $migrator->classes();
        if (!$input->getOption('skip-storage')) {
            $storageRewriter = new StorageRewriter($map);
            foreach (['version' => 'versions', 'recycle_bin' => 'recycle bin'] as $name => $label) {
                $result = $storageRewriter->rewrite($this->storage->getStorage($name), $dryRun, function (string $path) use ($showSql, $label): void {
                    if ($showSql) {
                        $this->io->writeln(sprintf('  %s: %s', $label, $path));
                    }
                });
                $rows[] = [sprintf('%s files (%d scanned)', $label, $result['scanned']), $result['changed']];
                if ($result['unparsable'] > 0) {
                    $report->warn(sprintf('%d %s files could not be parsed and were left unchanged.', $result['unparsable'], $label));
                }
            }
        }

        if (isset($storageRewriter)) {
            foreach ($storageRewriter->classes() as $class => $count) {
                $classes[$class] = ($classes[$class] ?? 0) + $count;
            }
        }
        $untrusted = array_keys(array_filter($classes, static fn (int $count, string $class): bool => !Serialize::isTrustedClass($class), ARRAY_FILTER_USE_BOTH));
        if ($untrusted !== []) {
            sort($untrusted);
            $report->warn(sprintf(
                'Stored data (versions, recycle bin or field values) holds objects of classes that Catlyn does not restore by default: %s. If they are yours, list them under catlyn.security.trusted_serialized_classes, otherwise they load as incomplete objects.',
                implode(', ', $untrusted)
            ));
        }

        if (!$input->getOption('skip-files')) {
            $rows = array_merge($rows, $this->convertFiles($map, $dryRun, $showSql));
        }

        $this->io->section($dryRun ? 'Would change' : 'Changed');
        $this->io->table(['Step', 'Changes'], $rows);

        if ($report->leftovers() !== []) {
            $this->io->section('Still mentioning Pimcore (left unchanged, review if needed)');
            $leftovers = [];
            foreach ($report->leftovers() as $place => $count) {
                $leftovers[] = [$place, $count];
            }
            $this->io->table(['Table.column', 'Values'], $leftovers);
        }
        $salt = Config::getSystemConfiguration('security')['password']['salt'] ?? 'catlyn';
        if ($salt !== 'pimcore' && (int) $this->db->fetchOne('SELECT COUNT(*) FROM users WHERE password IS NOT NULL AND password <> \'\'') > 0) {
            $report->warn(sprintf('Users created in Pimcore cannot log in with the password salt "%s". Set catlyn.security.password.salt to "pimcore" (vendor/bin/catlyn-migrate-project adds %s), then clear the cache.', $salt, ProjectFileRewriter::PASSWORD_SALT_FILE));
        }
        if ($report->warnings() !== []) {
            $this->io->warning($report->warnings());
        }

        if ($dryRun) {
            $this->io->success('Dry run finished: nothing was changed. Run the command again without --dry-run to convert.');
        } else {
            $this->io->success('Converted. Next: bin/console doctrine:migrations:sync-metadata-storage, bin/console doctrine:migrations:migrate, bin/console catlyn:deployment:classes-rebuild -c -f, bin/console cache:clear');
        }

        return self::SUCCESS;
    }

    /**
     * @param array<string, string> $unsupported
     */
    private function showUnsupported(array $unsupported): void
    {
        if ($unsupported === []) {
            $this->io->text('Pimcore bundles without a Catlyn equivalent: <info>none found</info>');

            return;
        }
        $rows = [];
        foreach ($unsupported as $bundle => $where) {
            $rows[] = [$bundle, $where];
        }
        $this->io->warning('These Pimcore bundles have no Catlyn equivalent. Their tables, settings and migrations are left unchanged and will not work with Catlyn:');
        $this->io->table(['Bundle', 'Found in'], $rows);
    }

    /**
     * @return list<array{0: string, 1: int}>
     */
    private function convertFiles(RenameMap $map, bool $dryRun, bool $showSql): array
    {
        $rewriter = new ProjectFileRewriter($map);
        $changes = array_values(array_filter(
            $rewriter->plan(CATLYN_PROJECT_ROOT, [ProjectFileRewriter::SCOPE_VAR]),
            static fn ($change): bool => $change->contentChanged() || $change->renamed()
        ));
        if ($showSql) {
            foreach ($changes as $change) {
                $this->io->writeln(sprintf('  file: %s (%d)', $change->path, $change->replacements));
            }
        }
        if (!$dryRun) {
            $rewriter->apply(CATLYN_PROJECT_ROOT, $changes);
        }
        $classes = count(array_filter($changes, static fn ($c): bool => str_starts_with($c->path, 'var/classes/')));

        return [
            ['var/classes files', $classes],
            ['var/config files', count($changes) - $classes],
        ];
    }
}
