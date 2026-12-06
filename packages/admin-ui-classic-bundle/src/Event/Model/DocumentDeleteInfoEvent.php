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

namespace Catlyn\Bundle\AdminBundle\Event\Model;

use Catlyn\Bundle\AdminBundle\Event\Traits\ElementDeleteInfoEventTrait;
use Catlyn\Event\Model\DocumentEvent;

/**
 * Class DocumentDeleteInfoEvent
 *
 * @package Catlyn\Event\Model
 */
class DocumentDeleteInfoEvent extends DocumentEvent implements ElementDeleteInfoEventInterface
{
    use ElementDeleteInfoEventTrait;
}
