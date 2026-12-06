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

namespace Catlyn\Model\DataObject\ClassDefinition;

use Catlyn\Model\DataObject\Concrete;

interface PreviewGeneratorInterface
{
    public const PARAMETER_SITE = 'site';

    public const PARAMETER_LOCALE = 'locale';

    public function generatePreviewUrl(Concrete $object, array $params): string;

    /**
     * @return list<array{name: string, label: string, value: array<string, string>, defaultValue: int|string|null}>
     */
    public function getPreviewConfig(Concrete $object): array;
}
