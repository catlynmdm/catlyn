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

use Carbon\Carbon;
use Catlyn\Tool\UserTimezone;

class Date extends Data
{
    public function getDataFromEditMode(mixed $data, array $params = []): mixed
    {
        return $this->normalize($data, $params);
    }

    public function normalize(mixed $value, array $params = []): mixed
    {
        if ($value && !is_numeric($value)) {
            $value = strtotime($value);
        }

        return $value;
    }

    public function getVersionPreview(mixed $value, array $params = []): string
    {
        if (!$value) {
            return '';
        }

        $date = Carbon::createFromTimestamp((int) $value, date_default_timezone_get());

        return UserTimezone::applyTimezone($date)->format('Y-m-d');
    }
}
