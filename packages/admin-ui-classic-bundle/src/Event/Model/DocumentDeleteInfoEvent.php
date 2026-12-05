<?php

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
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
