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

namespace Catlyn\Bundle\CoreBundle\EventListener\Traits;

use Catlyn\Http\Request\Resolver\CatlynContextResolver;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @internal
 */
trait CatlynContextAwareTrait
{
    private ?CatlynContextResolver $catlynContextResolver = null;

    #[Required]
    public function setCatlynContextResolver(CatlynContextResolver $contextResolver): void
    {
        $this->catlynContextResolver = $contextResolver;
    }

    /**
     * Check if the request matches the given catlyn context (e.g. admin)
     *
     *
     */
    protected function matchesCatlynContext(Request $request, array|string $context): bool
    {
        if (null === $this->catlynContextResolver) {
            throw new RuntimeException('Missing catlyn context resolver. Is the listener properly configured?');
        }

        return $this->catlynContextResolver->matchesCatlynContext($request, $context);
    }
}
