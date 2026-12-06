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

namespace Catlyn\Model\Element;

use Catlyn\Model;
use Catlyn\Tool\Storage;

/**
 * @method \Catlyn\Model\Element\Recyclebin\Dao getDao()
 *
 * @internal
 */
final class Recyclebin extends Model\AbstractModel
{
    public function flush(): void
    {
        $this->getDao()->flush();
        Storage::get('recycle_bin')->deleteDirectory('/');
    }
}
