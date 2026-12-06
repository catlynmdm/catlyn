<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\ConfigurableExtension;

class VezoPimWorkspaceExtension extends ConfigurableExtension implements PrependExtensionInterface
{
    /** Routes job messages to the configured transport (the core queue by default). */
    public function prepend(ContainerBuilder $container): void
    {
        $transport = 'catlyn_core';
        foreach ($container->getExtensionConfig('vezo_pim_workspace') as $config) {
            if (array_key_exists('jobs_transport', $config)) {
                $transport = $config['jobs_transport'];
            }
        }
        if ($transport) {
            $container->prependExtensionConfig('framework', [
                'messenger' => ['routing' => [\Vezo\PimWorkspaceBundle\Job\RunJobMessage::class => $transport]],
            ]);
        }
    }

    protected function loadInternal(array $mergedConfig, ContainerBuilder $container): void
    {
        $container->setParameter('vezo_pim_workspace.title', $mergedConfig['title']);
        $container->setParameter('vezo_pim_workspace.default_page_size', $mergedConfig['default_page_size']);
        $container->setParameter('vezo_pim_workspace.grid_thumbnail', $mergedConfig['grid_thumbnail']);
        $container->setParameter('vezo_pim_workspace.upload_folder', $mergedConfig['upload_folder']);
        $container->setParameter('vezo_pim_workspace.max_upload_mb', $mergedConfig['max_upload_mb']);
        $container->setParameter('vezo_pim_workspace.frontend_extensions', $mergedConfig['frontend_extensions']);
        $container->setParameter('vezo_pim_workspace.export_dir', $mergedConfig['export_dir']);
        $container->setParameter('vezo_pim_workspace.dashboard', $mergedConfig['dashboard']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.yaml');
    }
}
