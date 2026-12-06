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

namespace Catlyn\Bundle\AdminBundle\Security\Authenticator;

use Catlyn\Http\RequestParams;
use Catlyn\Security\User\User;
use Catlyn\Tool\Authentication;
use Catlyn\Tool\Session;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * @internal
 */
class AdminTokenAuthenticator extends AdminAbstractAuthenticator
{
    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === self::CATLYN_ADMIN_LOGIN_CHECK
            && RequestParams::get($request, 'token');
    }

    public function authenticate(Request $request): Passport
    {
        $catlynUser = Authentication::authenticateToken(RequestParams::get($request, 'token'));

        if ($catlynUser) {
            $catlynUser->setTwoFactorAuthentication('required', false);

            $userBadge = new UserBadge($catlynUser->getUsername(), function () use ($catlynUser) {
                return new User($catlynUser);
            });

            if (RequestParams::get($request, 'reset', false)) {
                // save the information to session when the user want's to reset the password
                // this is because otherwise the old password is required => see also CATLYN-1468

                Session::useBag($request->getSession(), function (AttributeBagInterface $adminSession) {
                    $adminSession->set('password_reset', true);
                });
            }

            return new SelfValidatingPassport($userBadge);
        }

        throw new AuthenticationException('Failed to authenticate with username and token');
    }
}
