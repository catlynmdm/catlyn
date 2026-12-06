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

namespace Catlyn\Bundle\AdminBundle\Helper;

use Catlyn;
use Catlyn\Security\User\User as UserProxy;

/**
 * @internal
 */
final class User
{
    protected const DEFAULT_KEY_BINDINGS = 'default_key_bindings';

    /**
     * @internal
     */
    public static function getDefaultKeyBindings(Catlyn\Model\User|UserProxy|null $user = null): string
    {
        if ($user instanceof Catlyn\Model\User && $user->getKeyBindings()) {
            return $user->getKeyBindings();
        }

        $defaultKeyBindings = [];
        $container = Catlyn::getContainer();
        $userConfig = $container->getParameter('catlyn_admin.user');
        // make sure the default key binding node is in the config
        if (is_array($userConfig) && array_key_exists(self::DEFAULT_KEY_BINDINGS, $userConfig)) {
            $defaultKeyBindingsConfig = $userConfig[self::DEFAULT_KEY_BINDINGS];
            if (!empty($defaultKeyBindingsConfig)) {
                foreach ($defaultKeyBindingsConfig as $keys) {
                    $defaultKeyBinding = [];
                    // we do not check if the keys are empty because key is required
                    foreach ($keys as $index => $value) {
                        if ($index === 'key') {
                            $value = ord($value);
                        }
                        $defaultKeyBinding[$index] = $value;
                    }
                    $defaultKeyBindings[] = $defaultKeyBinding;
                }
            }
        }

        return json_encode($defaultKeyBindings);
    }
}
