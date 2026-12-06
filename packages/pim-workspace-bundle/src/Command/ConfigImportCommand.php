<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Command;

use Catlyn\Model\DataObject\ClassDefinition;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Yaml;
use Vezo\PimWorkspaceBundle\Config\ClassConfigRepository;

#[AsCommand(name: 'vezo:pim:config:import', description: 'Import workspace class configuration from YAML')]
class ConfigImportCommand extends Command
{
    public function __construct(private ClassConfigRepository $repository)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'YAML file written by vezo:pim:config:export');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $data = Yaml::parseFile($input->getArgument('file'))['vezo_pim_workspace_classes'] ?? null;
        if (!is_array($data)) {
            $io->error('No "vezo_pim_workspace_classes" key found.');

            return Command::FAILURE;
        }

        foreach ($data as $classId => $config) {
            $class = ClassDefinition::getById((string) $classId) ?? ClassDefinition::getByName((string) $classId);
            if (!$class) {
                $io->warning(sprintf('Skipped unknown class "%s".', $classId));
                continue;
            }
            $this->repository->save($class->getId(), $config);
            $io->writeln(sprintf('Imported %s', $class->getName()));
        }

        return Command::SUCCESS;
    }
}
