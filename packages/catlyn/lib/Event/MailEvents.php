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

final class MailEvents
{
    /**
     * Arguments:
     *  - mailer | \Catlyn\Mail\Mailer | contains the mailer object. Modify (or unset) this parameter if you want to implement a custom mail sending method
     *
     * @Event("Catlyn\Event\Model\MailEvent")
     *
     * @var string
     */
    const PRE_SEND = 'catlyn.mail.preSend';

    const PRE_LOG = 'catlyn.mail.preLog';
}
