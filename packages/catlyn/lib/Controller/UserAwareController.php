<?php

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

use Catlyn\Logger;
use Catlyn\Model\User;
use Catlyn\Security\User\TokenStorageUserResolver;
use Catlyn\Security\User\User as UserProxy;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Contracts\Service\Attribute\Required;
use Throwable;

abstract class UserAwareController extends Controller
{
    protected TokenStorageUserResolver $tokenResolver;

    #[Required]
    public function setTokenResolver(TokenStorageUserResolver $tokenResolver): void
    {
        $this->tokenResolver = $tokenResolver;
    }

    /**
     * Get user from user proxy object which is registered on security component
     */
    protected function getCatlynUser(bool $proxyUser = false): UserProxy|User|null
    {
        if ($proxyUser) {
            return $this->tokenResolver->getUserProxy();
        }

        return $this->tokenResolver->getUser();
    }

    /**
     * Check user permission
     *
     * @throws AccessDeniedHttpException
     */
    protected function checkPermission(string $permission): void
    {
        if (!$this->getCatlynUser() || !$this->getCatlynUser()->isAllowed($permission)) {
            Logger::error(
                'User {user} attempted to access {permission}, but has no permission to do so',
                [
                    'user' => $this->getCatlynUser()?->getName(),
                    'permission' => $permission,
                ]
            );

            throw $this->createAccessDeniedHttpException();
        }
    }

    protected function createAccessDeniedHttpException(
        string $message = 'Access Denied.',
        ?Throwable $previous = null,
        int $code = 0,
        array $headers = []
    ): AccessDeniedHttpException {
        // $headers parameter not supported by Symfony 3.4
        return new AccessDeniedHttpException($message, $previous, $code, $headers);
    }

    /**
     * @param string[] $permissions
     */
    protected function checkPermissionsHasOneOf(array $permissions): void
    {
        $allowed = false;
        $permission = null;
        foreach ($permissions as $permission) {
            if ($this->getCatlynUser()->isAllowed($permission)) {
                $allowed = true;

                break;
            }
        }

        if (!$this->getCatlynUser() || !$allowed) {
            Logger::error(
                'User {user} attempted to access {permission}, but has no permission to do so',
                [
                    'user' => $this->getCatlynUser()->getName(),
                    'permission' => $permission,
                ]
            );

            throw new AccessDeniedHttpException('Attempt to access ' . $permission . ', but has no permission to do so.');
        }
    }

    /**
     * Check permission against all controller actions. Can optionally exclude a list of actions.
     */
    protected function checkActionPermission(ControllerEvent $event, string $permission, array $unrestrictedActions = []): void
    {
        $actionName = null;
        $controller = $event->getController();

        if (is_array($controller) && count($controller) === 2 && is_string($controller[1])) {
            $actionName = $controller[1];
        }

        if (null === $actionName || !in_array($actionName, $unrestrictedActions)) {
            $this->checkPermission($permission);
        }
    }
}
