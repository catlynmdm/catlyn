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

namespace Catlyn\Helper;

use League\Csv\EscapeFormula;

/**
 * @deprecated and will be removed in Catlyn 12. Use \League\Csv\EscapeFormula instead.
 */
class CsvFormulaFormatter extends EscapeFormula
{
    public function unEscapeField(mixed $field): string
    {
        trigger_deprecation(
            'catlyn/catlyn',
            '11.1.0',
            sprintf('The "%s" class is deprecated, use "%s" instead.', __CLASS__, EscapeFormula::class)
        );

        if (isset($field[0], $field[1])
            && $field[0] === $this->getEscape()
            && in_array($field[1], $this->getSpecialCharacters())
        ) {
            return ltrim($field, $field[0]);
        }

        return $field;
    }
}
