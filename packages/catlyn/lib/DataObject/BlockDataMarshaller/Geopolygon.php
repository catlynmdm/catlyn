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

namespace Catlyn\DataObject\BlockDataMarshaller;

use Catlyn\Marshaller\MarshallerInterface;

/**
 * @internal
 */
class Geopolygon implements MarshallerInterface
{
    public function marshal(mixed $value, array $params = []): mixed
    {
        if (is_array($value)) {
            $resultItems = [];
            foreach ($value as $p) {
                $resultItems[] = [$p['latitude'], $p['longitude']];
            }

            $result = ['value' => json_encode($resultItems)];

            return $result;
        }

        return null;
    }

    public function unmarshal(mixed $value, array $params = []): mixed
    {
        if ($value['value'] ?? null) {
            $value = json_decode($value['value'], true);
            $result = [];

            if (is_array($value)) {
                foreach ($value as $point) {
                    $result[] = [
                        'latitude' => $point[0],
                        'longitude' => $point[1],
                    ];
                }
            }

            return $result;
        }

        return null;
    }
}
