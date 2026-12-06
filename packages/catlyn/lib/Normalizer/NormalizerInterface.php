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

namespace Catlyn\Normalizer;

/**
 * Marker interface for data types that support normalization/denormalization
 */
interface NormalizerInterface
{
    public function normalize(mixed $value, array $params = []): mixed;

    public function denormalize(mixed $value, array $params = []): mixed;
}
