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
