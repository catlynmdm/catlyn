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

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @internal
 */
final class MonologPublicLoggerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $loggerPrefix = 'monolog.logger.';
        $serviceIds = array_filter($container->getServiceIds(), function (string $id) use ($loggerPrefix) {
            return str_starts_with($id, $loggerPrefix);
        });

        foreach ($serviceIds as $serviceId) {
            $container
                ->findDefinition($serviceId)
                ->setPublic(true);
        }
    }
}
