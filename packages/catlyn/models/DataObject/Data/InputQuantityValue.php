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

namespace Catlyn\Model\DataObject\Data;

use Exception;
use Catlyn;
use Catlyn\Model\DataObject\QuantityValue\Unit;

class InputQuantityValue extends AbstractQuantityValue
{
    protected string|null $value = null;

    public function __construct(?string $value = null, Unit|string|null $unit = null)
    {
        $this->value = $value;
        parent::__construct($unit);
    }

    public function setValue(string|null $value): void
    {
        $this->value = $value;
        $this->markMeDirty();
    }

    public function getValue(): string|null
    {
        return $this->value;
    }

    /**
     * @throws Exception
     */
    public function __toString(): string
    {
        $value = $this->getValue();
        if ($this->getUnit() instanceof Unit) {
            $translator = Catlyn::getContainer()->get('translator');
            $value .= ' ' . $translator->trans($this->getUnit()->getAbbreviation(), [], 'admin');
        }

        return $value ?? '';
    }
}
