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

use Catlyn\Model\DataObject\Fieldcollection\Definition;
use Symfony\Contracts\EventDispatcher\Event;

class FieldcollectionDefinitionEvent extends Event
{
    protected Definition $fieldcollectionDefinition;

    public function __construct(Definition $fieldcollectionDefinition)
    {
        $this->fieldcollectionDefinition = $fieldcollectionDefinition;
    }

    public function getFieldcollectionDefinition(): Definition
    {
        return $this->fieldcollectionDefinition;
    }

    public function setFieldcollectionDefinition(Definition $fieldcollectionDefinition): void
    {
        $this->fieldcollectionDefinition = $fieldcollectionDefinition;
    }
}
