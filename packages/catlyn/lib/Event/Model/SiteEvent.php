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
use Catlyn\Model\Site;
use Symfony\Contracts\EventDispatcher\Event;

class SiteEvent extends Event
{
    use ArgumentsAwareTrait;

    protected Site $site;

    public function __construct(Site $site, array $arguments = [])
    {
        $this->site = $site;
        $this->arguments = $arguments;
    }

    public function getSite(): Site
    {
        return $this->site;
    }

    public function setSite(Site $site): void
    {
        $this->site = $site;
    }
}
