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

use Catlyn\Model\DataObject\Objectbrick\Definition;
use Symfony\Contracts\EventDispatcher\Event;

class ObjectbrickDefinitionEvent extends Event
{
    protected Definition $objectbrickDefinition;

    public function __construct(Definition $objectbrickDefinition)
    {
        $this->objectbrickDefinition = $objectbrickDefinition;
    }

    public function getObjectbrickDefinition(): Definition
    {
        return $this->objectbrickDefinition;
    }

    public function setObjectbrickDefinition(Definition $objectbrickDefinition): void
    {
        $this->objectbrickDefinition = $objectbrickDefinition;
    }
}
