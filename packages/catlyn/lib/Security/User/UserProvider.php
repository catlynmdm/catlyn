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

namespace Catlyn\Security\User;

use Catlyn\Model\User as CatlynUser;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class UserProvider implements UserProviderInterface
{
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $catlynUser = CatlynUser::getByName($identifier);

        if ($catlynUser) {
            return $this->buildUser($catlynUser);
        }

        throw new UserNotFoundException(sprintf('User %s was not found', $identifier));
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            // user is not supported - we only support catlyn users
            throw new UnsupportedUserException();
        }

        /** @var CatlynUser $refreshedCatlynUser */
        $refreshedCatlynUser = CatlynUser::getById($user->getId());

        return $this->buildUser($refreshedCatlynUser);
    }

    protected function buildUser(CatlynUser $catlynUser): User
    {
        return new User($catlynUser);
    }

    public function supportsClass(string $class): bool
    {
        return $class === User::class;
    }
}
