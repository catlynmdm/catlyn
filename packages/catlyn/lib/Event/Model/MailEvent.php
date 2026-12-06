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

namespace Catlyn\Event\Model;

use Catlyn\Event\Traits\ArgumentsAwareTrait;
use Catlyn\Mail;
use Symfony\Contracts\EventDispatcher\Event;

class MailEvent extends Event
{
    use ArgumentsAwareTrait;

    protected Mail $mail;

    public function __construct(Mail $mail, array $arguments = [])
    {
        $this->mail = $mail;
        $this->arguments = $arguments;
    }

    public function getMail(): Mail
    {
        return $this->mail;
    }

    public function setMail(Mail $mail): static
    {
        $this->mail = $mail;

        return $this;
    }
}
