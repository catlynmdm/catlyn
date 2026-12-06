<?php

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

namespace Catlyn\Bundle\SeoBundle\Controller\Traits;

use Catlyn\Bundle\AdminBundle\Controller\Traits\DocumentTreeConfigTrait;
use Catlyn\Model\Element\ElementInterface;

if (trait_exists(DocumentTreeConfigTrait::class)) {
    /**
     * @internal
     */
    trait DocumentTreeConfigWrapperTrait
    {
        use DocumentTreeConfigTrait;
    }
} else {
    /**
     * @internal
     */
    trait DocumentTreeConfigWrapperTrait
    {
        public function getTreeNodeConfig(ElementInterface $element): array
        {
            return [];
        }
    }
}
