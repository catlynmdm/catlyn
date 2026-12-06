<?php

declare(strict_types = 1);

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

namespace Catlyn\Loader\ImplementationLoader;

/**
 * @internal
 */
interface LoaderInterface
{
    /**
     * Checks if implementation is supported
     *
     *
     */
    public function supports(string $name): bool;

    /**
     * Builds an implementation instance
     *
     *
     */
    public function build(string $name, array $params = []): mixed;
}
