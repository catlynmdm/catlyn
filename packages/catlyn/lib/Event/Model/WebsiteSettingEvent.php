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

use Catlyn\Model\WebsiteSetting;
use Symfony\Contracts\EventDispatcher\Event;

final class WebsiteSettingEvent extends Event
{
    private WebsiteSetting $websiteSetting;

    public function __construct(WebsiteSetting $websiteSetting)
    {
        $this->websiteSetting = $websiteSetting;
    }

    public function getWebsiteSetting(): WebsiteSetting
    {
        return $this->websiteSetting;
    }
}
