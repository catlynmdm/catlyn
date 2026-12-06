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

use Catlyn\Bundle\AdminBundle\Security\Authentication\Token\TwoFactorRequiredToken;
use Catlyn\Cache\RuntimeCache;
use Catlyn\Http\RequestParams;
use Catlyn\Model\User as UserModel;
use Catlyn\Security\User\User;
use Catlyn\Tool\Admin;
use Catlyn\Tool\Authentication;
use Catlyn\Tool\Session;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBagInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
abstract class AdminAbstractAuthenticator extends AbstractAuthenticator implements LoggerAwareInterface
{
    public const CATLYN_ADMIN_LOGIN = 'catlyn_admin_login';

    public const CATLYN_ADMIN_LOGIN_CHECK = 'catlyn_admin_login_check';

    use LoggerAwareTrait;

    protected bool $twoFactorRequired = false;

    public function __construct(
        protected EventDispatcherInterface $dispatcher,
        protected RouterInterface $router,
        protected TranslatorInterface $translator
    ) {
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $requestParameters = [
            'auth_failed' => 'true',
        ];

        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            $requestParameters = [
                'too_many_attempts' => $this->translator->trans($exception->getMessageKey(), $exception->getMessageData(), 'admin'),
            ];
        }
        $url = $this->router->generate(self::CATLYN_ADMIN_LOGIN, $requestParameters);

        return new RedirectResponse($url);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $securityUser = $token->getUser();
        if (!$securityUser instanceof User) {
            throw new \Exception('Invalid user object. User has to be instance of ' . User::class);
        }

        /** @var UserModel $user */
        $user = $securityUser->getUser();

        // set user language
        $request->setLocale($user->getLanguage());
        if ($this->translator instanceof LocaleAwareInterface) {
            $this->translator->setLocale($user->getLanguage());
        }

        // set user on runtime cache for legacy compatibility
        RuntimeCache::set('catlyn_admin_user', $user);

        if ($user->isAdmin()) {
            if (Admin::isMaintenanceModeScheduledForLogin()) {
                Admin::activateMaintenanceMode($request->getSession()->getId());
                Admin::unscheduleMaintenanceModeOnLogin();
            }
        }

        // as we authenticate statelessly (short lived sessions) the authentication is called for
        // every request. therefore we only redirect if we're on the login page
        if (!in_array($request->attributes->get('_route'), [
            self::CATLYN_ADMIN_LOGIN,
            self::CATLYN_ADMIN_LOGIN_CHECK,
        ])) {
            return null;
        }

        if (RequestParams::get($request, 'deeplink') && RequestParams::get($request, 'deeplink') !== 'true') {
            $url = $this->router->generate('catlyn_admin_login_deeplink');
            $url .= '?' . RequestParams::get($request, 'deeplink');
        } else {
            $url = $this->router->generate('catlyn_admin_index', [
                '_dc' => time(),
                'perspective' => strip_tags(RequestParams::get($request, 'perspective', '')),
            ]);
        }

        if ($url) {
            $response = new RedirectResponse($url);
            $response->headers->setCookie(new Cookie('catlyn_admin_sid', 'true'));

            return $response;
        }

        return null;
    }

    protected function saveUserToSession(User $user, SessionInterface $session): void
    {
        if (Authentication::isValidUser($user->getUser())) {
            $catlynUser = $user->getUser();

            Session::useBag($session, function (AttributeBagInterface $adminSession, SessionInterface $session) use ($catlynUser) {
                $session->migrate();
                $adminSession->set('user', $catlynUser);
            });
        }
    }

    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        if ($this->twoFactorRequired) {
            return new TwoFactorRequiredToken(
                $passport->getUser(),
                $firewallName,
                $passport->getUser()->getRoles()
            );
        } else {
            return parent::createToken($passport, $firewallName);
        }
    }
}
