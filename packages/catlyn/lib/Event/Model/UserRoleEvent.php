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

namespace Catlyn\Event\Model;

use Catlyn\Model\User\AbstractUser;
use Symfony\Contracts\EventDispatcher\Event;

class UserRoleEvent extends Event
{
    protected AbstractUser $userRole;

    /**
     * DocumentEvent constructor.
     *
     */
    public function __construct(AbstractUser $userRole)
    {
        $this->userRole = $userRole;
    }

    public function getUserRole(): AbstractUser
    {
        return $this->userRole;
    }

    public function setUserRole(AbstractUser $userRole): void
    {
        $this->userRole = $userRole;
    }
}
