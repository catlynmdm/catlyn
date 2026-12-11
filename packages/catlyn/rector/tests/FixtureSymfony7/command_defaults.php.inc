<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

class ImportCommand extends Command
{
    protected static $defaultName = 'app:import';

    protected static $defaultDescription = 'Imports products';

    protected function configure(): void
    {
        $this->setDescription(self::$defaultDescription);
    }
}

#[AsCommand(name: 'app:leftover', description: 'Left over')]
class LeftoverCommand extends Command
{
    protected function configure(): void
    {
        $this->setDescription(self::$defaultDescription)->setHelp(static::$defaultName);
    }
}
-----
<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[\Symfony\Component\Console\Attribute\AsCommand(name: 'app:import', description: 'Imports products')]
class ImportCommand extends Command
{
    protected function configure(): void
    {
        $this->setDescription('Imports products');
    }
}

#[AsCommand(name: 'app:leftover', description: 'Left over')]
class LeftoverCommand extends Command
{
    protected function configure(): void
    {
        $this->setDescription('Left over')->setHelp('app:leftover');
    }
}
