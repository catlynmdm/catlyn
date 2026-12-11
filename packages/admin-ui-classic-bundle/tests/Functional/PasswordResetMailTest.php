<?php

declare(strict_types = 1);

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

namespace Catlyn\Bundle\AdminBundle\Tests\Functional;

use Catlyn\Bundle\AdminBundle\Helper\MailLink;
use RuntimeException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Lost-password and invitation mails: the link comes from the configured domain, never from the
 * request, and request values are never rendered as a Twig template.
 */
class PasswordResetMailTest extends AdminTestCase
{
    private function router(): RouterInterface
    {
        return $this->getModule('\Catlyn\Tests\Support\Helper\Catlyn')->getContainer()->get('router');
    }

    public function testLinkIgnoresTheRequestHostAndBasePath(): void
    {
        $router = $this->router();
        $before = clone $router->getContext();
        $context = $router->getContext();
        $context->setHost('{{7*7}}.attacker.example');
        $context->setBaseUrl('/{{_self}}');
        $context->setHttpsPort(8443);
        $context->setScheme('https');

        $url = MailLink::generate($router, fn () => $router->generate('catlyn_admin_login_check', [
            'token' => 'abc',
            'reset' => 'true',
        ], UrlGeneratorInterface::ABSOLUTE_URL), 'pim.example.com');

        $this->assertStringStartsWith('https://pim.example.com/', $url);
        $this->assertStringContainsString('token=abc', $url);
        $this->assertStringNotContainsString('attacker', $url);
        $this->assertStringNotContainsString('{{', $url);

        // the request context is restored afterwards
        $this->assertSame('{{7*7}}.attacker.example', $router->getContext()->getHost());
        $router->setContext($before);
    }

    public function testInvalidDomainIsRejected(): void
    {
        $router = $this->router();

        $this->expectException(RuntimeException::class);
        MailLink::generate($router, fn () => 'x', '{{7*7}}.example.com');
    }

    public function testControllersDoNotRenderTheResetMailsAsTemplates(): void
    {
        $root = dirname(__DIR__, 2);
        foreach ([
            $root . '/src/Controller/Admin/LoginController.php',
            $root . '/src/Controller/Admin/UserController.php',
        ] as $file) {
            $code = (string) file_get_contents($file);
            $this->assertStringContainsString('MailLink::generate(', $code, $file);
            $this->assertStringNotContainsString('Tool::getHostname()', $code, $file);
        }

        foreach ([
            $root . '/src/Controller/Admin/LoginController.php',
            $root . '/src/Controller/Admin/UserController.php',
            dirname($root) . '/workspace-bundle/src/Security/ResetMailer.php',
        ] as $file) {
            $this->assertStringContainsString('->sendWithoutRendering()', (string) file_get_contents($file), $file);
        }
    }
}
