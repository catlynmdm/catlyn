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

namespace Catlyn\Migration\Pimcore;

use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;

/**
 * Renames Pimcore class names in the serialized files of a storage: versions (var/versions)
 * and the recycle bin (var/recyclebin), wherever they are stored (local disk, S3, Azure, ...).
 *
 * @internal
 */
final class StorageRewriter
{
    private readonly DataRewriter $data;

    public function __construct(RenameMap $map)
    {
        $this->data = new DataRewriter($map);
    }

    /**
     * @param callable(string): void|null $progress called with each path that changes
     *
     * @return array{scanned: int, changed: int, unparsable: int}
     */
    public function rewrite(FilesystemOperator $storage, bool $dryRun, ?callable $progress = null): array
    {
        $scanned = 0;
        $changed = 0;
        $unparsableBefore = $this->data->unparsableCount();
        /** @var StorageAttributes $item */
        foreach ($storage->listContents('/', true) as $item) {
            // .bin files are the binary data of asset versions
            if (!$item->isFile() || str_ends_with($item->path(), '.bin')) {
                continue;
            }
            $scanned++;
            $content = $storage->read($item->path());
            $new = DataRewriter::mentionsPimcore($content) && DataRewriter::looksSerialized($content) ? $this->data->rewrite($content) : null;
            if (DataRewriter::looksSerialized($content)) {
                $this->data->collectClasses($new ?? $content);
            }
            if ($new === null) {
                continue;
            }
            $changed++;
            if ($progress !== null) {
                $progress($item->path());
            }
            if (!$dryRun) {
                $storage->write($item->path(), $new);
            }
        }

        return ['scanned' => $scanned, 'changed' => $changed, 'unparsable' => $this->data->unparsableCount() - $unparsableBefore];
    }

    /**
     * @return array<string, int> class => files with objects of it, over all storages rewritten so far
     */
    public function classes(): array
    {
        return $this->data->classes();
    }
}
