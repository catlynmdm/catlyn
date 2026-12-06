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

use Catlyn\Model\DataObject\Traits\SimpleNormalizerTrait;
use Catlyn\Normalizer\NormalizerInterface;

abstract class Data implements DataDefinitionInterface, NormalizerInterface
{
    use SimpleNormalizerTrait;

    public function __toString(): string
    {
        return get_class($this);
    }

    public function transformGetterData(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function transformSetterData(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function getDataFromEditMode(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function getDataForResource(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function getDataFromResource(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function getDataForEditMode(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function isEmpty(mixed $data, array $params = []): bool
    {
        return empty($data);
    }

    public function checkValidity(mixed $data, array $params = []): void
    {
    }

    public function getDataForListfolderGrid(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function getDataFromListfolderGrid(mixed $data, array $params = []): mixed
    {
        return $data;
    }

    public function resolveDependencies(mixed $data, array $params = []): array
    {
        return [];
    }

    public function getVersionPreview(mixed $value, array $params = []): string
    {
        return (string)$value;
    }

    public function getDataForSearchIndex(mixed $data, array $params = []): ?string
    {
        if (is_scalar($data)) {
            return $params['name'] . ':' . $data;
        }

        return null;
    }
}
