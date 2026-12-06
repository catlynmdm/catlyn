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

namespace Catlyn\Model\Version;

use DeepCopy\Filter\Filter;
use Catlyn\Model\Element\ElementDumpStateInterface;

/**
 * @internal
 */
final class SetDumpStateFilter implements Filter
{
    protected bool $state;

    public function __construct(bool $state)
    {
        $this->state = $state;
    }

    public function apply($object, $property, $objectCopier): void
    {
        if ($object instanceof ElementDumpStateInterface) {
            $object->setInDumpState($this->state);
        }
    }
}
