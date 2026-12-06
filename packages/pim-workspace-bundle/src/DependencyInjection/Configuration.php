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
            ->end();

        return $tree;
    }
}
