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

namespace Catlyn\Http\Request\Resolver;

use InvalidArgumentException;
use Catlyn\Http\Context\CatlynContextGuesser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Gets/sets and guesses catlyn context (admin, default) from request. The guessing is implemented in CatlynContextGuesser
 * and matches the request against a list of paths and routes which are exposed via config.
 */
class CatlynContextResolver extends AbstractRequestResolver
{
    const ATTRIBUTE_CATLYN_CONTEXT = '_catlyn_context';

    const CONTEXT_ADMIN = 'admin';

    const CONTEXT_DEFAULT = 'default';

    protected CatlynContextGuesser $guesser;

    public function __construct(RequestStack $requestStack, CatlynContextGuesser $guesser)
    {
        $this->guesser = $guesser;

        parent::__construct($requestStack);
    }

    /**
     * Get catlyn context from request
     *
     *
     */
    public function getCatlynContext(?Request $request = null): ?string
    {
        if (null === $request) {
            $request = $this->getCurrentRequest();
        }

        $context = $request->attributes->get(self::ATTRIBUTE_CATLYN_CONTEXT);

        if (!$context) {
            $context = $this->guesser->guess($request, static::CONTEXT_DEFAULT);
            $this->setCatlynContext($request, $context);
        }

        return $context;
    }

    /**
     * Sets the catlyn context on the request
     *
     */
    public function setCatlynContext(Request $request, string $context): void
    {
        $request->attributes->set(self::ATTRIBUTE_CATLYN_CONTEXT, $context);
    }

    /**
     * Tests if the request matches a given contect. $context can also be an array of contexts. If one
     * of the contexts matches, the method will return true.
     *
     *
     */
    public function matchesCatlynContext(Request $request, array|string $context): bool
    {
        if (!is_array($context)) {
            if (!empty($context)) {
                $context = [$context];
            } else {
                $context = [];
            }
        }

        if (empty($context)) {
            throw new InvalidArgumentException('Can\'t match against empty catlyn context');
        }

        $resolvedContext = $this->getCatlynContext($request);
        if (!$resolvedContext) {
            // no context available to match -> false
            return false;
        }

        foreach ($context as $ctx) {
            if ($ctx === $resolvedContext) {
                return true;
            }
        }

        return false;
    }
}
