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

use Catlyn\Http\ResponseHelper;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @internal
 */
trait ResponseInjectionTrait
{
    private ResponseHelper $responseHelper;

    #[Required]
    public function setResponseHelper(ResponseHelper $responseHelper): void
    {
        $this->responseHelper = $responseHelper;
    }

    protected function isHtmlResponse(Response $response): bool
    {
        return $this->responseHelper->isHtmlResponse($response);
    }

    protected function injectBeforeHeadEnd(Response $response, string $code): void
    {
        $content = $response->getContent();

        // search for the end <head> tag, and insert the code before
        // this method is much faster than using simple_html_dom and uses less memory
        $headEndPosition = strripos($content, '</head>');

        if (false !== $headEndPosition) {
            $content = substr_replace($content, $code . '</head>', $headEndPosition, 7);
        }

        $response->setContent($content);
    }
}
