<?php

declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Adds tagged navigation renderers to navigation helper
 *
 * @internal
 */
final class NavigationRendererPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $taggedServices = $container->findTaggedServiceIds('catlyn.navigation.renderer');

        $map = [];
        foreach ($taggedServices as $id => $tags) {
            foreach ($tags as $tag) {
                $alias = null;
                if (isset($tag['alias']) && !empty($tag['alias'])) {
                    $alias = (string)$tag['alias'];
                }

                if (!$alias) {
                    throw new InvalidConfigurationException(sprintf(
                        'Missing "alias" attribute on navigtion renderer tag for service "%s"',
                        $id
                    ));
                }

                $map[$alias] = new Reference($id);
            }
        }

        $locatorDefinition = $container->findDefinition('catlyn.templating.navigation.renderer_locator');
        $locatorDefinition->setArgument(0, $map);
    }
}
