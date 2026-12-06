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

namespace Catlyn\Model\Document\Editable;

use Carbon\Carbon;
use DateTimeInterface;
use Catlyn\Model;

/**
 * @method \Catlyn\Model\Document\Editable\Dao getDao()
 */
class Date extends Model\Document\Editable implements EditmodeDataInterface
{
    /**
     * Contains the date
     *
     * @internal
     *
     */
    protected ?\Carbon\Carbon $date = null;

    public function getType(): string
    {
        return 'date';
    }

    public function getData(): mixed
    {
        return $this->date;
    }

    public function getDate(): ?\Carbon\Carbon
    {
        return $this->getData();
    }

    public function getDataEditmode(): ?int
    {
        if ($this->date) {
            return $this->date->getTimestamp();
        }

        return null;
    }

    public function frontend()
    {
        if ($this->date instanceof Carbon) {
            if (isset($this->config['outputIsoFormat']) && $this->config['outputIsoFormat']) {
                return $this->date->isoFormat($this->config['outputIsoFormat']);
            } elseif (isset($this->config['outputFormat']) && $this->config['outputFormat']) {
                trigger_deprecation(
                    'catlyn/catlyn',
                    '11.2',
                    'Using "outputFormat" config for %s editable is deprecated, use "outputIsoFormat" config instead.',
                    __CLASS__
                );

                return $this->date->isoFormat(self::strftimeToIsoFormat($this->config['outputFormat']));
            } else {
                if (isset($this->config['format']) && $this->config['format']) {
                    $format = $this->config['format'];
                } else {
                    $format = DateTimeInterface::ATOM;
                }

                return $this->date->format($format);
            }
        }

        return '';
    }

    public function getDataForResource(): mixed
    {
        if ($this->date) {
            return $this->date->getTimestamp();
        }

        return null;
    }

    public function setDataFromResource(mixed $data): static
    {
        if ($data) {
            $this->setDateFromTimestamp((int)$data);
        }

        return $this;
    }

    public function setDataFromEditmode(mixed $data): static
    {
        if (strlen((string) $data) > 5) {
            $timestamp = strtotime($data);
            $this->setDateFromTimestamp($timestamp);
        }

        return $this;
    }

    public function isEmpty(): bool
    {
        if ($this->date) {
            return false;
        }

        return true;
    }

    private function setDateFromTimestamp(int $timestamp): void
    {
        $this->date = new Carbon();
        $this->date->setTimestamp($timestamp);
    }

    /**
     * Converts a strftime() pattern to Carbon's isoFormat(), so the deprecated
     * "outputFormat" option keeps working with Carbon 3.
     */
    private static function strftimeToIsoFormat(string $format): string
    {
        $map = [
            'a' => 'ddd', 'A' => 'dddd', 'd' => 'DD', 'e' => 'D', 'j' => 'DDDD', 'u' => 'E', 'w' => 'd',
            'U' => 'ww', 'V' => 'WW', 'W' => 'ww', 'b' => 'MMM', 'h' => 'MMM', 'B' => 'MMMM', 'm' => 'MM',
            'y' => 'YY', 'Y' => 'YYYY', 'g' => 'GG', 'G' => 'GGGG', 'H' => 'HH', 'k' => 'H', 'I' => 'hh',
            'l' => 'h', 'M' => 'mm', 'p' => 'A', 'P' => 'a', 'r' => 'hh:mm:ss A', 'R' => 'HH:mm', 'S' => 'ss',
            'T' => 'HH:mm:ss', 'X' => 'LTS', 'z' => 'ZZ', 'Z' => 'z', 'c' => 'llll', 'D' => 'MM/DD/YY',
            'F' => 'YYYY-MM-DD', 's' => 'X', 'x' => 'L',
        ];
        $literals = ['n' => "\n", 't' => "\t", '%' => '%'];

        $result = '';
        $literal = '';
        $length = strlen($format);
        for ($i = 0; $i < $length; $i++) {
            $char = $format[$i];
            $code = $format[$i + 1] ?? '';
            if ($char === '%' && isset($map[$code])) {
                $result .= ($literal !== '' ? '[' . $literal . ']' : '') . $map[$code];
                $literal = '';
                $i++;
            } elseif ($char === '%' && isset($literals[$code])) {
                $literal .= $literals[$code];
                $i++;
            } elseif ($char === ']') {
                // "]" cannot be escaped inside brackets, but is plain text outside them
                $result .= ($literal !== '' ? '[' . $literal . ']' : '') . ']';
                $literal = '';
            } else {
                $literal .= $char;
            }
        }

        return $result . ($literal !== '' ? '[' . $literal . ']' : '');
    }
}
