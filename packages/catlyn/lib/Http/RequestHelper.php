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

use LogicException;
use Catlyn;
use Catlyn\Tool\Authentication;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\RequestContext;

class RequestHelper
{
    const ATTRIBUTE_FRONTEND_REQUEST = '_catlyn_frontend_request';

    protected RequestStack $requestStack;

    protected RequestContext $requestContext;

    public function __construct(RequestStack $requestStack, RequestContext $requestContext)
    {
        $this->requestStack = $requestStack;
        $this->requestContext = $requestContext;
    }

    public function hasCurrentRequest(): bool
    {
        return null !== $this->requestStack->getCurrentRequest();
    }

    public function getCurrentRequest(): Request
    {
        if (!$this->requestStack->getCurrentRequest()) {
            throw new LogicException('A Request must be available.');
        }

        return $this->requestStack->getCurrentRequest();
    }

    public function getRequest(?Request $request = null): Request
    {
        if (null === $request) {
            $request = $this->getCurrentRequest();
        }

        return $request;
    }

    public function hasMainRequest(): bool
    {
        return null !== $this->requestStack->getMainRequest();
    }

    public function getMainRequest(): Request
    {
        $mainRequest = $this->requestStack->getMainRequest();
        if (null === $mainRequest) {
            throw new LogicException('There is no main request available.');
        }

        return $mainRequest;
    }

    public function popRequest(): Request
    {
        return $this->requestStack->pop();
    }

    public function pushRequest(Request $request): void
    {
        $this->requestStack->push($request);
    }

    public function isFrontendRequest(?Request $request = null): bool
    {
        $request = $this->getRequest($request);
        $attribute = self::ATTRIBUTE_FRONTEND_REQUEST;

        if ($request->attributes->has($attribute)) {
            return (bool)$request->attributes->get($attribute);
        }

        $frontendRequest = $this->detectFrontendRequest($request);

        $request->attributes->set($attribute, $frontendRequest);

        return $frontendRequest;
    }

    /**
     * TODO use catlyn context here?
     */
    private function detectFrontendRequest(Request $request): bool
    {
        if (Catlyn::inAdmin()) {
            return false;
        }

        if (preg_match('@^/admin.*@', $request->getRequestUri())) {
            return false;
        }

        return true;
    }

    /**
     * Can be used to check if a user is trying to access the object preview and is allowed to do so.
     *
     *
     */
    public function isObjectPreviewRequestByAdmin(?Request $request = null): bool
    {
        $request = $this->getRequest($request);

        return $request->query->has('catlyn_object_preview')
            && Authentication::isValidUser(Authentication::authenticateSession($request));
    }

    /**
     * E.g. editmode, preview, version preview, always when it is a "frontend-request", but called out of the admin
     *
     *
     */
    public function isFrontendRequestByAdmin(?Request $request = null): bool
    {
        $request = $this->getRequest($request);

        $keys = [
            'catlyn_editmode',
            'catlyn_preview',
            'catlyn_admin',
            'catlyn_object_preview',
            'catlyn_version',
        ];

        foreach ($keys as $key) {
            if ($request->query->get($key) || $request->request->get($key)) {
                return true;
            }
        }

        if (preg_match('@^/admin/document_tag/renderlet@', $request->getRequestUri())) {
            return true;
        }

        return false;
    }

    /**
     * Get an anonymized client IP from the request
     *
     * @internal
     *
     *
     */
    public function getAnonymizedClientIp(?Request $request = null): string
    {
        $request = $this->getRequest($request);

        return $this->anonymizeIp($request->getClientIp());
    }

    /**
     * Anonymize IP: replace the last octet with 255
     */
    private function anonymizeIp(string $ip): string
    {
        $aip = substr($ip, 0, strrpos($ip, '.') + 1);
        $aip .= '255';

        return $aip;
    }

    /**
     *
     *
     * @internal
     */
    public function createRequestWithContext(string $uri = '/', ?string $host = null): Request
    {
        $port = '';
        $scheme = $this->requestContext->getScheme();
        if ($host) {
            $this->requestContext->setHost($host);
        }

        if ('http' === $scheme && 80 !== $this->requestContext->getHttpPort()) {
            $port = ':'.$this->requestContext->getHttpPort();
        } elseif ('https' === $scheme && 443 !== $this->requestContext->getHttpsPort()) {
            $port = ':'.$this->requestContext->getHttpsPort();
        }

        $request = Request::create(
            $scheme .'://'. $this->requestContext->getHost().$port.$this->requestContext->getBaseUrl().$uri,
            $this->requestContext->getMethod(),
            $this->requestContext->getParameters()
        );

        return $request;
    }

    /**
     * Gets the current session from RequestStack
     *
     * @throws SessionNotFoundException
     */
    public function getSession(): SessionInterface
    {
        return $this->requestStack->getSession();
    }
}
