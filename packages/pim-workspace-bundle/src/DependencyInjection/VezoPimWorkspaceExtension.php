<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\ConfigurableExtension;

class VezoPimWorkspaceExtension extends ConfigurableExtension
{
    protected function loadInternal(array $mergedConfig, ContainerBuilder $container): void
    {
        $container->setParameter('vezo_pim_workspace.title', $mergedConfig['title']);
        $container->setParameter('vezo_pim_workspace.default_page_size', $mergedConfig['default_page_size']);
        $container->setParameter('vezo_pim_workspace.grid_thumbnail', $mergedConfig['grid_thumbnail']);
        $container->setParameter('vezo_pim_workspace.upload_folder', $mergedConfig['upload_folder']);
        $container->setParameter('vezo_pim_workspace.max_upload_mb', $mergedConfig['max_upload_mb']);
        $container->setParameter('vezo_pim_workspace.frontend_extensions', $mergedConfig['frontend_extensions']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.yaml');
    }
}
