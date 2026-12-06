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

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Sets a catlyn.service_controllers parameter which contains all controllers registered as service
 * as an id => class mapping. Controllers are recognized if they match one of the following:
 *
 *  - are tagged with the "controller.service_arguments" DI tag
 *  - extend Symfony\Bundle\FrameworkBundle\Controller\Controller
 *  - extend Symfony\Bundle\FrameworkBundle\Controller\AbstractController
 *
 * @internal
 */
final class ServiceControllersPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $serviceControllers = [];

        // find controllers tagged with controller.service_arguments first
        foreach ($container->findTaggedServiceIds('controller.service_arguments') as $id => $tags) {
            $definition = $container->findDefinition($id);
            if ($definition->isAbstract()) {
                continue;
            }

            $serviceControllers[$id] = $definition->getClass();
        }

        // find all services extending Controller or AbstractController
        foreach ($container->getDefinitions() as $id => $definition) {
            if ($definition->isAbstract() || !$definition->getClass() || $definition->isDeprecated()) {
                continue;
            }

            if (!$definition->isPublic() || $definition->isPrivate()) {
                continue;
            }

            $reflector = $container->getReflectionClass($definition->getClass());
            if (!$reflector) {
                continue;
            }

            if ($reflector->isSubclassOf(AbstractController::class)) {
                $serviceControllers[$id] = $definition->getClass();
            }
        }

        ksort($serviceControllers);

        $container->setParameter('catlyn.service_controllers', $serviceControllers);
    }
}
