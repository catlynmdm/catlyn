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

namespace Catlyn\Tests\Support\Helper;

// here you can define custom actions
// all public methods declared in helper class will be available in $I

use Codeception\Lib\ModuleContainer;
use Catlyn\Bundle\GlossaryBundle\Installer;
use Catlyn\Bundle\GlossaryBundle\Model\Glossary;
use Catlyn\Tests\Support\Util\Autoloader;

class Unit extends \Codeception\Module
{
    public function __construct(ModuleContainer $moduleContainer, ?array $config = null)
    {
        $this->config = array_merge($this->config, [
            'run_installer' => true,
        ]);

        parent::__construct($moduleContainer, $config);
    }

    public function _beforeSuite(array $settings = []): void
    {
        $this->installCatlynGlossaryBundle();
    }

    private function installCatlynGlossaryBundle(): void
    {
        if ($this->config['run_installer']) {
            /** @var Catlyn $catlynModule */
            $catlynModule = $this->getModule('\\' . Catlyn::class);

            $this->debug('[CatlynGlossaryBundle] Running CatlynGlossaryBundle installer');

            // install ecommerce framework
            $installer = $catlynModule->getContainer()->get(Installer::class);
            $installer->install();

            //explicitly load installed classes so that the new ones are used during tests
            Autoloader::load(Glossary::class);
        }
    }
}
