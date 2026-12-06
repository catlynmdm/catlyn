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

namespace Catlyn\Http;

use Symfony\Component\HttpFoundation\RequestMatcher\AttributesRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\HostRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\MethodRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;

/**
 * @internal
 */
class RequestMatcherFactory
{
    /**
     * Builds a set of request matchers from a config definition as configured in catlyn.admin.routes (see CatlynCoreBundle
     * configuration).
     *
     */
    public function buildRequestMatchers(array $entries): array
    {
        $matchers = [];
        foreach ($entries as $entry) {
            $matchers[] = $this->buildRequestMatcher($entry);
        }

        return $matchers;
    }

    /**
     * Builds a request matchers from a route configuration
     *
     */
    public function buildRequestMatcher(array $entry): array
    {
        // TODO add support for IPs, attributes and schemes if necessary
        $matchers = [];

        if (isset($entry['path']) && $entry['path']) {
            $matchers[] = new PathRequestMatcher($entry['path']);
        }

        if (isset($entry['host']) && $entry['host']) {
            $matchers[] = new HostRequestMatcher($entry['host']);
        }

        if (isset($entry['methods']) && $entry['methods']) {
            $matchers[] = new MethodRequestMatcher($entry['methods']);
        }

        if (isset($entry['route']) && $entry['route']) {
            $matchers[] = new AttributesRequestMatcher(['_route' => $entry['route']]);
        }

        return $matchers;
    }
}
