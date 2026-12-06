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

namespace Catlyn\Model\Asset\MetaData\ClassDefinition\Data;

use Exception;

interface DataDefinitionInterface
{
    public function isEmpty(mixed $data, array $params = []): bool;

    /**
     *
     * @throws Exception
     */
    public function checkValidity(mixed $data, array $params = []): void;

    public function getDataForListfolderGrid(mixed $data, array $params = []): mixed;

    public function getDataFromEditMode(mixed $data, array $params = []): mixed;

    public function getDataFromListfolderGrid(mixed $data, array $params = []): mixed;

    public function resolveDependencies(mixed $data, array $params = []): array;
}
