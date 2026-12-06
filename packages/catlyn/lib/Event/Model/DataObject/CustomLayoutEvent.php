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

namespace Catlyn\Event\Model\DataObject;

use Catlyn\Model\DataObject\ClassDefinition;
use Symfony\Contracts\EventDispatcher\Event;

class CustomLayoutEvent extends Event
{
    protected ClassDefinition\CustomLayout $customLayout;

    /**
     * DocumentEvent constructor.
     *
     */
    public function __construct(ClassDefinition\CustomLayout $customLayout)
    {
        $this->customLayout = $customLayout;
    }

    public function getCustomLayout(): ClassDefinition\CustomLayout
    {
        return $this->customLayout;
    }

    public function setCustomLayout(ClassDefinition\CustomLayout $customLayout): void
    {
        $this->customLayout = $customLayout;
    }
}
