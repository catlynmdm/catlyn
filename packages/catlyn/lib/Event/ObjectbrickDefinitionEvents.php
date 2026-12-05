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

final class ObjectbrickDefinitionEvents
{
    /**
     * @Event("Catlyn\Event\Model\DataObject\ObjectbrickDefinitionEvent")
     *
     * @var string
     */
    const PRE_ADD = 'catlyn.objectbrick.preAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ObjectbrickDefinitionEvent")
     *
     * @var string
     */
    const POST_ADD = 'catlyn.objectbrick.postAdd';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ObjectbrickDefinitionEvent")
     *
     * @var string
     */
    const PRE_UPDATE = 'catlyn.objectbrick.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ObjectbrickDefinitionEvent")
     *
     * @var string
     */
    const POST_UPDATE = 'catlyn.objectbrick.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ObjectbrickDefinitionEvent")
     *
     * @var string
     */
    const PRE_DELETE = 'catlyn.objectbrick.preDelete';

    /**
     * @Event("Catlyn\Event\Model\DataObject\ObjectbrickDefinitionEvent")
     *
     * @var string
     */
    const POST_DELETE = 'catlyn.objectbrick.postDelete';
}
