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

namespace Catlyn\Bundle\CustomReportsBundle;

use Catlyn\Extension\Bundle\AbstractCatlynBundle;
use Catlyn\Extension\Bundle\CatlynBundleAdminClassicInterface;
use Catlyn\Extension\Bundle\Traits\BundleAdminClassicTrait;
use Catlyn\Extension\Bundle\Traits\PackageVersionTrait;

class CatlynCustomReportsBundle extends AbstractCatlynBundle implements CatlynBundleAdminClassicInterface
{
    use BundleAdminClassicTrait;
    use PackageVersionTrait;

    public function getCssPaths(): array
    {
        return [];
    }

    public function getJsPaths(): array
    {
        return [
            '/bundles/catlyncustomreports/js/startup.js',
            '/bundles/catlyncustomreports/js/catlyn/report/abstract.js',
            '/bundles/catlyncustomreports/js/catlyn/report/broker.js',
            '/bundles/catlyncustomreports/js/catlyn/report/panel.js',
            '/bundles/catlyncustomreports/js/catlyn/layout/portlets/customreports.js',
            '/bundles/catlyncustomreports/js/catlyn/report/custom/settings.js',
            '/bundles/catlyncustomreports/js/catlyn/report/custom/definitions/sql.js',
            '/bundles/catlyncustomreports/js/catlyn/report/custom/item.js',
            '/bundles/catlyncustomreports/js/catlyn/report/custom/panel.js',
            '/bundles/catlyncustomreports/js/catlyn/report/custom/report.js',
            '/bundles/catlyncustomreports/js/catlyn/report/custom/toolbarenricher.js',
        ];
    }

    public function getInstaller(): ?Installer
    {
        return $this->container->get(Installer::class);
    }

    public function getPath(): string
    {
        return dirname(__DIR__);
    }
}
