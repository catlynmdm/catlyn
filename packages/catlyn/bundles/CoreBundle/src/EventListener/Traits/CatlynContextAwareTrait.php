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
