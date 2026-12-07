<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\ConfigurableExtension;

class CatlynWorkspaceExtension extends ConfigurableExtension implements PrependExtensionInterface
{
    /** Routes job messages to the configured transport (the core queue by default). */
    public function prepend(ContainerBuilder $container): void
    {
        $transport = 'catlyn_core';
        foreach ($container->getExtensionConfig('catlyn_workspace') as $config) {
            if (array_key_exists('jobs_transport', $config)) {
                $transport = $config['jobs_transport'];
            }
        }
        if ($transport) {
            $container->prependExtensionConfig('framework', [
                'messenger' => ['routing' => [\Vezo\CatlynWorkspaceBundle\Job\RunJobMessage::class => $transport]],
            ]);
        }
    }

    protected function loadInternal(array $mergedConfig, ContainerBuilder $container): void
    {
        $container->setParameter('catlyn_workspace.title', $mergedConfig['title']);
        $container->setParameter('catlyn_workspace.default_page_size', $mergedConfig['default_page_size']);
        $container->setParameter('catlyn_workspace.grid_thumbnail', $mergedConfig['grid_thumbnail']);
        $container->setParameter('catlyn_workspace.upload_folder', $mergedConfig['upload_folder']);
        $container->setParameter('catlyn_workspace.max_upload_mb', $mergedConfig['max_upload_mb']);
        $container->setParameter('catlyn_workspace.frontend_extensions', $mergedConfig['frontend_extensions']);
        $container->setParameter('catlyn_workspace.export_dir', $mergedConfig['export_dir']);
        $container->setParameter('catlyn_workspace.dashboard', $mergedConfig['dashboard']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.yaml');
    }
}
