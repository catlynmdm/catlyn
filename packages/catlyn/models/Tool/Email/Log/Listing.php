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

namespace Catlyn\Model\Tool\Email\Log;

use Catlyn\Model;

/**
 * @internal
 *
 * @method \Catlyn\Model\Tool\Email\Log\Listing\Dao getDao()
 * @method Model\Tool\Email\Log[] load()
 * @method Model\Tool\Email\Log|false current()
 * @method int getTotalCount()
 */
class Listing extends Model\Listing\AbstractListing
{
    /**
     * @return Model\Tool\Email\Log[]
     */
    public function getEmailLogs(): array
    {
        return $this->getData();
    }

    /**
     * Sets EmailLog entries
     *
     *
     * @return $this
     */
    public function setEmailLogs(array $emailLogs): static
    {
        return $this->setData($emailLogs);
    }
}
