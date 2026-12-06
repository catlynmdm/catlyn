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

namespace Catlyn\Http\Context;

use Catlyn\Http\RequestMatcherFactory;
use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 */
class CatlynContextGuesser
{
    private array $routes = [];

    private ?array $matchers = null;

    private RequestMatcherFactory $requestMatcherFactory;

    public function __construct(RequestMatcherFactory $factory)
    {
        $this->requestMatcherFactory = $factory;
    }

    /**
     * Add context specific routes
     *
     */
    public function addContextRoutes(string $context, array $routes): void
    {
        $this->routes[$context] = $routes;
    }

    /**
     * Guess the catlyn context
     *
     */
    public function guess(Request $request, string $default): string
    {
        foreach ($this->getMatchers() as $context => $matchers) {
            /** @var array $matcher */
            foreach ($matchers as $matcher) {
                $chainRequestMatcher = new ChainRequestMatcher($matcher);
                if ($chainRequestMatcher->matches($request)) {
                    return $context;
                }
            }
        }

        return $default;
    }

    /**
     * Get request matchers to query admin catlyn context from
     *
     */
    private function getMatchers(): array
    {
        if (null === $this->matchers) {
            $this->matchers = [];

            foreach ($this->routes as $context => $routes) {
                $this->matchers[$context] = $this->requestMatcherFactory->buildRequestMatchers($routes);
            }
        }

        return $this->matchers;
    }
}
