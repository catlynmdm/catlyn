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

namespace Catlyn\Security\User;

use Catlyn\Security\User\Exception\InvalidUserException;
use Catlyn\Tool\Authentication;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\InMemoryUserChecker;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * We're calling the valid user check in pre and post auth as it is cheap and
 * we're also dealing with pre authenticated tokens.
 */
class UserChecker extends InMemoryUserChecker
{
    public function checkPreAuth(UserInterface $user): void
    {
        $this->checkValidUser($user);

        parent::checkPreAuth($user);
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        $this->checkValidUser($user);

        /** @var User $user */
        $catlynUser = $user->getUser();

        // this is to reduce potential many last login update queries within a small time frame
        if ($catlynUser->getLastLogin() <= time() - 60) {
            $catlynUser->setLastLoginDate(); //set user current login date
        }

        parent::checkPostAuth($user);
    }

    private function checkValidUser(UserInterface $user): void
    {
        if (!($user instanceof User && Authentication::isValidUser($user->getUser()))) {
            $ex = new InvalidUserException('User is no valid Catlyn admin user');
            $ex->setUser($user);

            throw $ex;
        }
    }
}
