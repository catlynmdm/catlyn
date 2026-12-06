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

namespace Catlyn\Model\DataObject\ClassDefinition\Data;

use Catlyn\Model;
use Catlyn\Model\DataObject\ClassDefinition\DynamicOptionsProvider\CountryOptionsProvider;
use Catlyn\Model\DataObject\Concrete;

class Country extends Model\DataObject\ClassDefinition\Data\Select
{
    use Model\DataObject\Traits\DataWidthTrait;

    /**
     * Restrict selection to comma-separated list of countries.
     *
     * @internal
     *
     */
    public ?string $restrictTo = null;

    public function isDiffChangeAllowed(Concrete $object, array $params = []): bool
    {
        return true;
    }

    public function setRestrictTo(array|string|null $restrictTo): void
    {
        /**
         * @extjs6
         */
        if (is_array($restrictTo)) {
            $restrictTo = implode(',', $restrictTo);
        }

        $this->restrictTo = $restrictTo;
    }

    public function getRestrictTo(): ?string
    {
        return $this->restrictTo;
    }

    public function isFilterable(): bool
    {
        return true;
    }

    public function getOptionsProviderClass(): string
    {
        return '@' . CountryOptionsProvider::class;
    }

    public function getFieldType(): string
    {
        return 'country';
    }
}
