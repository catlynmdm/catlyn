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

namespace Catlyn\Bundle\AdminBundle\Helper;

use Catlyn\SystemSettingsConfig;
use RuntimeException;
use Symfony\Component\Routing\RouterInterface;

/**
 * Builds the absolute links that are mailed to users (lost password, invitation) from the main
 * domain in the system settings, never from the request (Host header, port, base path).
 *
 * @internal
 */
final class MailLink
{
    /**
     * @param callable(): string $generate generates the URL with the router
     * @param string|null $domain defaults to the main domain of the system settings
     */
    public static function generate(RouterInterface $router, callable $generate, ?string $domain = null): string
    {
        $domain = trim($domain ?? (string) (SystemSettingsConfig::get()['general']['domain'] ?? ''));
        if (!preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?(:\d{1,5})?$/i', $domain)) {
            throw new RuntimeException('No valid main domain set in system settings, unable to generate the link');
        }

        $port = null;
        if (str_contains($domain, ':')) {
            [$domain, $port] = explode(':', $domain, 2);
            $port = (int) $port;
        }

        $context = $router->getContext();
        $original = clone $context;

        $context->setHost($domain);
        $context->setBaseUrl('');
        $context->setHttpPort($port ?? 80);
        $context->setHttpsPort($port ?? 443);

        try {
            return $generate();
        } finally {
            $router->setContext($original);
        }
    }
}
