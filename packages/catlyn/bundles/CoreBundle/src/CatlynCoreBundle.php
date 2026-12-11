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

namespace Catlyn\Bundle\CoreBundle;

use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\AreabrickPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\CacheFallbackPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\HtmlSanitizerPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\ImageAdapterAliasPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\LongRunningHelperPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\MessageBusPublicPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\MonologPsrLogMessageProcessorPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\MonologPublicLoggerPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\NavigationRendererPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\ProfilerAliasPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\RegisterImageOptimizersPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\RegisterMaintenanceTaskPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\RoutingLoaderPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\SerializerPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\ServiceControllersPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\TranslationSanitizerPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\WorkflowPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\CatlynCoreExtension;
use Catlyn\Tool\Serialize;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * @internal
 */
class CatlynCoreBundle extends Bundle
{
    public function getContainerExtension(): ExtensionInterface
    {
        return new CatlynCoreExtension();
    }

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new AreabrickPass());
        $container->addCompilerPass(new NavigationRendererPass());
        $container->addCompilerPass(new ServiceControllersPass());
        $container->addCompilerPass(new MonologPublicLoggerPass());
        $container->addCompilerPass(new MonologPsrLogMessageProcessorPass());
        $container->addCompilerPass(new LongRunningHelperPass());
        $container->addCompilerPass(new WorkflowPass());
        $container->addCompilerPass(new RegisterImageOptimizersPass());
        $container->addCompilerPass(new RegisterMaintenanceTaskPass());
        $container->addCompilerPass(new RoutingLoaderPass());
        $container->addCompilerPass(new ProfilerAliasPass());
        $container->addCompilerPass(new CacheFallbackPass());
        $container->addCompilerPass(new MessageBusPublicPass());
        $container->addCompilerPass(new HtmlSanitizerPass());
        $container->addCompilerPass(new TranslationSanitizerPass());
        $container->addCompilerPass(new SerializerPass());
        $container->addCompilerPass(new ImageAdapterAliasPass());
    }

    public function boot(): void
    {
        if ($this->container?->hasParameter('catlyn.security.trusted_serialized_classes')) {
            Serialize::setAdditionalTrustedClasses($this->container->getParameter('catlyn.security.trusted_serialized_classes'));
        }
    }

    public function getPath(): string
    {
        return dirname(__DIR__);
    }
}
