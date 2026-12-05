<?php
declare(strict_types=1);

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

namespace Catlyn\Event;

final class DataObjectClassDefinitionEvents
{
    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassDefinitionEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.class.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassDefinitionEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.class.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassDefinitionEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.class.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassDefinitionEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.class.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassDefinitionEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.class.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ClassDefinitionEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.class.postDelete';
}
