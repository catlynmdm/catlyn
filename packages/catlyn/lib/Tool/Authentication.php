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

namespace Catlyn\Tool;

use Defuse\Crypto\Crypto;
use Defuse\Crypto\Exception\CryptoException;
use ErrorException;
use Exception;
use Catlyn;
use Catlyn\Config;
use Catlyn\Logger;
use Catlyn\Model\Exception\NotFoundException;
use Catlyn\Model\User;
use Catlyn\Security\User\UserProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;

class Authentication
{
    public static function authenticateSession(?Request $request = null): ?User
    {
        if (null === $request) {
            $request = Catlyn::getContainer()->get('request_stack')->getCurrentRequest();

            if (null === $request) {
                return null;
            }
        }

        $session = $request->hasPreviousSession() ? $request->getSession() : null;

        if (null === $session) {
            return null;
        }

        $token = $session->get('_security_catlyn_admin');
        $token = $token ? static::safelyUnserialize($token) : null;

        if ($token instanceof TokenInterface) {
            $token = static::refreshUser($token, Catlyn::getContainer()->get(UserProvider::class));
            $user = $token->getUser();

            if ($user instanceof \Catlyn\Security\User\User && self::isValidUser($user->getUser())) {
                $catlynUser = $user->getUser();
                $catlynUser->setLastLoginDate(); //set user current login date

                return $catlynUser;
            }
        }

        return null;
    }

    protected static function safelyUnserialize(string $serializedToken): mixed
    {
        $token = null;
        $prevUnserializeHandler = ini_set('unserialize_callback_func', __CLASS__.'::handleUnserializeCallback');
        $prevErrorHandler = set_error_handler(static function (int $type, string $msg, string $file, int $line, array $context = []) use (&$prevErrorHandler) {
            if (__FILE__ === $file) {
                throw new ErrorException($msg, 0x37313BC, $type, $file, $line);
            }

            return $prevErrorHandler ? $prevErrorHandler($type, $msg, $file, $line, $context) : false;
        });

        try {
            // only restore security tokens, users and Catlyn models, never arbitrary classes from the session payload
            $token = unserialize($serializedToken, [
                'allowed_classes' => Serialize::getTrustedClassesIn($serializedToken, [TokenInterface::class, UserInterface::class]),
            ]);
        } catch (ErrorException $e) {
            if (0x37313BC !== $e->getCode()) {
                throw $e;
            }
            Logger::warning('Failed to unserialize the security token from the session.', ['key' => 'catlyn_admin', 'received' => $serializedToken, 'exception' => $e]);
        } finally {
            restore_error_handler();
            ini_set('unserialize_callback_func', $prevUnserializeHandler);
        }

        return $token;
    }

    /**
     * @internal
     */
    public static function handleUnserializeCallback(string $class): never
    {
        throw new ErrorException('Class not found: '.$class, 0x37313BC);
    }

    protected static function refreshUser(TokenInterface $token, UserProvider $provider): ?TokenInterface
    {
        $user = $token->getUser();

        if (!$provider->supportsClass($user::class)) {
            return null;
        }

        try {
            $token->setUser($provider->refreshUser($user));

            return $token;
        } catch (UserNotFoundException $e) {
            Logger::warning('Username could not be found in the selected user provider.', ['username' => $e->getUserIdentifier(), 'provider' => $provider::class]);

            return null;
        }
    }

    public static function authenticateToken(string $token, bool $adminRequired = false): ?User
    {
        try {
            [$timestamp, $user] = self::tokenDecrypt($token);
        } catch (CryptoException|NotFoundException) {
            return null;
        }

        if (self::isValidUser($user)) {
            $user = User::getById($user->getId());

            // expiring the token
            $user->setPasswordRecoveryToken(null);
            $user->save();

            if ($adminRequired && !$user->isAdmin()) {
                return null;
            }

            try {
                $timeZone = date_default_timezone_get();
                date_default_timezone_set('UTC');

                if ($timestamp > time() || $timestamp < (time() - (60 * 60 * 24))) {
                    return null;
                }
            } finally {
                date_default_timezone_set($timeZone);
            }

            return $user;
        }

        return null;
    }

    public static function verifyPassword(User $user, string $password): bool
    {
        if (!$user->getPassword()) {
            // do not allow logins for users without a password
            return false;
        }

        if (!password_verify(self::preparePlainTextPassword($user->getName(), $password), $user->getPassword())) {
            return false;
        }

        $config = Config::getSystemConfiguration()['security']['password'];

        if (password_needs_rehash($user->getPassword(), $config['algorithm'], $config['options'])) {
            $user->setPassword(self::getPasswordHash($user->getName(), $password));
            $user->save();
        }

        return true;
    }

    public static function isValidUser(?User $user): bool
    {
        return $user instanceof User && $user->isActive() && $user->getId() && $user->getPassword();
    }

    /**
     *
     *
     * @throws Exception
     *
     * @internal
     */
    public static function getPasswordHash(string $username, string $plainTextPassword): string
    {
        $password = self::preparePlainTextPassword($username, $plainTextPassword);

        try {
            $config = Config::getSystemConfiguration()['security']['password'];
        } catch (Exception $e) {
            // default config in case kernel is not booted yet (e.g. in installer)
            $config = [
                'algorithm' => PASSWORD_DEFAULT,
                'options' => [],
            ];
        }

        if ($hash = password_hash($password, $config['algorithm'], $config['options'])) {
            return $hash;
        }

        throw new Exception('Unable to create password hash for user: ' . $username);
    }

    private static function preparePlainTextPassword(string $username, string $plainTextPassword): string
    {
        // Digest A1 hash, kept for backward compatibility with old password hashes.
        $salt = Config::getSystemConfiguration('security')['password']['salt'];

        return md5($username . ':' . $salt . ':' . $plainTextPassword);
    }

    /**
     * @internal
     */
    public static function generateToken(string $username): string
    {
        $user = User::getByName($username);

        return self::generateTokenByUser($user);
    }

    /**
     * @internal
     */
    public static function generateTokenByUser(User $user): string
    {
        $secret = Catlyn::getContainer()->getParameter('secret');

        $data = time() - 1 . '|' . $user->getName();
        $token = Crypto::encryptWithPassword($data, $secret);

        $user->setPasswordRecoveryToken($token);
        $user->save();

        return $token;
    }

    /**
     * @throws NotFoundException if token does not belong to any user
     * @throws CryptoException
     */
    private static function tokenDecrypt(string $token): array
    {
        $user = new User();
        $user->getDao()->getByPasswordRecoveryToken($token);

        $secret = Catlyn::getContainer()->getParameter('secret');
        $decrypted = Crypto::decryptWithPassword($token, $secret);

        $explode = explode('|', $decrypted);

        return [$explode[0], $user];
    }
}
