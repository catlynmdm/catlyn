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

use Catlyn\Model;

/**
 * @method \Catlyn\Model\Document\Editable\Dao getDao()
 */
class Select extends Model\Document\Editable
{
    /**
     * Contains the current selected value
     *
     * @internal
     */
    protected ?string $text = null;

    public function getType(): string
    {
        return 'select';
    }

    public function getData(): mixed
    {
        return (string) $this->text;
    }

    public function getText(): string
    {
        return $this->getData();
    }

    public function frontend()
    {
        return $this->text;
    }

    public function setDataFromResource(mixed $data): static
    {
        $this->text = (string)$data;

        return $this;
    }

    public function setDataFromEditmode(mixed $data): static
    {
        $this->text = (string)$data;

        return $this;
    }

    public function isEmpty(): bool
    {
        return empty($this->text);
    }
}
