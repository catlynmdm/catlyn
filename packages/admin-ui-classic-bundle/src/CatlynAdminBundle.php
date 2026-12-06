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

namespace Catlyn\Bundle\AdminBundle;

use Catlyn\Bundle\AdminBundle\DependencyInjection\Compiler\ContentSecurityPolicyUrlsPass;
use Catlyn\Bundle\AdminBundle\DependencyInjection\Compiler\GDPRDataProviderPass;
use Catlyn\Bundle\AdminBundle\DependencyInjection\Compiler\ImportExportLocatorsPass;
use Catlyn\Bundle\AdminBundle\DependencyInjection\Compiler\SerializerPass;
use Catlyn\Bundle\AdminBundle\DependencyInjection\Compiler\TranslatorPass;
use Catlyn\Bundle\AdminBundle\GDPR\DataProvider\DataProviderInterface;
use Catlyn\Extension\Bundle\AbstractCatlynBundle;
use Catlyn\Extension\Bundle\Traits\PackageVersionTrait;
use Catlyn\HttpKernel\Bundle\DependentBundleInterface;
use Catlyn\HttpKernel\BundleCollection\BundleCollection;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\WebpackEncoreBundle\WebpackEncoreBundle;

class CatlynAdminBundle extends AbstractCatlynBundle implements DependentBundleInterface
{
    use PackageVersionTrait;

    public function getComposerPackageName(): string
    {
        return 'catlyn/admin-ui-classic-bundle';
    }

    public function build(ContainerBuilder $container): void
    {
        // auto-tag GDPR data providers
        $container
            ->registerForAutoconfiguration(DataProviderInterface::class)
            ->addTag('catlyn.gdpr.data-provider');

        $container->addCompilerPass(new SerializerPass());
        $container->addCompilerPass(new GDPRDataProviderPass());
        $container->addCompilerPass(new ImportExportLocatorsPass());
        $container->addCompilerPass(new TranslatorPass());
        $container->addCompilerPass(new ContentSecurityPolicyUrlsPass());
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public static function registerDependentBundles(BundleCollection $collection): void
    {
        $collection->addBundle(new WebpackEncoreBundle());
    }

    public function getInstaller(): ?Installer
    {
        return $this->container->get(Installer::class);
    }
}
