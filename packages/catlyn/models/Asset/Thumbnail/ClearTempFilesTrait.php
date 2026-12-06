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

namespace Catlyn\Model\Asset\Thumbnail;

use League\Flysystem\StorageAttributes;
use Catlyn\Tool\Storage;

/**
 * @internal
 */
trait ClearTempFilesTrait
{
    public function clearTempFiles(): void
    {
        $storage = Storage::get('thumbnail');
        $contents = $storage->listContents('/', true)->filter(function (StorageAttributes $item) {
            return $item->isDir() && preg_match('@(image|video|pdf)-thumb__[\d]+__'.preg_quote($this->getName(), '@').'(?:_auto_.+)?$@', $item->path());
        })->map(fn (StorageAttributes $attributes) => $attributes->path())->toArray();

        foreach ($contents as $item) {
            $storage->deleteDirectory($item);
        }
    }
}
