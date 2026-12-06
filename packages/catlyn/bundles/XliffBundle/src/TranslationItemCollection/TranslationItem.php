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

namespace Catlyn\Bundle\XliffBundle\TranslationItemCollection;

use Catlyn\Model\Element\ElementInterface;

class TranslationItem
{
    private string $type;

    private string $id;

    private ElementInterface $element;

    /**
     * TranslationItem constructor.
     *
     */
    public function __construct(string $type, string $id, ElementInterface $element)
    {
        $this->type = $type;
        $this->id = $id;
        $this->element = $element;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getElement(): ElementInterface
    {
        return $this->element;
    }
}
