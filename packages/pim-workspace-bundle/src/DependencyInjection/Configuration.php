<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $tree = new TreeBuilder('vezo_pim_workspace');
        $tree->getRootNode()
            ->children()
                ->scalarNode('title')->defaultValue('Catlyn PIM')->end()
                ->integerNode('default_page_size')->defaultValue(50)->min(10)->max(500)->end()
                ->scalarNode('grid_thumbnail')->defaultValue('vezo_pim_grid')->end()
                ->scalarNode('upload_folder')->defaultValue('/Workspace uploads')->info('Asset folder for files uploaded from the detail page')->end()
                ->integerNode('max_upload_mb')->defaultValue(20)->min(1)->end()
                ->arrayNode('frontend_extensions')
                    ->info('ES module URLs loaded before the app starts; each default-exports a function receiving the extension API')
                    ->scalarPrototype()->end()
                ->end()
            ->end();

        return $tree;
    }
}
