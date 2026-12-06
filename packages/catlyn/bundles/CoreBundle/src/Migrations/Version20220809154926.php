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

namespace Catlyn\Bundle\CoreBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Catlyn\Model\DataObject\ClassDefinition\CustomLayout;

final class Version20220809154926 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migrate Custom Layouts from Legacy config to LocationAwareConfigRepository';
    }

    public function up(Schema $schema): void
    {
        $customLayouts = $this->loadLegacyCustomLayoutConfigs();

        foreach ($customLayouts as $customLayout) {
            $customLayout->save();
        }
    }

    public function down(Schema $schema): void
    {
        $customLayouts = $this->loadLegacyCustomLayoutConfigs();

        foreach ($customLayouts as $customLayout) {
            $customLayout->save();
        }
    }

    /**
     * @return CustomLayout[]
     */
    private function loadLegacyCustomLayoutConfigs(): array
    {
        $files = glob(CATLYN_CLASS_DEFINITION_DIRECTORY . '/customlayouts/*.php');

        $layouts = [];
        foreach ($files as $file) {
            $layout = @include $file;
            if ($layout instanceof CustomLayout) {
                $layouts[$layout->getId()] = $layout;
            }
        }

        return $layouts;
    }
}
