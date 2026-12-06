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

namespace Catlyn\Tool;

/**
 * @internal
 */
class HtmlUtils
{
    /**
     * Builds an attribute string from an array of attributes
     *
     *
     */
    public static function assembleAttributeString(array $attributes, bool $omitNullValues = false): string
    {
        $parts = [];

        foreach ($attributes as $key => $value) {
            // do not output null values or use an attribute without
            // value depending on parameter
            if (null === $value) {
                if ($omitNullValues) {
                    continue;
                } else {
                    $parts[] = $key;
                }
            } else {
                $parts[] = sprintf('%s="%s"', $key, $value);
            }
        }

        return implode(' ', $parts);
    }
}
