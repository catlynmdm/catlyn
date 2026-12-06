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

namespace Catlyn\Event;

final class ElementEvents
{
    /**
     * Allows you to modify whether a permission on an element is granted or not
     *
     * Subject: \Catlyn\Model\Element\AbstractElement
     * Arguments:
     *  - isAllowed | bool | the original "isAllowed" value as determined by catlyn. This can be modfied
     *  - permissionType | string | the permission that is checked
     *  - user | \Catlyn\Model\User | user the permission is checked for
     *
     * @Event("Catlyn\Event\Model\ElementEvent")
     *
     * @var string
     */
    const ELEMENT_PERMISSION_IS_ALLOWED = 'catlyn.element.permissions.isAllowed';
}
