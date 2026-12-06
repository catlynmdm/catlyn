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

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.yaml');
    }
}
