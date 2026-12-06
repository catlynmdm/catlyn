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

namespace Catlyn\Bundle\SimpleBackendSearchBundle;

use Catlyn\Extension\Bundle\AbstractCatlynBundle;
use Catlyn\Extension\Bundle\CatlynBundleAdminClassicInterface;
use Catlyn\Extension\Bundle\Traits\BundleAdminClassicTrait;
use Catlyn\Extension\Bundle\Traits\PackageVersionTrait;

class CatlynSimpleBackendSearchBundle extends AbstractCatlynBundle implements CatlynBundleAdminClassicInterface
{
    use BundleAdminClassicTrait;
    use PackageVersionTrait;

    public function getJsPaths(): array
    {
        return [
            '/bundles/catlynsimplebackendsearch/js/catlyn/startup.js',
            '/bundles/catlynsimplebackendsearch/js/catlyn/element/service.js',

            '/bundles/catlynsimplebackendsearch/js/catlyn/element/selector/abstract.js',
            '/bundles/catlynsimplebackendsearch/js/catlyn/element/selector/asset.js',
            '/bundles/catlynsimplebackendsearch/js/catlyn/element/selector/document.js',
            '/bundles/catlynsimplebackendsearch/js/catlyn/element/selector/object.js',
            '/bundles/catlynsimplebackendsearch/js/catlyn/element/selector/selector.js',

            '/bundles/catlynsimplebackendsearch/js/catlyn/layout/toolbar.js',
        ];
    }

    public function getInstaller(): Installer
    {
        return $this->container->get(Installer::class);
    }

    public function getPath(): string
    {
        return dirname(__DIR__);
    }
}
