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

namespace Catlyn\Bundle\GlossaryBundle\Model\Glossary;

use Catlyn\Bundle\GlossaryBundle\Model\Glossary;
use Catlyn\Model\Listing\AbstractListing;

/**
 * @method Listing\Dao getDao()
 * @method Glossary[] load()
 * @method Glossary|false current()
 * @method int getTotalCount()
 * @method list<array<string,mixed>> getDataArray()
 */
class Listing extends AbstractListing
{
    /**
     * @return Glossary[]
     */
    public function getGlossary(): array
    {
        return $this->getData();
    }

    /**
     * @param Glossary[]|null $glossary
     *
     * @return $this
     */
    public function setGlossary(?array $glossary): static
    {
        return $this->setData($glossary);
    }
}
