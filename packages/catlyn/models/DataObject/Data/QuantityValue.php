<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\Model\DataObject\Data;

use Exception;
use NumberFormatter;
use Catlyn;
use Catlyn\Localization\LocaleServiceInterface;
use Catlyn\Model\DataObject\QuantityValue\Unit;

class QuantityValue extends AbstractQuantityValue
{
    protected float|int|string|null $value = null;

    public function __construct(float|int|string|null $value = null, Unit|string $unit = null)
    {
        $this->value = $value;
        parent::__construct($unit);
    }

    public function setValue(float|int|string|null $value): void
    {
        $this->value = $value;
        $this->markMeDirty();
    }

    public function getValue(): float|int|string|null
    {
        return $this->value;
    }

    /**
     * @throws Exception
     */
    public function __toString(): string
    {
        $value = $this->getValue();
        if (is_numeric($value)) {
            $locale = Catlyn::getContainer()->get(LocaleServiceInterface::class)->findLocale();

            if ($locale) {
                $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);
                $value = $formatter->format((float) $value);
            }
        }

        $unit = $this->getUnit();
        if ($unit instanceof Unit) {
            if ($unit->getAbbreviation() === null) {
                $unitAbbreviation = $unit->getId();
            } else {
                $translator = Catlyn::getContainer()->get('translator');
                $unitAbbreviation = $translator->trans($unit->getAbbreviation(), [], 'admin');
            }

            $value .= ' ' . $unitAbbreviation;
        }

        return $value ? (string)$value : '';
    }
}
