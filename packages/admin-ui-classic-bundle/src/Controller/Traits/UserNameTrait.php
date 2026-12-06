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

namespace Catlyn\Bundle\AdminBundle\Controller\Traits;

use Catlyn\Model\User;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
trait UserNameTrait
{
    protected TranslatorInterface $translator;

    #[Required]
    public function setTranslator(TranslatorInterface $translator): void
    {
        $this->translator = $translator;
    }

    /**
     * @param int|null $userId The User ID.
     *
     * @return array{userName: string, fullName: string}
     */
    protected function getUserName(?int $userId = null): array
    {
        if ($userId === null) {
            return [
                'userName' => '',
                'fullName' => $this->translator->trans('user_unknown', [], 'admin'),
            ];
        }

        $user = User::getById($userId);

        if (empty($user)) {
            return [
                'userName' => '',
                'fullName' => $this->translator->trans('user_unknown', [], 'admin'),
            ];
        }

        return [
            'userName' => $user->getName(),
            'fullName' => (empty($user->getFullName()) ? $user->getName() : $user->getFullName()),
        ];
    }
}
