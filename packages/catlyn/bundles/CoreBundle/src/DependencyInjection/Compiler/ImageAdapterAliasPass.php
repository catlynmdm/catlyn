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

namespace Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler;

use Catlyn\Image\Adapter\GD;
use Catlyn\Image\Adapter\Imagick;
use Catlyn\Image\AdapterInterface;
use Symfony\Component\DependencyInjection\Alias;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use function extension_loaded;

/**
 * @internal
 */
final class ImageAdapterAliasPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition(AdapterInterface::class)) {
            $container->getDefinition(AdapterInterface::class)->setPublic(true)->setShared(false);
        } elseif ($container->hasAlias(AdapterInterface::class)) {
            $container->getAlias(AdapterInterface::class)->setPublic(true);
        } else {
            if (extension_loaded('imagick')) {
                $alias = new Alias(Imagick::class, true);
                $container->setAlias(AdapterInterface::class, $alias);
            } else {
                $alias = new Alias(GD::class, true);
                $container->setAlias(AdapterInterface::class, $alias);
            }
        }
    }
}
