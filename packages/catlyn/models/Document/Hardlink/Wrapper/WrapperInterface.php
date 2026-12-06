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

namespace Catlyn\Model\Document\Hardlink\Wrapper;

use Catlyn\Model\Document;
use Catlyn\Model\Element\ElementInterface;

interface WrapperInterface extends ElementInterface
{
    /**
     * @return $this
     */
    public function setHardLinkSource(Document\Hardlink $hardLinkSource): static;

    public function getHardLinkSource(): Document\Hardlink;

    /**
     * @return $this
     */
    public function setSourceDocument(Document $sourceDocument): static;

    public function getSourceDocument(): ?Document;
}
