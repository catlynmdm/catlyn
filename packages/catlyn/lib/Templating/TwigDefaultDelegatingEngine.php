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

namespace Catlyn\Templating;

use Exception;
use Catlyn\Config;
use Catlyn\Twig\Sandbox\SandboxRenderer;
use LogicException;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Renders templates with Twig. Kept under its old name so existing services
 * and templates that use it keep working after symfony/templating was removed.
 *
 * @internal
 */
class TwigDefaultDelegatingEngine
{
    public function __construct(protected Environment $twig, protected Config $config)
    {
    }

    public function exists(string $name): bool
    {
        return $this->twig->getLoader()->exists($name);
    }

    /**
     *
     *
     * @throws Exception
     */
    public function render(string $name, array $parameters = []): string
    {
        return $this->twig->render($name, $parameters);
    }

    public function supports(string $name): bool
    {
        return true;
    }

    /**
     * @param bool $sandboxed no longer supported: the main environment is never switched into
     *                        sandbox mode. Render user-written templates with
     *                        \Catlyn\Twig\Sandbox\SandboxRenderer instead.
     */
    public function getTwigEnvironment(bool $sandboxed = false): Environment
    {
        if ($sandboxed) {
            throw new LogicException(sprintf('The main Twig environment cannot be sandboxed, use %s to render user-written templates.', SandboxRenderer::class));
        }

        return $this->twig;
    }

    /**
     *
     *
     * @throws Exception
     */
    public function renderResponse(string $view, array $parameters = [], ?Response $response = null): Response
    {
        if (null === $response) {
            $response = new Response();
        }

        $response->setContent($this->render($view, $parameters));

        return $response;
    }
}
