<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $tree = new TreeBuilder('catlyn_workspace');
        $tree->getRootNode()
            ->children()
                ->scalarNode('title')->defaultValue('Catlyn PIM')->end()
                ->integerNode('default_page_size')->defaultValue(50)->min(10)->max(500)->end()
                ->scalarNode('grid_thumbnail')->defaultValue('catlyn_workspace_grid')->end()
                ->scalarNode('upload_folder')->defaultValue('/Workspace uploads')->info('Asset folder for files uploaded from the detail page')->end()
                ->integerNode('max_upload_mb')->defaultValue(20)->min(1)->end()
                ->scalarNode('jobs_transport')->defaultValue('catlyn_core')->info('Messenger transport for bulk and export jobs; null runs them during the request')->end()
                ->scalarNode('export_dir')->defaultValue('%kernel.project_dir%/var/catlyn-workspace-exports')->end()
                ->variableNode('dashboard')
                    ->info('Dashboard for users who have not arranged their own: {widgets: [{type, class, range, size, options}]}')
                    ->defaultNull()
                ->end()
                ->arrayNode('frontend_extensions')
                    ->info('ES module URLs loaded before the app starts; each default-exports a function receiving the extension API')
                    ->scalarPrototype()->end()
                ->end()
            ->end();

        return $tree;
    }
}
