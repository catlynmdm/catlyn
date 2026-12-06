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

interface OptionsProviderInterface
{
    public const TYPE_CONFIGURE = 'configure';

    public const TYPE_SELECT_OPTIONS = 'select_options';

    public const TYPE_CLASS = 'class';

    public const TYPES = [
        self::TYPE_CONFIGURE,
        self::TYPE_SELECT_OPTIONS,
        self::TYPE_CLASS,
    ];

    public function getOptionsProviderType(): ?string;

    public function setOptionsProviderType(?string $optionsProviderType): void;

    public function getOptionsProviderClass(): ?string;

    public function setOptionsProviderClass(?string $optionsProviderClass): void;

    public function getOptionsProviderData(): ?string;

    public function setOptionsProviderData(?string $optionsProviderData): void;

    public function useConfiguredOptions(): bool;
}
