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

namespace Catlyn\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Templating\EngineInterface;

abstract class Controller extends AbstractController
{
    protected function render(string $view, array $parameters = [], ?Response $response = null): Response
    {
        $templatingEngine = $this->container->get('catlyn.templating');
        if ($templatingEngine->isDelegate()) {
            $content = $templatingEngine->render($view, $parameters);
            if (null === $response) {
                $response = new Response();
            }

            $response->setContent($content);

            return $response;
        }

        return parent::render($view, $parameters, $response);
    }

    protected function stream(string $view, array $parameters = [], ?StreamedResponse $response = null): StreamedResponse
    {
        $templatingEngine = $this->container->get('catlyn.templating');
        if ($templatingEngine->isDelegate()) {
            $callback = function () use ($templatingEngine, $view, $parameters) {
                $templatingEngine->stream($view, $parameters);
            };

            if (null === $response) {
                return new StreamedResponse($callback);
            }

            $response->setCallback($callback);

            return $response;
        }

        return parent::stream($view, $parameters, $response);
    }

    protected function renderView(string $view, array $parameters = []): string
    {
        $templatingEngine = $this->container->get('catlyn.templating');
        if ($templatingEngine->isDelegate()) {
            return $templatingEngine->render($view, $parameters);
        }

        return parent::renderView($view, $parameters);
    }

    /**
     * @return string[]
     */
    public static function getSubscribedServices(): array
    {
        $services = parent::getSubscribedServices();
        $services['catlyn.templating'] = '?'.EngineInterface::class;

        return $services;
    }
}
