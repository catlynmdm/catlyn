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

namespace Catlyn\Model\DataObject;

interface OwnerAwareFieldInterface
{
    /**
     * @return $this
     */
    public function _setOwner(mixed $owner): static;

    public function _setOwnerFieldname(?string $fieldname): static;

    public function _setOwnerLanguage(?string $language): static;

    public function _getOwner(): mixed;

    public function _getOwnerFieldname(): ?string;

    public function _getOwnerLanguage(): ?string;
}
