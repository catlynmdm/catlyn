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

use Catlyn\Console\AbstractCommand;
use Catlyn\File;
use Catlyn\Model\Asset;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Finder\Finder;

/**
 * @internal
 */
#[AsCommand(
    name: 'internal:model-dao-mapping-generator',
    description: 'For internal use only',
    hidden: true
)]
class InternalModelDaoMappingGeneratorCommand extends AbstractCommand
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $finder = new Finder();
        $finder
            ->files()
            ->name('/(?<!Dao)\.php$/')
            ->in(CATLYN_PATH . '/models');

        $map = [];

        foreach ($finder as $file) {
            $className = str_replace([DIRECTORY_SEPARATOR, '.php'], ['\\', ''], $file->getRelativePathname());
            $className = 'Catlyn\\Model\\' . $className;

            if (class_exists($className)) {
                $parents = class_parents($className);
                if (is_array($parents) && in_array('Catlyn\\Model\\AbstractModel', $parents)) {
                    $reflection = new ReflectionClass($className);
                    if (!$reflection->isAbstract()) {
                        $daoClass = Asset::locateDaoClass($className);
                        if ($daoClass) {
                            $map[$className] = $daoClass;
                        }
                    }
                }
            }
        }

        ksort($map);

        $mapFile = realpath(__DIR__ . '/../../../../config/dao-classmap.php');
        File::putPhpFile($mapFile, to_php_data_file_format($map));

        return 0;
    }
}
